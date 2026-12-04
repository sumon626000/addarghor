import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:uuid/uuid.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../full/emoji_composer.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import 'group_realtime.dart';

part 'discussion_room_view.dart';
part 'discussion_people.dart';

class DiscussionRoom extends StatefulWidget {
  const DiscussionRoom({
    required this.api,
    required this.group,
    required this.member,
    required this.title,
    this.privatePeer,
    this.emoji = false,
    this.reactions = false,
    super.key,
  });

  final ApiClient api;
  final int group;
  final int member;
  final String title;
  final int? privatePeer;
  final bool emoji;
  final bool reactions;

  @override
  State<DiscussionRoom> createState() => _DiscussionRoomState();
}

class _DiscussionRoomState extends State<DiscussionRoom> {
  Future<void> _pickEmoji() async {
    final code = await showModalBottomSheet<String>(
      context: context,
      builder: (_) => EmojiPicker(api: widget.api),
    );
    if (!mounted || code == null) return;
    final current = _composer.text;
    final next = '$current${current.isEmpty ? '' : ' '}[[e:$code]]';
    if (next.length <= 1000) {
      _composer.value = TextEditingValue(
        text: next,
        selection: TextSelection.collapsed(offset: next.length),
      );
    }
  }

  final _composer = TextEditingController();
  final _confirmed = <Map<String, dynamic>>[];
  final _outbox = <Map<String, dynamic>>[];
  final _storage = const FlutterSecureStorage();
  late final GroupRealtime _realtime;
  late final Timer _poll;
  Future<void> _writes = Future.value();
  Timer? _draftTimer;
  Map<String, dynamic>? _reply;
  Map<String, dynamic>? _pinned;
  int? _before;
  bool _muted = false;
  String? _mutedUntil;
  int _slow = 0;
  bool _ready = false;
  bool _loading = false;
  bool _sending = false;
  String? _sendingId;
  bool _restricted = false;
  ApiErrorCode? _failure;
  bool _peerTyping = false;
  String _search = '';
  DateTime? _lastTyping;

  bool get _private => widget.privatePeer != null;
  String get _path => _private
      ? '/api/v1/chat/threads/${widget.group}'
      : '/api/v1/groups/${widget.group}';
  String get _storageKey =>
      'addar.${_private ? 'dm' : 'group'}.v1.${widget.member}.${widget.group}';

  @override
  void initState() {
    super.initState();
    _realtime = GroupRealtime(widget.api, _path, _refresh);
    _poll = Timer.periodic(Duration(seconds: _private ? 4 : 15), (_) {
      if (_restricted) return;
      if (!_private) _realtime.connect();
      _refresh();
      _flush();
    });
    _restore();
  }

  Future<void> _restore() async {
    try {
      final raw = await _storage.read(key: _storageKey);
      final stored = raw == null ? null : jsonDecode(raw) as Map;
      if (!mounted) return;
      if (stored != null) {
        _composer.text = stored['draft'] as String? ?? '';
        _outbox.addAll((stored['outbox'] as List).cast<Map<String, dynamic>>());
      }
    } on Exception {
      if (mounted) _failure = ApiErrorCode.unavailable;
    }
    if (!mounted) return;
    setState(() => _ready = true);
    _composer.addListener(_draftChanged);
    if (!_private) _realtime.connect();
    await _refresh();
    if (mounted) await _flush();
  }

  void _draftChanged() {
    _draftTimer?.cancel();
    _draftTimer = Timer(const Duration(milliseconds: 300), _save);
    if (_private &&
        !_restricted &&
        _composer.text.trim().isNotEmpty &&
        (_lastTyping == null ||
            DateTime.now().difference(_lastTyping!) >=
                const Duration(seconds: 4))) {
      _lastTyping = DateTime.now();
      unawaited(_typing());
    }
  }

  Future<void> _typing() async {
    try {
      await widget.api.send('PUT', '$_path/typing', authenticated: true);
    } on Exception {
      // Typing is ephemeral and never queues.
    }
  }

  Future<void> _filter(String term) async {
    if (_loading) return;
    setState(() {
      _search = term;
      _confirmed.clear();
      _before = null;
    });
    await _refresh();
  }

  Future<void> _block(String nickname) async {
    try {
      if (_private) {
        await widget.api.send(
          'POST',
          '/api/v1/me/blocked-members/${widget.privatePeer}',
          authenticated: true,
        );
      } else {
        await widget.api.send(
          'POST',
          '/api/v1/chat/block-by-nickname',
          body: {'nickname': nickname},
          authenticated: true,
        );
      }
      if (!mounted) return;
      if (_private) {
        Navigator.of(context).pop();
      } else {
        setState(_confirmed.clear);
        await _refresh();
      }
    } on Exception {
      if (mounted) setState(() => _failure = ApiErrorCode.unavailable);
    }
  }

  Future<void> _save() {
    if (!_ready) return Future.value();
    final encoded = jsonEncode({'draft': _composer.text, 'outbox': _outbox});
    _writes = _writes
        .then((_) => _storage.write(key: _storageKey, value: encoded))
        .catchError((Object _) {
          if (mounted) setState(() => _failure = ApiErrorCode.unavailable);
        });
    return _writes;
  }

  Future<void> _refresh({bool older = false}) async {
    if (_loading || (older && _before == null)) return;
    setState(() => _loading = true);
    try {
      final parameters = {
        if (older) 'before': '$_before',
        if (_search.isNotEmpty) 'q': _search,
      };
      final suffix = parameters.isEmpty
          ? ''
          : '?${Uri(queryParameters: parameters).query}';
      final data = await widget.api.get(
        '$_path/messages$suffix',
        authenticated: true,
      );
      if (!mounted) return;
      final rows = (data['items'] as List).cast<Map<String, dynamic>>();
      setState(() {
        if (!older) {
          final latest = rows.isEmpty ? null : rows.last['id'] as int;
          _confirmed.removeWhere(
            (row) => latest == null || (row['id'] as int) >= latest,
          );
          _pinned = data['pinned'] as Map<String, dynamic>?;
          _muted = data['muted'] == true;
          _mutedUntil = data['muted_until']?.toString();
          _slow = data['slow_seconds'] as int? ?? 0;
          _peerTyping = data['typing'] == true;
        }
        _confirmed.addAll(
          rows
              .where((row) => !_confirmed.any((old) => old['id'] == row['id']))
              .toList(),
        );
        _confirmed.sort((a, b) => (b['id'] as int).compareTo(a['id'] as int));
        _before = older || _confirmed.length <= rows.length
            ? data['before'] as int?
            : _before;
        _failure = null;
        _restricted = false;
      });
    } on ApiFailure catch (error) {
      if (mounted) {
        setState(() {
          _failure = error.code;
          _restricted = const {
            ApiErrorCode.forbidden,
            ApiErrorCode.unauthenticated,
            ApiErrorCode.notFound,
          }.contains(error.code);
          if (_restricted) {
            _confirmed.clear();
            _pinned = null;
            _realtime.close();
          }
        });
      }
    } on Exception {
      if (mounted) setState(() => _failure = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _enqueue() async {
    final body = _composer.text.trim();
    if (body.isEmpty || !_ready || _restricted || _outbox.length >= 30) return;
    setState(() {
      _outbox.add({
        'client_id': const Uuid().v4(),
        'body': body,
        'reply_to': _reply?['id'],
      });
      _composer.clear();
      _reply = null;
    });
    await _save();
    if (mounted) await _flush();
  }

  void _selectReply(Map<String, dynamic>? message) =>
      setState(() => _reply = message);

  Future<void> _discardQueued(Map<String, dynamic> message) async {
    if (message['client_id'] == _sendingId) return;
    setState(() => _outbox.remove(message));
    await _save();
  }

  Future<void> _flush({bool retry = false}) async {
    if (!_ready || _sending || _restricted) return;
    _sending = true;
    try {
      for (final draft in [..._outbox]) {
        if (!mounted || _restricted) return;
        if (draft['failed'] == true && !retry) continue;
        setState(() => _sendingId = draft['client_id'] as String);
        try {
          final row = await widget.api.send(
            'POST',
            '$_path/messages',
            authenticated: true,
            body: {
              'client_id': draft['client_id'],
              'body': draft['body'],
              'reply_to': draft['reply_to'],
              'member_id': widget.member,
            },
          );
          if (!mounted) return;
          setState(() {
            _outbox.remove(draft);
            if (row['deleted'] != true &&
                !_confirmed.any((entry) => entry['id'] == row['id'])) {
              _confirmed.insert(0, row);
            }
          });
          await _save();
        } on ApiFailure catch (error) {
          if (!mounted) return;
          final transient = const {
            ApiErrorCode.connection,
            ApiErrorCode.timeout,
            ApiErrorCode.unavailable,
            ApiErrorCode.rateLimited,
          }.contains(error.code);
          setState(() {
            _failure = error.code;
            draft['failed'] = !transient;
          });
          await _save();
          if (transient) break;
        } on Exception {
          if (mounted) setState(() => _failure = ApiErrorCode.unavailable);
          return;
        }
      }
    } finally {
      _sending = false;
      if (mounted) setState(() => _sendingId = null);
    }
  }

  Future<void> _action(
    String method,
    String suffix, {
    Map<String, Object?>? body,
  }) async {
    try {
      await widget.api.send(
        method,
        '$_path$suffix',
        body: body,
        authenticated: true,
      );
      if (mounted) await _refresh();
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _failure = error.code);
    } on Exception {
      if (mounted) setState(() => _failure = ApiErrorCode.unavailable);
    }
  }

  @override
  void dispose() {
    _poll.cancel();
    _realtime.close();
    _draftTimer?.cancel();
    unawaited(_save());
    _composer.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => _room(context);
}
