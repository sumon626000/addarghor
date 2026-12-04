import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:web_socket_channel/web_socket_channel.dart';

import '../network/api_client.dart';

class GroupRealtime {
  GroupRealtime(this.api, this.path, this.onChange);

  final ApiClient api;
  final String path;
  final VoidCallback onChange;
  WebSocketChannel? _channel;
  StreamSubscription<dynamic>? _subscription;
  DateTime? _lastAttempt;

  void connect() {
    if (_channel != null) return;
    final now = DateTime.now();
    if (_lastAttempt?.add(const Duration(seconds: 20)).isAfter(now) == true) {
      return;
    }
    _lastAttempt = now;
    const raw = String.fromEnvironment('REVERB_WS_URL');
    final url = Uri.tryParse(raw);
    if (url == null ||
        url.host.isEmpty ||
        (url.scheme != 'wss' && !(kDebugMode && url.scheme == 'ws'))) {
      return;
    }

    try {
      final channel = WebSocketChannel.connect(
        url.replace(
          queryParameters: {
            ...url.queryParameters,
            'protocol': '7',
            'client': 'addar',
            'version': '1.0',
          },
        ),
      );
      _channel = channel;
      unawaited(channel.ready.then<void>((_) {}, onError: (Object _) {}));
      _subscription = channel.stream.listen(
        (packet) => _receive(channel, packet),
        onError: (Object _) => close(),
        onDone: close,
      );
    } on Exception {
      close();
    }
  }

  Future<void> _receive(WebSocketChannel channel, Object? packet) async {
    if (_channel != channel || packet is! String) return;
    try {
      final envelope = jsonDecode(packet) as Map;
      switch (envelope['event']) {
        case 'pusher:connection_established':
          final details = jsonDecode(envelope['data'] as String) as Map;
          final signed = await api.send(
            'POST',
            '$path/realtime',
            authenticated: true,
            body: {'socket_id': details['socket_id']},
          );
          if (_channel == channel) {
            channel.sink.add(
              jsonEncode({'event': 'pusher:subscribe', 'data': signed}),
            );
          }
        case 'pusher:ping':
          channel.sink.add('{"event":"pusher:pong","data":{}}');
        case 'discussion.changed':
          onChange();
        case 'pusher:error':
        case 'pusher:subscription_error':
          close();
      }
    } on Exception {
      close();
    }
  }

  void close() {
    final channel = _channel;
    _channel = null;
    unawaited(_subscription?.cancel());
    _subscription = null;
    unawaited(channel?.sink.close());
  }
}
