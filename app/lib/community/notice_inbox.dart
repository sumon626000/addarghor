import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import 'member_push.dart';

class NoticeInbox extends StatefulWidget {
  const NoticeInbox({required this.api, this.focus, super.key});

  final ApiClient api;
  final int? focus;

  @override
  State<NoticeInbox> createState() => _NoticeInboxState();
}

class _NoticeInboxState extends State<NoticeInbox> {
  final _items = <Map<String, dynamic>>[];
  int? _page = 1;
  bool _busy = false;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load({bool reset = false}) async {
    if (_busy || (_page == null && !reset)) return;
    setState(() {
      _busy = true;
      _failed = false;
    });
    try {
      final data = await widget.api.get(
        '/api/v1/notifications?page=${reset ? 1 : _page}',
        authenticated: true,
      );
      final rows = (data['items'] as List).cast<Map<String, dynamic>>();
      final focus = widget.focus;
      if (focus != null &&
          (reset || _page == 1) &&
          !rows.any((row) => row['id'] == focus)) {
        try {
          rows.insert(
            0,
            await widget.api.get(
              '/api/v1/notifications/$focus',
              authenticated: true,
            ),
          );
        } on Exception {
          // A dismissed or previous account's notice is intentionally unavailable.
        }
      }
      if (!mounted) return;
      setState(() {
        if (reset) _items.clear();
        _items.addAll(
          rows
              .where((row) => !_items.any((old) => old['id'] == row['id']))
              .toList(),
        );
        _page = data['next_page'] as int?;
      });
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _change(String path, String method, VoidCallback update) async {
    final l = AppLocalizations.of(context)!;
    try {
      await widget.api.send(method, path, authenticated: true);
      if (mounted) setState(update);
    } on Exception {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(l.serverUnavailable)));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    return Scaffold(
      appBar: AppBar(
        title: Text(l.noticeTitle),
        actions: [
          IconButton(
            tooltip: l.noticeMarkAll,
            onPressed: () => _change('/api/v1/notifications/read', 'PUT', () {
              for (final item in _items) {
                item['read'] = true;
              }
            }),
            icon: const Icon(Icons.done_all),
          ),
          IconButton(
            tooltip: l.noticeSettings,
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => NoticeSettings(api: widget.api),
              ),
            ),
            icon: const Icon(Icons.settings_outlined),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () => _load(reset: true),
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: AppSpace.padding,
          children: [
            if (_items.isEmpty && !_busy && !_failed)
              EmptyState(title: l.noticeTitle, message: l.communityEmpty),
            for (final item in _items)
              AppCard(
                child: ListTile(
                  leading: Icon(
                    item['id'] == widget.focus
                        ? Icons.notifications_active
                        : (item['read'] == true
                              ? Icons.notifications_none
                              : Icons.notifications),
                  ),
                  title: Text(
                    (item['title'] as Map)[fmt.locale.languageCode] as String,
                  ),
                  subtitle: Text(
                    fmt.date(
                      DateTime.parse(item['created_at'].toString()).toLocal(),
                    ),
                  ),
                  trailing: IconButton(
                    tooltip: l.noticeDelete,
                    onPressed: () => _change(
                      '/api/v1/notifications/${item['id']}',
                      'DELETE',
                      () => _items.remove(item),
                    ),
                    icon: const Icon(Icons.delete_outline),
                  ),
                  onTap: () {
                    _change(
                      '/api/v1/notifications/${item['id']}/read',
                      'PUT',
                      () => item['read'] = true,
                    );
                    final destination = item['destination'];
                    if (const [
                      '/membership',
                      '/account',
                      '/payment-history',
                      '/addas',
                      '/groups',
                      '/chat',
                      '/support',
                      '/music',
                      '/books',
                      '/home',
                      '/full-store',
                      '/full-rewards',
                      '/announcements',
                    ].contains(destination)) {
                      final reference = item['reference'];
                      if (reference is int &&
                          (destination == '/support' ||
                              destination == '/addas' ||
                              destination == '/announcements')) {
                        context.push('$destination?id=$reference');
                      } else {
                        context.push(destination as String);
                      }
                    }
                  },
                ),
              ),
            if (_busy) SkeletonList(label: l.checkingConnection),
            if (_failed)
              ErrorRetry(
                message: l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: _load,
              ),
            if (!_busy && !_failed && _page != null)
              AppButton(label: l.communityMore, onPressed: _load),
          ],
        ),
      ),
    );
  }
}

class NoticeSettings extends StatefulWidget {
  const NoticeSettings({required this.api, super.key});

  final ApiClient api;

  @override
  State<NoticeSettings> createState() => _NoticeSettingsState();
}

class _NoticeSettingsState extends State<NoticeSettings> {
  late Future<Map<String, dynamic>> _data = _load();
  bool _busy = false;
  bool? _granted;
  bool _saveFailed = false;

  Future<Map<String, dynamic>> _load() =>
      widget.api.get('/api/v1/notification-settings', authenticated: true);

  Future<void> _save(Map<String, dynamic> values) async {
    setState(() {
      _busy = true;
      _saveFailed = false;
    });
    try {
      final saved = await widget.api.send(
        'PUT',
        '/api/v1/notification-settings',
        body: values,
        authenticated: true,
      );
      if (mounted) setState(() => _data = Future.value(saved));
    } on Exception {
      if (mounted) setState(() => _saveFailed = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pickQuietHours(Map<String, dynamic> values) async {
    final l = AppLocalizations.of(context)!;
    final start = await showTimePicker(
      context: context,
      initialTime: _time(values['quiet_start'] as int? ?? 1320),
      helpText: l.noticeQuietStart,
    );
    if (start == null || !mounted) return;
    final end = await showTimePicker(
      context: context,
      initialTime: _time(values['quiet_end'] as int? ?? 420),
      helpText: l.noticeQuietEnd,
    );
    if (end == null || !mounted) return;
    if (start == end) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(l.noticeQuietDifferent)));
      return;
    }
    await _save({
      ...values,
      'quiet_start': start.hour * 60 + start.minute,
      'quiet_end': end.hour * 60 + end.minute,
    });
  }

  TimeOfDay _time(int minutes) =>
      TimeOfDay(hour: minutes ~/ 60, minute: minutes % 60);

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.noticeSettings)),
      body: ListView(
        padding: AppSpace.padding,
        children: [
          Text(l.noticeExplanation),
          AppButton(
            label: l.noticePermission,
            onPressed: () async {
              final allowed = await MemberPush.instance.sync(
                widget.api,
                ask: true,
              );
              if (mounted) setState(() => _granted = allowed);
            },
          ),
          if (_granted == false) Text(l.noticeUnavailable),
          if (_saveFailed) Text(l.serverUnavailable),
          FutureBuilder(
            future: _data,
            builder: (context, snapshot) {
              if (snapshot.hasError) {
                return ErrorRetry(
                  message: l.serverUnavailable,
                  retryLabel: l.retry,
                  onRetry: () => setState(() => _data = _load()),
                );
              }
              final values = snapshot.data;
              if (values == null) {
                return SkeletonList(label: l.checkingConnection);
              }
              final labels = {
                'adda': l.noticeAdda,
                'announcement': l.noticeAnnouncements,
                'membership': l.noticeMembership,
                if (values['promo_available'] == true) 'promos': l.fullPromo,
                'chat': l.tabGroups,
                'hide_preview': l.noticeHidePreview,
              };
              final start = values['quiet_start'] as int?;
              final end = values['quiet_end'] as int?;
              return Column(
                children: [
                  for (final entry in labels.entries)
                    SwitchListTile(
                      title: Text(entry.value),
                      value: values[entry.key] == true,
                      onChanged: _busy
                          ? null
                          : (value) => _save({...values, entry.key: value}),
                    ),
                  ListTile(
                    title: Text(l.noticeQuietHours),
                    subtitle: start == null || end == null
                        ? null
                        : Text(
                            '${_time(start).format(context)} – ${_time(end).format(context)}',
                          ),
                    onTap: _busy ? null : () => _pickQuietHours(values),
                    trailing: start == null
                        ? null
                        : IconButton(
                            tooltip: l.noticeQuietClear,
                            onPressed: _busy
                                ? null
                                : () => _save({
                                    ...values,
                                    'quiet_start': null,
                                    'quiet_end': null,
                                  }),
                            icon: const Icon(Icons.clear),
                          ),
                  ),
                ],
              );
            },
          ),
        ],
      ),
    );
  }
}
