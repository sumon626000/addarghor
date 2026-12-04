import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import 'store_front.dart';

class EmojiPicker extends StatefulWidget {
  const EmojiPicker({required this.api, super.key});
  final ApiClient api;

  @override
  State<EmojiPicker> createState() => _EmojiPickerState();
}

class _EmojiPickerState extends State<EmojiPicker> {
  int _page = 1;
  late Future<Map<String, dynamic>> _data = _read();
  Future<Map<String, dynamic>> _read() => widget.api.get(
    '/api/v1/full/store/emoji?owned=1&page=$_page',
    authenticated: true,
  );

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final locale = Localizations.localeOf(context).languageCode;
    return FutureBuilder(
      future: _data,
      builder: (context, snapshot) {
        if (snapshot.hasError) {
          return ErrorRetry(
            message: l.serverUnavailable,
            retryLabel: l.retry,
            onRetry: () => setState(() => _data = _read()),
          );
        }
        final data = snapshot.data;
        if (data == null) return SkeletonList(label: l.checkingConnection);
        final items = (data['items'] as List).cast<Map>();
        return ListView(
          padding: AppSpace.padding,
          children: [
            if (items.isEmpty)
              EmptyState(title: l.fullEmoji, message: l.communityEmpty),
            for (final row in items)
              ListTile(
                leading: StoreArt(api: widget.api, code: row['code'] as String),
                title: Text((row['title'] as Map)[locale] as String),
                onTap: () => Navigator.pop(context, row['code'] as String),
              ),
            if (_page > 1)
              TextButton(
                onPressed: () => setState(() {
                  _page--;
                  _data = _read();
                }),
                child: Text(l.profilePrevious),
              ),
            if (data['next_page'] case final int page)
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
    );
  }
}

class EmojiText extends StatelessWidget {
  const EmojiText({
    required this.body,
    required this.api,
    required this.enabled,
    super.key,
  });
  final String body;
  final ApiClient api;
  final bool enabled;

  @override
  Widget build(BuildContext context) {
    if (!body.contains('[[e:')) return Text(body);
    final tokens = RegExp(r'\[\[e:([a-z0-9_-]{1,48})\]\]');
    if (!enabled) return Text(body.replaceAll(tokens, '◇'));
    final spans = <InlineSpan>[];
    var cursor = 0;
    for (final match in tokens.allMatches(body)) {
      if (match.start > cursor) {
        spans.add(TextSpan(text: body.substring(cursor, match.start)));
      }
      spans.add(
        WidgetSpan(
          alignment: PlaceholderAlignment.middle,
          child: StoreArt(api: api, code: match.group(1)!),
        ),
      );
      cursor = match.end;
    }
    if (cursor < body.length) spans.add(TextSpan(text: body.substring(cursor)));
    return Text.rich(TextSpan(children: spans));
  }
}
