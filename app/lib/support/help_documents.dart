import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class HelpDocuments extends StatefulWidget {
  const HelpDocuments({
    required this.api,
    this.faq = false,
    this.onAccepted,
    super.key,
  });

  final ApiClient api;
  final bool faq;
  final Future<void> Function()? onAccepted;

  @override
  State<HelpDocuments> createState() => _HelpDocumentsState();
}

class _HelpDocumentsState extends State<HelpDocuments> {
  final _search = TextEditingController();
  final _accepted = <int>{};
  late Future<Map<String, dynamic>> _data = _load();
  bool _saving = false;
  bool _failed = false;
  int _page = 1;
  String? _category;

  Future<Map<String, dynamic>> _load() {
    final query = _search.text.trim();
    final path = widget.faq
        ? Uri(
            path: '/api/v1/faq',
            queryParameters: {
              'page': '$_page',
              if (query.isNotEmpty) 'q': query,
              'category': ?_category,
            },
          ).toString()
        : widget.onAccepted == null
        ? '/api/v1/policies'
        : '/api/v1/policies/pending';
    return widget.api.get(path, authenticated: widget.onAccepted != null);
  }

  Future<void> _accept() async {
    setState(() {
      _saving = true;
      _failed = false;
    });
    try {
      if (_accepted.isNotEmpty) {
        await widget.api.send(
          'POST',
          '/api/v1/policies/consent',
          body: {'articles': _accepted.toList()},
          authenticated: true,
        );
      }
      await widget.onAccepted!();
    } on Exception {
      if (mounted) {
        setState(() {
          _failed = true;
          _accepted.clear();
          _data = _load();
        });
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final language = Localizations.localeOf(context).languageCode;
    final caption = widget.faq ? l.helpFaq : l.helpPolicies;
    return Scaffold(
      appBar: AppBar(title: Text(caption)),
      body: SafeArea(
        child: FutureBuilder(
          future: _data,
          builder: (context, snapshot) {
            if (snapshot.hasError) {
              return ErrorRetry(
                message: l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: () => setState(() => _data = _load()),
              );
            }
            if (!snapshot.hasData) {
              return SkeletonList(label: l.checkingConnection);
            }
            final items = (snapshot.data!['items'] as List).cast<Map>();
            return ListView(
              padding: AppSpace.padding,
              children: [
                if (widget.faq)
                  TextField(
                    controller: _search,
                    maxLength: 100,
                    decoration: InputDecoration(
                      labelText: l.helpFaqSearch,
                      suffixIcon: IconButton(
                        tooltip: l.helpFaqSearch,
                        icon: const Icon(Icons.search),
                        onPressed: () => setState(() {
                          _page = 1;
                          _data = _load();
                        }),
                      ),
                    ),
                    onSubmitted: (_) => setState(() {
                      _page = 1;
                      _data = _load();
                    }),
                  ),
                if (items.isEmpty)
                  EmptyState(title: caption, message: l.communityEmpty),
                if (widget.faq)
                  DropdownButton<String>(
                    value: _category ?? '',
                    isExpanded: true,
                    items: [
                      DropdownMenuItem(
                        value: '',
                        child: Text(l.libraryCategories),
                      ),
                      for (final name
                          in (snapshot.data!['categories'] as List)
                              .cast<String>())
                        DropdownMenuItem(value: name, child: Text(name)),
                    ],
                    onChanged: (value) => setState(() {
                      _category = value == '' ? null : value;
                      _page = 1;
                      _data = _load();
                    }),
                  ),
                for (final item in items)
                  AppCard(
                    child: ExpansionTile(
                      title: Text((item['title'] as Map)[language] as String),
                      subtitle: Text(
                        widget.faq
                            ? item['category']?.toString() ?? ''
                            : '${l.helpVersion} ${item['version']}',
                      ),
                      children: [
                        Padding(
                          padding: AppSpace.padding,
                          child: SelectableText(
                            (item['body'] as Map)[language] as String,
                          ),
                        ),
                        if (widget.onAccepted != null)
                          CheckboxListTile(
                            value: _accepted.contains(item['id']),
                            title: Text(l.helpAgree),
                            onChanged: _saving
                                ? null
                                : (value) => setState(() {
                                    if (value == true) {
                                      _accepted.add(item['id'] as int);
                                    } else {
                                      _accepted.remove(item['id']);
                                    }
                                  }),
                          ),
                      ],
                    ),
                  ),
                if (_failed) Text(l.serverUnavailable),
                if (widget.onAccepted != null)
                  AppButton(
                    label: l.helpAccept,
                    onPressed:
                        _saving ||
                            !items.every((row) => _accepted.contains(row['id']))
                        ? null
                        : _accept,
                  ),
                if (_page > 1)
                  AppButton(
                    label: l.profilePrevious,
                    onPressed: () => setState(() {
                      _page--;
                      _data = _load();
                    }),
                  ),
                if (snapshot.data!['next_page'] case final int page)
                  AppButton(
                    label: l.communityMore,
                    onPressed: () => setState(() {
                      _page = page;
                      _data = _load();
                    }),
                  ),
              ],
            );
          },
        ),
      ),
    );
  }
}
