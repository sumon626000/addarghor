import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import '../support/support_center.dart';
import 'library_reader.dart';
import 'offline_editions.dart';

class LibraryShelf extends StatefulWidget {
  const LibraryShelf({required this.api, required this.member, super.key});
  final ApiClient api;
  final int member;

  @override
  State<LibraryShelf> createState() => _LibraryShelfState();
}

class _LibraryShelfState extends State<LibraryShelf> {
  final _query = TextEditingController();
  final _items = <Map<String, dynamic>>[];
  List<String> _categories = [];
  int? _next = 1;
  String? _category;
  bool _reading = false;
  bool _loading = false;
  bool _error = false;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  Future<void> _load({bool reset = false}) async {
    if (_loading || (!reset && _next == null)) return;
    setState(() {
      _loading = true;
      _error = false;
    });
    try {
      final uri = Uri(
        path: '/api/v1/library',
        queryParameters: {
          'page': '${reset ? 1 : _next}',
          if (_query.text.trim().isNotEmpty) 'q': _query.text.trim(),
          'category': ?_category,
          if (_reading) 'reading': '1',
        },
      );
      final data = await widget.api.get(uri.toString(), authenticated: true);
      if (!mounted) return;
      setState(() {
        if (reset) _items.clear();
        _items.addAll((data['items'] as List).cast<Map<String, dynamic>>());
        _categories = (data['categories'] as List).cast<String>();
        _next = data['next_page'] as int?;
      });
    } on Exception {
      if (mounted) setState(() => _error = true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  void dispose() {
    _query.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final language = Localizations.localeOf(context).languageCode;
    return RefreshIndicator(
      onRefresh: () => _load(reset: true),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: AppSpace.padding,
        children: [
          TextField(
            controller: _query,
            maxLength: 120,
            onSubmitted: (_) => _load(reset: true),
            decoration: InputDecoration(
              labelText: l.librarySearch,
              suffixIcon: IconButton(
                tooltip: l.librarySearch,
                onPressed: _loading ? null : () => _load(reset: true),
                icon: const Icon(Icons.search),
              ),
            ),
          ),
          DropdownButton<String>(
            value: _category ?? '',
            isExpanded: true,
            items: [
              DropdownMenuItem(value: '', child: Text(l.libraryCategories)),
              for (final category in _categories)
                DropdownMenuItem(value: category, child: Text(category)),
            ],
            onChanged: _loading
                ? null
                : (value) {
                    setState(() => _category = value == '' ? null : value);
                    _load(reset: true);
                  },
          ),
          SwitchListTile(
            title: Text(l.libraryMyReading),
            value: _reading,
            onChanged: _loading
                ? null
                : (value) {
                    setState(() => _reading = value);
                    _load(reset: true);
                  },
          ),
          AppButton(
            label: l.libraryOffline,
            onPressed: () => Navigator.of(context).push<void>(
              MaterialPageRoute(
                builder: (_) =>
                    OfflineShelf(api: widget.api, member: widget.member),
              ),
            ),
          ),
          if (_loading && _items.isEmpty)
            SkeletonList(label: l.checkingConnection),
          if (_error)
            ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: () => _load(reset: true),
            ),
          if (_items.isEmpty && !_loading && !_error)
            EmptyState(title: l.tabBooks, message: l.communityEmpty),
          for (final row in _items)
            AppCard(
              child: ListTile(
                leading: Icon(
                  row['pinned'] == true
                      ? Icons.push_pin_outlined
                      : Icons.menu_book_outlined,
                ),
                title: Text((row['title'] as Map)[language] as String),
                subtitle: Text(row['author'] as String),
                trailing: row['members_only'] == true
                    ? const Icon(Icons.lock_outline)
                    : const Icon(Icons.chevron_right),
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute(
                    builder: (_) => _BookDetail(
                      api: widget.api,
                      member: widget.member,
                      book: row['id'] as int,
                    ),
                  ),
                ),
              ),
            ),
          if (!_loading && _next != null && !_error)
            AppButton(label: l.communityMore, onPressed: _load),
        ],
      ),
    );
  }
}

class _BookDetail extends StatefulWidget {
  const _BookDetail({
    required this.api,
    required this.member,
    required this.book,
  });
  final ApiClient api;
  final int member;
  final int book;

  @override
  State<_BookDetail> createState() => _BookDetailState();
}

class _BookDetailState extends State<_BookDetail> {
  late Future<Map<String, dynamic>> _data = _read();

  Future<Map<String, dynamic>> _read() => widget.api.get(
    '/api/v1/library/books/${widget.book}',
    authenticated: true,
  );

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final language = Localizations.localeOf(context).languageCode;
    return Scaffold(
      appBar: AppBar(title: Text(l.tabBooks)),
      body: FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: () => setState(() => _data = _read()),
            );
          }
          final row = snapshot.data;
          if (row == null) return SkeletonList(label: l.checkingConnection);
          final title = (row['title'] as Map)[language] as String;
          final store = row['store'] as Map?;
          final purchaseRequired = store != null && store['owned'] != true;
          final samplePages = store?['sample_pages'] as int? ?? 0;
          return ListView(
            padding: AppSpace.padding,
            children: [
              Text(title, style: AppType.title),
              Text(row['author'] as String),
              Text((row['description'] as Map)[language] as String),
              if (store == null && row['members_only'] == true)
                Text(l.libraryMembersOnly),
              if (purchaseRequired)
                AppButton(
                  label: l.fullStore,
                  onPressed: () => context.push('/full-store'),
                ),
              TextButton(
                onPressed: () => Navigator.of(context).push<void>(
                  MaterialPageRoute(
                    builder: (_) =>
                        SupportForm(api: widget.api, book: widget.book),
                  ),
                ),
                child: Text(l.helpCopyright),
              ),
              if (!purchaseRequired || samplePages > 0)
                for (final edition in (row['editions'] as List).cast<Map>())
                  ListTile(
                    title: Text(
                      purchaseRequired
                          ? '${l.fullSample} · ${edition['label']}'
                          : edition['label'] as String,
                    ),
                    trailing: const Icon(Icons.menu_book_outlined),
                    onTap: () => Navigator.of(context).push<void>(
                      MaterialPageRoute(
                        builder: (_) => LibraryReader(
                          api: widget.api,
                          member: widget.member,
                          edition: edition['id'] as int,
                          title: title,
                          offlineAllowed:
                              !purchaseRequired &&
                              row['offline_allowed'] == true,
                          sample: purchaseRequired,
                        ),
                      ),
                    ),
                  ),
            ],
          );
        },
      ),
    );
  }
}

class OfflineShelf extends StatefulWidget {
  const OfflineShelf({required this.api, required this.member, super.key});
  final ApiClient api;
  final int member;

  @override
  State<OfflineShelf> createState() => _OfflineShelfState();
}

class _OfflineShelfState extends State<OfflineShelf> {
  late final _copies = OfflineEditions(widget.member);
  late Future<List<Map<String, dynamic>>> _data = _copies.list();

  void _reload() => setState(() => _data = _copies.list());

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.libraryOffline)),
      body: FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: _reload,
            );
          }
          final rows = snapshot.data;
          if (rows == null) return SkeletonList(label: l.checkingConnection);
          return ListView(
            padding: AppSpace.padding,
            children: [
              if (rows.isEmpty)
                EmptyState(title: l.libraryOffline, message: l.communityEmpty),
              for (final row in rows)
                ListTile(
                  title: Text(row['title'] as String),
                  trailing: IconButton(
                    tooltip: l.libraryRemove,
                    icon: const Icon(Icons.delete_outline),
                    onPressed: () async {
                      await _copies.remove(row['id'] as int);
                      if (mounted) _reload();
                    },
                  ),
                  onTap: () async {
                    await Navigator.of(context).push<void>(
                      MaterialPageRoute(
                        builder: (_) => LibraryReader(
                          api: widget.api,
                          member: widget.member,
                          edition: row['id'] as int,
                          title: row['title'] as String,
                          saved: row,
                        ),
                      ),
                    );
                    if (mounted) _reload();
                  },
                ),
            ],
          );
        },
      ),
    );
  }
}
