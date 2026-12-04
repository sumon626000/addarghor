import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../membership/checkout.dart';
import '../network/api_client.dart';
import '../shell/shell_state.dart';

class StoreFront extends StatefulWidget {
  const StoreFront({required this.controller, super.key});

  final ShellController controller;

  @override
  State<StoreFront> createState() => _StoreFrontState();
}

class _StoreFrontState extends State<StoreFront> {
  ApiClient get _api => widget.controller.memberApi!.client;
  late String _type = widget.controller.fullFlag('shop_emoji')
      ? 'emoji'
      : 'book';
  int _page = 1;
  bool _owned = false;
  bool _wishlist = false;
  String? _box;
  late Future<Map<String, dynamic>> _data = _get();

  Future<Map<String, dynamic>> _get() => _api.get(
    Uri(
      path: '/api/v1/full/store/$_type',
      queryParameters: {
        'page': '$_page',
        'section': ?_box,
        if (_owned) 'owned': '1',
        if (_wishlist) 'wishlist': '1',
      },
    ).toString(),
    authenticated: true,
  );

  void _reset(VoidCallback change) => setState(() {
    change();
    _page = 1;
    _data = _get();
  });

  String _section(AppLocalizations l, String key) => switch (key) {
    'joy' => l.fullJoy,
    'care' => l.fullCare,
    'tea' => l.fullTea,
    'festival' => l.fullFestival,
    'nature' => l.fullNature,
    _ => l.libraryCategories,
  };

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final lang = Localizations.localeOf(context).languageCode;
    final fmt = AppFormats(Localizations.localeOf(context));
    final emoji = widget.controller.fullFlag('shop_emoji');
    final books = widget.controller.fullFlag('paid_books_store');
    return Scaffold(
      appBar: AppBar(title: Text(l.fullStore)),
      body: FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          final data = snapshot.data;
          final rows =
              (data?['items'] as List?)?.cast<Map<String, dynamic>>() ?? [];
          return ListView(
            padding: AppSpace.padding,
            children: [
              DropdownButton<String>(
                value: _type,
                isExpanded: true,
                items: [
                  if (emoji)
                    DropdownMenuItem(value: 'emoji', child: Text(l.fullEmoji)),
                  if (books)
                    DropdownMenuItem(value: 'book', child: Text(l.fullBooks)),
                  if (emoji && books)
                    DropdownMenuItem(
                      value: 'bundle',
                      child: Text(l.fullBundles),
                    ),
                ],
                onChanged: (value) {
                  if (value != null) {
                    _reset(() {
                      _type = value;
                      _wishlist = false;
                      _box = null;
                    });
                  }
                },
              ),
              if (_type == 'emoji')
                DropdownButton<String>(
                  value: _box ?? '',
                  isExpanded: true,
                  items: [
                    DropdownMenuItem(
                      value: '',
                      child: Text(l.libraryCategories),
                    ),
                    for (final key in const [
                      'joy',
                      'care',
                      'tea',
                      'festival',
                      'nature',
                    ])
                      DropdownMenuItem(
                        value: key,
                        child: Text(_section(l, key)),
                      ),
                  ],
                  onChanged: (value) =>
                      _reset(() => _box = value == '' ? null : value),
                ),
              if (_type != 'bundle')
                SwitchListTile(
                  title: Text(l.fullRestore),
                  value: _owned,
                  onChanged: (value) => _reset(() => _owned = value),
                ),
              if (_type == 'book')
                SwitchListTile(
                  title: Text(l.fullWishlist),
                  value: _wishlist,
                  onChanged: (value) => _reset(() => _wishlist = value),
                ),
              if (snapshot.hasError)
                ErrorRetry(
                  message: l.serverUnavailable,
                  retryLabel: l.retry,
                  onRetry: () => _reset(() {}),
                ),
              if (!snapshot.hasData && !snapshot.hasError)
                SkeletonList(label: l.checkingConnection),
              if (snapshot.hasData && rows.isEmpty)
                EmptyState(title: l.fullStore, message: l.communityEmpty),
              for (final row in rows)
                AppCard(
                  child: ListTile(
                    leading: row['has_art'] == true
                        ? StoreArt(api: _api, code: row['code'] as String)
                        : null,
                    title: Text((row['title'] as Map)[lang] as String),
                    subtitle: Text(
                      row['owned'] == true
                          ? l.fullOwned
                          : fmt.bdt(row['price_minor'] as int),
                    ),
                    onTap: () async {
                      await Navigator.of(context).push<void>(
                        MaterialPageRoute(
                          builder: (_) => _StoreDetail(
                            controller: widget.controller,
                            row: row,
                          ),
                        ),
                      );
                      if (mounted) _reset(() {});
                    },
                  ),
                ),
              if (_page > 1)
                AppButton(
                  label: l.profilePrevious,
                  onPressed: () => setState(() {
                    _page--;
                    _data = _get();
                  }),
                ),
              if (data?['next_page'] case final int page)
                AppButton(
                  label: l.communityMore,
                  onPressed: () => setState(() {
                    _page = page;
                    _data = _get();
                  }),
                ),
            ],
          );
        },
      ),
    );
  }
}

class StoreArt extends StatefulWidget {
  const StoreArt({required this.api, required this.code, super.key});
  final ApiClient api;
  final String code;

  @override
  State<StoreArt> createState() => _StoreArtState();
}

class _StoreArtState extends State<StoreArt> {
  late Future<Map<String, dynamic>> _data = _load();
  Future<Map<String, dynamic>> _load() => widget.api.get(
    '/api/v1/full/art/${Uri.encodeComponent(widget.code)}',
    authenticated: true,
  );

  @override
  void didUpdateWidget(covariant StoreArt oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.code != widget.code || oldWidget.api != widget.api) {
      _data = _load();
    }
  }

  @override
  Widget build(BuildContext context) => FutureBuilder(
    future: _data,
    builder: (context, snapshot) {
      final encoded = snapshot.data?['image'];
      if (encoded is! String) return const Icon(Icons.emoji_emotions_outlined);
      return Image.memory(
        base64Decode(encoded),
        width: AppMetrics.avatarStandard,
        height: AppMetrics.avatarStandard,
        fit: BoxFit.contain,
        errorBuilder: (_, _, _) => const Icon(Icons.emoji_emotions_outlined),
      );
    },
  );
}

class _StoreDetail extends StatefulWidget {
  const _StoreDetail({required this.controller, required this.row});

  final ShellController controller;
  final Map<String, dynamic> row;

  @override
  State<_StoreDetail> createState() => _StoreDetailState();
}

class _StoreDetailState extends State<_StoreDetail> {
  late bool _wished = widget.row['wished'] == true;
  bool _failed = false;
  ApiClient get _api => widget.controller.memberApi!.client;

  Future<void> _wish() async {
    try {
      final result = await _api.send(
        'PUT',
        '/api/v1/full/books/${widget.row['id']}/wishlist',
        authenticated: true,
        body: {'wished': !_wished},
      );
      if (mounted) setState(() => _wished = result['wished'] == true);
    } on Exception {
      if (mounted) setState(() => _failed = true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final lang = Localizations.localeOf(context).languageCode;
    final row = widget.row;
    final title = (row['title'] as Map)[lang] as String;
    final owned = row['owned'] == true;
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: ListView(
        padding: AppSpace.padding,
        children: [
          if (row['has_art'] == true)
            Center(
              child: StoreArt(api: _api, code: row['code'] as String),
            ),
          Text((row['description'] as Map)[lang] as String),
          if (row['type'] == 'book') ...[
            SwitchListTile(
              title: Text(l.fullWishlist),
              value: _wished,
              onChanged: (_) => _wish(),
            ),
            AppButton(
              label: l.fullReviews,
              onPressed: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => _Reviews(
                    api: _api,
                    id: row['id'] as int,
                    canWrite: owned,
                  ),
                ),
              ),
            ),
          ],
          if (owned) Text(l.fullOwned),
          if (!owned && appFlavor == 'play')
            Text(l.fullPlayPurchaseUnavailable),
          if (!owned && appFlavor != 'play')
            AppButton(
              label: l.fullBuy,
              onPressed: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => CheckoutPage(
                    controller: widget.controller,
                    api: _api,
                    packageCode: row['code'] as String,
                    packageName: title,
                    shop: true,
                  ),
                ),
              ),
            ),
          if (_failed) Text(l.serverUnavailable),
        ],
      ),
    );
  }
}

class _Reviews extends StatefulWidget {
  const _Reviews({required this.api, required this.id, required this.canWrite});
  final ApiClient api;
  final int id;
  final bool canWrite;

  @override
  State<_Reviews> createState() => _ReviewsState();
}

class _ReviewsState extends State<_Reviews> {
  late Future<Map<String, dynamic>> _data = _read();
  final _body = TextEditingController();
  int _page = 1;
  int _rating = 5;
  bool _busy = false;
  bool _failed = false;
  bool _sent = false;

  Future<Map<String, dynamic>> _read() => widget.api.get(
    '/api/v1/full/books/${widget.id}/reviews?page=$_page',
    authenticated: true,
  );
  Future<void> _submit() async {
    if (_body.text.trim().isEmpty || _busy) return;
    setState(() => _busy = true);
    try {
      await widget.api.send(
        'PUT',
        '/api/v1/full/books/${widget.id}/review',
        body: {'rating': _rating, 'body': _body.text.trim()},
        authenticated: true,
      );
      if (mounted) {
        setState(() {
          _sent = true;
          _failed = false;
          _body.clear();
        });
      }
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    _body.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    return Scaffold(
      appBar: AppBar(title: Text(l.fullReviews)),
      body: ListView(
        padding: AppSpace.padding,
        children: [
          if (widget.canWrite) ...[
            DropdownButton<int>(
              value: _rating,
              items: [
                for (var value = 1; value <= 5; value++)
                  DropdownMenuItem(
                    value: value,
                    child: Text('${fmt.number(value)} ★'),
                  ),
              ],
              onChanged: (value) => setState(() => _rating = value ?? 5),
            ),
            TextField(
              controller: _body,
              maxLength: 1000,
              decoration: InputDecoration(labelText: l.fullReviews),
            ),
            AppButton(label: l.groupsSend, onPressed: _busy ? null : _submit),
          ],
          if (_sent) Text(l.fullReviewPending),
          if (_failed) Text(l.serverUnavailable),
          FutureBuilder(
            future: _data,
            builder: (context, snapshot) {
              if (snapshot.hasError) {
                return ErrorRetry(
                  message: l.serverUnavailable,
                  retryLabel: l.retry,
                  onRetry: () => setState(() => _data = _read()),
                );
              }
              if (!snapshot.hasData) {
                return SkeletonList(label: l.checkingConnection);
              }
              final rows = (snapshot.data!['items'] as List).cast<Map>();
              return Column(
                children: [
                  for (final row in rows)
                    ListTile(
                      title: Text(row['body'] as String),
                      trailing: Text('${fmt.number(row['rating'] as int)} ★'),
                    ),
                  if (_page > 1)
                    TextButton(
                      onPressed: () => setState(() {
                        _page--;
                        _data = _read();
                      }),
                      child: Text(l.profilePrevious),
                    ),
                  if (snapshot.data!['next_page'] case final int page)
                    TextButton(
                      onPressed: () => setState(() {
                        _page = page;
                        _data = _read();
                      }),
                      child: Text(l.communityMore),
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
