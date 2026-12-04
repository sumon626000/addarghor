import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class NoticeBell extends StatefulWidget {
  const NoticeBell({required this.api, super.key});

  final ApiClient api;

  @override
  State<NoticeBell> createState() => _NoticeBellState();
}

class _NoticeBellState extends State<NoticeBell> {
  late Future<int> _count = _load();

  Future<int> _load() async {
    try {
      final data = await widget.api.get(
        '/api/v1/notifications/unread',
        authenticated: true,
      );
      return data['count'] as int;
    } on Exception {
      return 0;
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    return IconButton(
      tooltip: l.noticeTitle,
      onPressed: () async {
        await context.push('/notifications');
        if (mounted) setState(() => _count = _load());
      },
      icon: FutureBuilder<int>(
        future: _count,
        builder: (context, value) {
          final count = value.data ?? 0;
          return Badge(
            isLabelVisible: count > 0,
            label: Text(count > 99 ? '${fmt.number(99)}+' : fmt.number(count)),
            child: const Icon(Icons.notifications_outlined),
          );
        },
      ),
    );
  }
}
