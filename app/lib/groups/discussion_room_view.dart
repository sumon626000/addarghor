part of 'discussion_room.dart';

extension on _DiscussionRoomState {
  Widget _room(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final mutedUntil = DateTime.tryParse(_mutedUntil ?? '');
    final canWrite =
        _search.isEmpty &&
        _ready &&
        !_restricted &&
        !(mutedUntil?.isAfter(DateTime.now()) ?? false);
    final rows = [
      if (_search.isEmpty)
        ..._outbox.reversed.where(
          (pending) => !_confirmed.any(
            (row) => row['client_id'] == pending['client_id'],
          ),
        ),
      ..._confirmed,
    ];
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.title),
        actions: [
          if (!_restricted && !_private)
            IconButton(
              tooltip: l.groupsMembers,
              icon: const Icon(Icons.people_outline),
              onPressed: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) =>
                      _DiscussionPeople(api: widget.api, path: _path),
                ),
              ),
            ),
          if (!_restricted && !_private)
            IconButton(
              tooltip: l.groupsMuteNotifications,
              icon: Icon(
                _muted
                    ? Icons.notifications_off_outlined
                    : Icons.notifications_outlined,
              ),
              onPressed: () =>
                  _action('PUT', '/preferences', body: {'muted': !_muted}),
            ),
          if (!_restricted && _private) ...[
            IconButton(
              tooltip: l.dmSearch,
              icon: const Icon(Icons.search),
              onPressed: () async {
                final term = await showDialog<String>(
                  context: context,
                  builder: (_) => _ReportReason(search: true),
                );
                if (mounted && term != null) await _filter(term);
              },
            ),
            IconButton(
              tooltip: l.dmBlock,
              icon: const Icon(Icons.block),
              onPressed: () => _confirmBlock(context, ''),
            ),
          ],
        ],
      ),
      body: SafeArea(
        child: Column(
          children: [
            if (_failure case final error?)
              ErrorRetry(
                message: error.message(l),
                retryLabel: l.retry,
                onRetry: () async {
                  await _refresh();
                  if (mounted) await _flush(retry: true);
                },
              ),
            if (_pinned case final pinned?)
              ListTile(
                leading: const Icon(Icons.push_pin_outlined),
                title: Text(
                  pinned['body'] as String,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            if (_loading && rows.isEmpty)
              SkeletonList(label: l.checkingConnection),
            if (_search.isNotEmpty)
              ListTile(
                title: Text(_search),
                trailing: IconButton(
                  tooltip: l.authCancel,
                  icon: const Icon(Icons.close),
                  onPressed: () => _filter(''),
                ),
              ),
            if (_peerTyping && _search.isEmpty) Text(l.dmTyping),
            if (_slow > 0 && !_restricted) Text(l.groupsSlowMode(_slow)),
            if (mutedUntil?.isAfter(DateTime.now()) == true && !_restricted)
              Text(l.groupsPostingMuted),
            Expanded(
              child: rows.isEmpty && !_loading
                  ? Center(
                      child: EmptyState(
                        title: l.groupsChat,
                        message: l.communityEmpty,
                      ),
                    )
                  : ListView.builder(
                      reverse: true,
                      padding: AppSpace.padding,
                      itemCount: rows.length + (_before != null ? 1 : 0),
                      itemBuilder: (_, index) => index == rows.length
                          ? AppButton(
                              label: l.communityMore,
                              onPressed: _loading
                                  ? null
                                  : () => _refresh(older: true),
                            )
                          : _bubble(context, rows[index]),
                    ),
            ),
            if (_reply case final reply?)
              ListTile(
                title: Text(
                  reply['body'] as String,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                trailing: IconButton(
                  tooltip: l.authCancel,
                  icon: const Icon(Icons.close),
                  onPressed: () => _selectReply(null),
                ),
              ),
            if (canWrite)
              Padding(
                padding: AppSpace.padding,
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    if (widget.emoji)
                      IconButton(
                        tooltip: l.fullEmoji,
                        icon: const Icon(Icons.emoji_emotions_outlined),
                        onPressed: _pickEmoji,
                      ),
                    Expanded(
                      child: TextField(
                        controller: _composer,
                        minLines: 1,
                        maxLines: 4,
                        maxLength: 1000,
                        decoration: InputDecoration(labelText: l.groupsMessage),
                      ),
                    ),
                    IconButton(
                      tooltip: l.groupsSend,
                      icon: const Icon(Icons.send),
                      onPressed: _outbox.length >= 30 ? null : _enqueue,
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _bubble(BuildContext context, Map<String, dynamic> row) {
    final l = AppLocalizations.of(context)!;
    final pending = row['id'] == null;
    final mine = row['mine'] == true || pending;
    return Align(
      alignment: mine ? Alignment.centerRight : Alignment.centerLeft,
      child: Padding(
        padding: const EdgeInsets.only(bottom: AppSpace.sm),
        child: FractionallySizedBox(
          widthFactor: .82,
          child: AppCard(
            child: InkWell(
              onLongPress: () => _messageActions(context, row),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (!mine && row['nickname'] != null)
                    Text('@${row['nickname']}', style: AppType.small),
                  if (row['replied_body'] case final String parent)
                    Text(
                      parent,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppType.small,
                    ),
                  EmojiText(
                    body: row['body'] as String,
                    api: widget.api,
                    enabled: widget.emoji,
                  ),
                  if (widget.reactions && row['reactions'] is List)
                    Wrap(
                      spacing: AppSpace.sm,
                      children: [
                        for (final item
                            in (row['reactions'] as List).cast<Map>())
                          EmojiText(
                            body: '${item['emoji']} ${item['count']}',
                            api: widget.api,
                            enabled: widget.emoji,
                          ),
                      ],
                    ),
                  if (_private && mine && !pending)
                    Text(
                      row['seen'] == true ? l.dmSeen : l.dmSent,
                      style: AppType.small,
                    ),
                  if (pending)
                    Text(
                      row['client_id'] == _sendingId
                          ? l.groupsSending
                          : (row['failed'] == true
                                ? l.groupsNotSent
                                : l.groupsQueued),
                      style: AppType.small,
                    ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _messageActions(
    BuildContext context,
    Map<String, dynamic> row,
  ) async {
    final l = AppLocalizations.of(context)!;
    final id = row['id'] as int?;
    final action = await showModalBottomSheet<String>(
      context: context,
      builder: (sheet) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (id != null)
              ListTile(
                title: Text(l.groupsReply),
                onTap: () => Navigator.pop(sheet, 'reply'),
              ),
            ListTile(
              title: Text(l.groupsCopy),
              onTap: () => Navigator.pop(sheet, 'copy'),
            ),
            if (id == null)
              ListTile(
                title: Text(l.retry),
                onTap: () => Navigator.pop(sheet, 'retry'),
              ),
            if (id == null || row['mine'] == true)
              ListTile(
                title: Text(l.groupsDelete),
                onTap: () => Navigator.pop(sheet, 'delete'),
              ),
            if (id != null && row['mine'] != true)
              ListTile(
                title: Text(l.groupsReport),
                onTap: () => Navigator.pop(sheet, 'report'),
              ),
            if (widget.reactions && id != null)
              ListTile(
                title: Text(l.fullReact),
                onTap: () => Navigator.pop(sheet, 'react'),
              ),
            if (!_private &&
                id != null &&
                row['mine'] != true &&
                row['nickname'] is String)
              ListTile(
                title: Text(l.dmBlock),
                onTap: () => Navigator.pop(sheet, 'block'),
              ),
          ],
        ),
      ),
    );
    if (!mounted) return;
    switch (action) {
      case 'reply':
        _selectReply(row);
      case 'copy':
        await Clipboard.setData(ClipboardData(text: row['body'] as String));
      case 'retry':
        await _flush(retry: true);
      case 'delete':
        if (id == null) {
          await _discardQueued(row);
        } else {
          await _action('DELETE', '/messages/$id');
        }
      case 'report':
        final reason = await showDialog<String>(
          context: this.context,
          builder: (_) => const _ReportReason(),
        );
        if (reason != null && mounted) {
          await _action(
            'POST',
            '/messages/$id/report',
            body: {'reason': reason},
          );
        }
      case 'block':
        await _confirmBlock(this.context, row['nickname'] as String);
      case 'react':
        final emoji = await showModalBottomSheet<String>(
          context: this.context,
          builder: (sheet) => SafeArea(
            child: Wrap(
              alignment: WrapAlignment.center,
              children: [
                if (widget.emoji)
                  TextButton(
                    onPressed: () => Navigator.pop(sheet, 'paid'),
                    child: Text(l.fullEmoji),
                  ),
                for (final symbol in ['❤️', '👍', '👏', '🙂'])
                  TextButton(
                    onPressed: () => Navigator.pop(sheet, symbol),
                    child: Text(symbol),
                  ),
                TextButton(
                  onPressed: () => Navigator.pop(sheet, ''),
                  child: Text(l.fullRemove),
                ),
              ],
            ),
          ),
        );
        if (!mounted || emoji == null) return;
        if (emoji == 'paid') {
          final code = await showModalBottomSheet<String>(
            context: this.context,
            builder: (_) => EmojiPicker(api: widget.api),
          );
          if (mounted && code != null) {
            await _action(
              'PUT',
              '/messages/$id/reaction',
              body: {'product': code},
            );
          }
        } else {
          await _action(
            'PUT',
            '/messages/$id/reaction',
            body: {'emoji': emoji.isEmpty ? null : emoji},
          );
        }
    }
  }

  Future<void> _confirmBlock(BuildContext context, String nickname) async {
    final l = AppLocalizations.of(context)!;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AppDialog(
        title: l.dmBlock,
        message: l.dmBlockConfirm,
        cancel: l.authCancel,
        confirm: l.dmBlock,
        destructive: true,
      ),
    );
    if (confirmed == true && mounted) await _block(nickname);
  }
}

class _ReportReason extends StatefulWidget {
  const _ReportReason({this.search = false});
  final bool search;

  @override
  State<_ReportReason> createState() => _ReportReasonState();
}

class _ReportReasonState extends State<_ReportReason> {
  final _text = TextEditingController();

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return AlertDialog(
      title: Text(widget.search ? l.dmSearch : l.groupsReport),
      scrollable: true,
      content: TextField(
        controller: _text,
        maxLength: widget.search ? 120 : 500,
        maxLines: 3,
        decoration: InputDecoration(
          labelText: widget.search ? l.dmSearch : l.groupsReportReason,
        ),
        onChanged: (_) => setState(() {}),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l.authCancel),
        ),
        TextButton(
          onPressed: _text.text.trim().isEmpty
              ? null
              : () => Navigator.pop(context, _text.text.trim()),
          child: Text(l.groupsSend),
        ),
      ],
    );
  }
}
