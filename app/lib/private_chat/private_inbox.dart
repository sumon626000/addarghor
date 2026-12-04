import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../groups/discussion_room.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class PrivateInbox extends StatefulWidget {
  const PrivateInbox({
    required this.api,
    required this.member,
    this.emoji = false,
    this.reactions = false,
    super.key,
  });
  final ApiClient api;
  final int member;
  final bool emoji;
  final bool reactions;

  @override
  State<PrivateInbox> createState() => _PrivateInboxState();
}

class _PrivateInboxState extends State<PrivateInbox> {
  final _threads = <Map<String, dynamic>>[];
  int? _next = 1;
  bool _waiting = false;
  bool _requests = false;
  ApiErrorCode? _error;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  Future<void> _load({bool reset = false}) async {
    if (_waiting || (!reset && _next == null)) return;
    setState(() {
      _waiting = true;
      _error = null;
    });
    try {
      final data = await widget.api.get(
        '/api/v1/chat/threads?page=${reset ? 1 : _next}',
        authenticated: true,
      );
      if (!mounted) return;
      final items = (data['items'] as List).cast<Map<String, dynamic>>();
      setState(() {
        if (reset) _threads.clear();
        _threads.addAll(items);
        _next = data['next_page'] as int?;
      });
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _error = error.code);
    } on Exception {
      if (mounted) setState(() => _error = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _waiting = false);
    }
  }

  Future<void> _decide(int id, String status) async {
    try {
      await widget.api.send(
        'PUT',
        '/api/v1/chat/threads/$id/request',
        authenticated: true,
        body: {'status': status},
      );
      if (mounted) await _load(reset: true);
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _error = error.code);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final items = _threads
        .where((row) => (row['status'] == 'pending') == _requests)
        .toList();
    return RefreshIndicator(
      onRefresh: () => _load(reset: true),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: AppSpace.padding,
        children: [
          AppButton(
            label: l.dmFind,
            onPressed: () async {
              await Navigator.of(context).push<void>(
                MaterialPageRoute(builder: (_) => _FindMember(api: widget.api)),
              );
              if (mounted) await _load(reset: true);
            },
          ),
          SwitchListTile(
            title: Text(l.dmRequests),
            value: _requests,
            onChanged: (value) => setState(() => _requests = value),
          ),
          if (_waiting && items.isEmpty)
            SkeletonList(label: l.checkingConnection),
          if (_error case final error?)
            ErrorRetry(
              message: error.message(l),
              retryLabel: l.retry,
              onRetry: () => _load(reset: true),
            ),
          if (items.isEmpty && !_waiting && _error == null)
            EmptyState(
              title: _requests ? l.dmRequests : l.tabChat,
              message: l.communityEmpty,
            ),
          for (final row in items)
            AppCard(
              child: ListTile(
                title: Text('@${row['nickname']}'),
                subtitle: _requests
                    ? Text(
                        row['incoming'] == true
                            ? l.dmIncoming
                            : l.groupsRequested,
                      )
                    : null,
                trailing: _requests && row['incoming'] == true
                    ? PopupMenuButton<String>(
                        onSelected: (value) => _decide(row['id'] as int, value),
                        itemBuilder: (_) => [
                          PopupMenuItem(
                            value: 'accepted',
                            child: Text(l.groupsApprove),
                          ),
                          PopupMenuItem(
                            value: 'declined',
                            child: Text(l.groupsReject),
                          ),
                        ],
                      )
                    : null,
                onTap: _requests
                    ? null
                    : () async {
                        await Navigator.of(context).push<void>(
                          MaterialPageRoute(
                            builder: (_) => DiscussionRoom(
                              api: widget.api,
                              group: row['id'] as int,
                              member: widget.member,
                              privatePeer: row['peer_id'] as int,
                              emoji: widget.emoji,
                              reactions: widget.reactions,
                              title: '@${row['nickname']}',
                            ),
                          ),
                        );
                        if (mounted) await _load(reset: true);
                      },
              ),
            ),
          if (!_waiting && _next != null)
            AppButton(label: l.communityMore, onPressed: _load),
        ],
      ),
    );
  }
}

class _FindMember extends StatefulWidget {
  const _FindMember({required this.api});
  final ApiClient api;

  @override
  State<_FindMember> createState() => _FindMemberState();
}

class _FindMemberState extends State<_FindMember> {
  final _handle = TextEditingController();
  List<Map>? _results;
  ApiErrorCode? _error;
  bool _busy = false;

  Future<void> _find() async {
    final handle = _handle.text
        .trim()
        .replaceFirst(RegExp(r'^@'), '')
        .toLowerCase();
    if (!RegExp(r'^[a-z0-9_]{3,20}$').hasMatch(handle)) {
      setState(() => _error = ApiErrorCode.validation);
      return;
    }
    await _run(() async {
      final data = await widget.api.get(
        '/api/v1/chat/people?q=${Uri.encodeQueryComponent(handle)}',
        authenticated: true,
      );
      if (mounted) {
        setState(() => _results = (data['items'] as List).cast<Map>());
      }
    });
  }

  Future<void> _run(Future<void> Function() work) async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await work();
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _error = error.code);
    } on Exception {
      if (mounted) setState(() => _error = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    _handle.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.dmFind)),
      body: ListView(
        padding: AppSpace.padding,
        children: [
          TextField(
            controller: _handle,
            maxLength: 21,
            decoration: InputDecoration(labelText: l.profileNickname),
            onSubmitted: (_) => _find(),
          ),
          AppButton(label: l.dmFind, onPressed: _busy ? null : _find),
          if (_error case final error?) Text(error.message(l)),
          if (_results?.isEmpty == true)
            EmptyState(title: l.dmFind, message: l.communityEmpty),
          for (final item in _results ?? const [])
            AppCard(
              child: ListTile(
                title: Text('@${item['nickname']}'),
                subtitle: Text(item['bio']?.toString() ?? ''),
                trailing: item['can_request'] == true
                    ? TextButton(
                        onPressed: _busy
                            ? null
                            : () => _run(() async {
                                await widget.api.send(
                                  'POST',
                                  '/api/v1/chat/threads',
                                  authenticated: true,
                                  body: {'member_id': item['id']},
                                );
                                if (mounted) Navigator.of(this.context).pop();
                              }),
                        child: Text(l.dmRequest),
                      )
                    : null,
              ),
            ),
        ],
      ),
    );
  }
}
