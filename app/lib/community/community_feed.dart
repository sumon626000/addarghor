import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

part 'community_item.dart';
part 'community_detail.dart';

enum CommunityFeedKind { home, addas, announcements }

class CommunityFeed extends StatefulWidget {
  const CommunityFeed({
    required this.api,
    required this.kind,
    this.focus,
    this.startWithBookings = false,
    super.key,
  });

  final ApiClient api;
  final CommunityFeedKind kind;
  final int? focus;
  final bool startWithBookings;

  @override
  State<CommunityFeed> createState() => _CommunityFeedState();
}

class _CommunityFeedState extends State<CommunityFeed> {
  final _items = <Map<String, dynamic>>[];
  int? _next = 1;
  bool _loading = false;
  bool _error = false;
  late bool _mine = widget.startWithBookings;
  Map<String, dynamic>? _membership;
  Map<String, dynamic>? _nextAdda;
  List<String> _sections = const [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load({bool refresh = false}) async {
    if (_loading || (!refresh && _next == null)) return;
    final page = refresh ? 1 : _next;
    setState(() {
      _loading = true;
      _error = false;
    });
    try {
      final data = await widget.api.get(
        '/api/v1/${widget.kind.name}?page=$page${_mine ? '&mine=1' : ''}',
        authenticated: true,
      );
      final rows = (data['items'] as List)
          .cast<Map<String, dynamic>>()
          .toList();
      final id = widget.focus;
      if (page == 1 && id != null) {
        final index = rows.indexWhere((row) => row['id'] == id);
        if (index >= 0) {
          rows.insert(0, rows.removeAt(index));
        } else {
          try {
            rows.insert(
              0,
              await widget.api.get(
                '/api/v1/${widget.kind.name}/$id',
                authenticated: true,
              ),
            );
          } on Exception {
            // Ended or no longer accessible content stays off the list.
          }
        }
      }
      if (!mounted) return;
      setState(() {
        if (refresh) _items.clear();
        final listed = _items.map((item) => item['id']).toSet();
        _items.addAll(rows.where((row) => !listed.contains(row['id'])));
        _next = data['next_page'] as int?;
        _membership = data['membership'] as Map<String, dynamic>?;
        _nextAdda = data['next_adda'] as Map<String, dynamic>?;
        _sections = (data['sections'] as List?)?.cast<String>() ?? const [];
      });
    } on Exception {
      if (mounted) setState(() => _error = true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final remaining = _membership?['days_remaining'] as int?;
    final title = switch (widget.kind) {
      CommunityFeedKind.home => l.tabHome,
      CommunityFeedKind.addas => l.communityAddas,
      CommunityFeedKind.announcements => l.communityAnnouncements,
    };
    final list = RefreshIndicator(
      onRefresh: () => _load(refresh: true),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: AppSpace.padding,
        children: [
          if (widget.kind == CommunityFeedKind.home)
            for (final section in _sections) ...[
              if (section == 'membership' && _membership != null)
                AppCard(
                  child: ListTile(
                    title: Text(l.payMembership),
                    subtitle: Text(
                      remaining == null
                          ? (_membership!['active'] == true
                                ? l.galleryMembershipDetail
                                : l.shellMembershipTitle)
                          : l.payRemaining(
                              AppFormats(
                                Localizations.localeOf(context),
                              ).number(remaining),
                            ),
                    ),
                    trailing: TextButton(
                      onPressed: () => context.push('/membership'),
                      child: Text(l.payRenew),
                    ),
                  ),
                ),
              if (section == 'addas' && _nextAdda != null)
                _CommunityItem(
                  item: _nextAdda!,
                  isAdda: true,
                  api: widget.api,
                  onChange: () => _load(refresh: true),
                ),
              if (section == 'addas')
                AppButton(
                  label: l.communityAddas,
                  onPressed: () => context.push('/addas'),
                ),
              const SizedBox(height: AppSpace.sm),
              if (section == 'announcement')
                AppButton(
                  label: l.communityAnnouncements,
                  onPressed: () => context.push('/announcements'),
                ),
              for (final item in _items.where(
                (item) => item['kind'] == section,
              ))
                Padding(
                  padding: const EdgeInsets.only(top: AppSpace.sm),
                  child: _CommunityItem(
                    item: item,
                    isAdda: false,
                    api: widget.api,
                    onChange: () => _load(refresh: true),
                  ),
                ),
            ],
          if (widget.kind == CommunityFeedKind.addas)
            SwitchListTile(
              title: Text(l.communityMyBookings),
              value: _mine,
              onChanged: _loading
                  ? null
                  : (value) {
                      setState(() {
                        _mine = value;
                        _items.clear();
                        _next = 1;
                      });
                      _load(refresh: true);
                    },
            ),
          if (widget.kind != CommunityFeedKind.home &&
              _items.isEmpty &&
              !_loading &&
              !_error)
            EmptyState(title: title, message: l.communityEmpty),
          for (final item
              in widget.kind == CommunityFeedKind.home
                  ? const <Map<String, dynamic>>[]
                  : _items)
            Padding(
              padding: const EdgeInsets.only(bottom: AppSpace.sm),
              child: _CommunityItem(
                item: item,
                isAdda: widget.kind == CommunityFeedKind.addas,
                api: widget.api,
                onChange: () => _load(refresh: true),
              ),
            ),
          if (_loading) SkeletonList(label: l.checkingConnection),
          if (_error)
            ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: _load,
            ),
          if (!_loading && !_error && _next != null)
            AppButton(label: l.communityMore, onPressed: _load),
        ],
      ),
    );
    return widget.kind == CommunityFeedKind.home
        ? list
        : Scaffold(
            appBar: AppBar(title: Text(title)),
            body: SafeArea(child: list),
          );
  }
}
