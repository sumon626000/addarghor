import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import 'discussion_room.dart';

class DiscussionList extends StatefulWidget {
  const DiscussionList({
    required this.api,
    required this.memberId,
    this.emoji = false,
    this.reactions = false,
    super.key,
  });

  final ApiClient api;
  final int memberId;
  final bool emoji;
  final bool reactions;

  @override
  State<DiscussionList> createState() => _DiscussionListState();
}

class _DiscussionListState extends State<DiscussionList> {
  final _groups = <Map<String, dynamic>>[];
  bool _mine = false;
  bool _loading = false;
  bool _failed = false;
  bool _create = false;
  int? _next = 1;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load({bool reset = false}) async {
    if (_loading || (!reset && _next == null)) return;
    setState(() {
      _loading = true;
      _failed = false;
    });
    try {
      final data = await widget.api.get(
        '/api/v1/groups?page=${reset ? 1 : _next}&mine=${_mine ? 1 : 0}',
        authenticated: true,
      );
      if (!mounted) return;
      setState(() {
        if (reset) _groups.clear();
        _groups.addAll((data['items'] as List).cast<Map<String, dynamic>>());
        _next = data['next_page'] as int?;
        _create = data['can_create'] == true;
      });
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _open(Map<String, dynamic> row) async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => _GroupDetail(
          api: widget.api,
          memberId: widget.memberId,
          row: row,
          emoji: widget.emoji,
          reactions: widget.reactions,
        ),
      ),
    );
    if (mounted) await _load(reset: true);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final language = Localizations.localeOf(context).languageCode;
    return RefreshIndicator(
      onRefresh: () => _load(reset: true),
      child: ListView(
        padding: AppSpace.padding,
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          SwitchListTile(
            title: Text(l.groupsMine),
            value: _mine,
            onChanged: _loading
                ? null
                : (value) {
                    setState(() {
                      _mine = value;
                      _groups.clear();
                      _next = 1;
                    });
                    _load(reset: true);
                  },
          ),
          if (_create)
            AppButton(
              label: l.groupsCreate,
              onPressed: () async {
                await Navigator.of(context).push<void>(
                  MaterialPageRoute(
                    builder: (_) => _CreateGroup(api: widget.api),
                  ),
                );
                if (mounted) await _load(reset: true);
              },
            ),
          if (_groups.isEmpty && !_failed && !_loading)
            EmptyState(title: l.tabGroups, message: l.communityEmpty),
          for (final group in _groups)
            AppCard(
              child: ListTile(
                title: Text((group['title'] as Map)[language] as String),
                subtitle: Text(_status(l, group['my_status'])),
                trailing: Badge(
                  isLabelVisible: ((group['unread_count'] ?? 0) as int) > 0,
                  label: Text(
                    AppFormats(
                      Localizations.localeOf(context),
                    ).number(group['unread_count'] as int? ?? 0),
                  ),
                  child: const Icon(Icons.chevron_right),
                ),
                onTap: () => _open(group),
              ),
            ),
          if (_loading) SkeletonList(label: l.checkingConnection),
          if (_failed)
            ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: () => _load(reset: true),
            ),
          if (!_loading && !_failed && _next != null)
            AppButton(label: l.communityMore, onPressed: _load),
        ],
      ),
    );
  }
}

String _status(AppLocalizations l, Object? status) => switch (status) {
  'approved' => l.groupsJoined,
  'pending' => l.groupsRequested,
  'rejected' || 'removed' => l.groupsUnavailable,
  _ => l.groupsOpen,
};

class _GroupDetail extends StatefulWidget {
  const _GroupDetail({
    required this.api,
    required this.memberId,
    required this.row,
    required this.emoji,
    required this.reactions,
  });

  final ApiClient api;
  final int memberId;
  final Map<String, dynamic> row;
  final bool emoji;
  final bool reactions;

  @override
  State<_GroupDetail> createState() => _GroupDetailState();
}

class _GroupDetailState extends State<_GroupDetail> {
  bool _busy = false;
  bool _error = false;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final language = Localizations.localeOf(context).languageCode;
    final title = (widget.row['title'] as Map)[language] as String;
    final description = (widget.row['description'] as Map)[language] as String;
    final status = widget.row['my_status'];
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: ListView(
        padding: AppSpace.padding,
        children: [
          Text(description),
          Text(_status(l, status)),
          if (_error) Text(l.serverUnavailable),
          if (status == 'approved')
            AppButton(
              label: l.groupsChat,
              onPressed: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => DiscussionRoom(
                    api: widget.api,
                    group: widget.row['id'] as int,
                    member: widget.memberId,
                    title: title,
                    emoji: widget.emoji,
                    reactions: widget.reactions,
                  ),
                ),
              ),
            ),
          if (status == null)
            AppButton(
              label: l.groupsJoin,
              onPressed: _busy
                  ? null
                  : () async {
                      setState(() {
                        _busy = true;
                        _error = false;
                      });
                      try {
                        final data = await widget.api.send(
                          'POST',
                          '/api/v1/groups/${widget.row['id']}/join',
                          authenticated: true,
                        );
                        if (mounted) {
                          setState(
                            () => widget.row['my_status'] = data['status'],
                          );
                        }
                      } on Exception {
                        if (mounted) setState(() => _error = true);
                      } finally {
                        if (mounted) setState(() => _busy = false);
                      }
                    },
            ),
        ],
      ),
    );
  }
}

class _CreateGroup extends StatefulWidget {
  const _CreateGroup({required this.api});
  final ApiClient api;

  @override
  State<_CreateGroup> createState() => _CreateGroupState();
}

class _CreateGroupState extends State<_CreateGroup> {
  final _form = GlobalKey<FormState>();
  final _fields = List.generate(4, (_) => TextEditingController());
  bool _saving = false;
  bool _error = false;

  @override
  void dispose() {
    for (final field in _fields) {
      field.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _error = false;
    });
    try {
      await widget.api.send(
        'POST',
        '/api/v1/groups',
        authenticated: true,
        body: {
          'title': {'bn': _fields[0].text.trim(), 'en': _fields[1].text.trim()},
          'description': {
            'bn': _fields[2].text.trim(),
            'en': _fields[3].text.trim(),
          },
        },
      );
      if (mounted) Navigator.of(context).pop();
    } on Exception {
      if (mounted) {
        setState(() {
          _saving = false;
          _error = true;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.groupsCreate)),
      body: Form(
        key: _form,
        child: ListView(
          padding: AppSpace.padding,
          children: [
            for (var index = 0; index < 4; index++)
              TextFormField(
                controller: _fields[index],
                maxLength: index < 2 ? 120 : 2000,
                maxLines: index < 2 ? 1 : 3,
                decoration: InputDecoration(
                  labelText: [
                    l.groupsNameBn,
                    l.groupsNameEn,
                    l.groupsDescriptionBn,
                    l.groupsDescriptionEn,
                  ][index],
                ),
                validator: (value) => value == null || value.trim().isEmpty
                    ? l.apiValidation
                    : null,
              ),
            if (_error) Text(l.serverUnavailable),
            AppButton(label: l.groupsCreate, onPressed: _saving ? null : _save),
          ],
        ),
      ),
    );
  }
}
