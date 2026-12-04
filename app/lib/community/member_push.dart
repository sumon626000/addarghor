import 'dart:async';
import 'dart:ui' show Locale;

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';

import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class MemberPush {
  MemberPush._();

  static final instance = MemberPush._();
  static const _channels = MethodChannel('addar/community');
  Future<FirebaseMessaging?>? _initializing;
  StreamSubscription<String>? _refresh;
  StreamSubscription<RemoteMessage>? _opened;
  StreamSubscription<RemoteMessage>? _foreground;

  Future<FirebaseMessaging?> _setup() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return null;
    const project = String.fromEnvironment('FIREBASE_PROJECT_ID');
    const app = String.fromEnvironment('FIREBASE_APP_ID');
    const key = String.fromEnvironment('FIREBASE_API_KEY');
    const sender = String.fromEnvironment('FIREBASE_MESSAGING_SENDER_ID');
    if ([project, app, key, sender].any((part) => part.isEmpty)) return null;
    await Firebase.initializeApp(
      options: const FirebaseOptions(
        appId: app,
        projectId: project,
        apiKey: key,
        messagingSenderId: sender,
      ),
    );
    final locale = PlatformDispatcher.instance.locale.languageCode == 'bn'
        ? 'bn'
        : 'en';
    final strings = lookupAppLocalizations(Locale(locale));
    await _channels.invokeMethod<void>('createNotificationChannels', {
      'adda': strings.communityAddas,
      'announcement': strings.communityAnnouncements,
      'membership': strings.payMembership,
      'payment': strings.payHistory,
      'security': strings.noticeSecurityChannel,
      'chat': strings.tabChat,
      'promos': strings.noticeOffersChannel,
    });
    return FirebaseMessaging.instance;
  }

  Future<FirebaseMessaging?> _messaging() => _initializing ??= _setup();

  Future<void> listen({
    required ApiClient api,
    required void Function(int id) open,
    required void Function(int id) highlight,
  }) async {
    try {
      final messaging = await _messaging();
      if (messaging == null || _opened != null) return;
      _opened = FirebaseMessaging.onMessageOpenedApp.listen(
        (message) => _handle(message, open),
      );
      _foreground = FirebaseMessaging.onMessage.listen(
        (message) => _handle(message, highlight),
      );
      // The HTTP v1 server currently addresses registration tokens.
      // ignore: deprecated_member_use
      _refresh = messaging.onTokenRefresh.listen((token) async {
        try {
          if (await api.hasSession()) await _register(api, token);
        } on Exception {
          // The next successful session refresh will register the current token.
        }
      }, onError: (Object _) {});
      final initial = await messaging.getInitialMessage();
      if (initial != null) _handle(initial, open);
    } on Exception {
      // The in-app inbox remains available without Firebase.
    }
  }

  Future<bool> sync(ApiClient api, {bool ask = false}) async {
    try {
      final messaging = await _messaging();
      if (messaging == null || !await api.hasSession()) return false;
      final settings = ask
          ? await messaging.requestPermission()
          : await messaging.getNotificationSettings();
      if (settings.authorizationStatus != AuthorizationStatus.authorized &&
          settings.authorizationStatus != AuthorizationStatus.provisional) {
        await api.send('DELETE', '/api/v1/push-token', authenticated: true);
        return false;
      }
      // ignore: deprecated_member_use
      final token = await messaging.getToken();
      if (token == null) return false;
      await _register(api, token);
      return true;
    } on Exception {
      return false;
    }
  }

  Future<void> _register(ApiClient api, String token) async {
    await api.send(
      'PUT',
      '/api/v1/push-token',
      body: {'token': token},
      authenticated: true,
    );
  }

  void _handle(RemoteMessage message, void Function(int id) callback) {
    final id = int.tryParse(message.data['notice_id']?.toString() ?? '');
    if (id != null && id > 0) callback(id);
  }

  void dispose() {
    unawaited(_opened?.cancel());
    unawaited(_foreground?.cancel());
    unawaited(_refresh?.cancel());
    _opened = null;
    _foreground = null;
    _refresh = null;
  }
}
