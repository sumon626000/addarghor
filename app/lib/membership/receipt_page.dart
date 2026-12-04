import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

import '../account/account_scaffold.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import '../shell/shell_state.dart';
import 'receipt_print.dart';

class ReceiptPage extends StatefulWidget {
  const ReceiptPage({
    required this.controller,
    required this.api,
    required this.id,
    super.key,
  });
  final ShellController controller;
  final ApiClient api;
  final String id;
  @override
  State<ReceiptPage> createState() => _ReceiptPageState();
}

class _ReceiptPageState extends State<ReceiptPage> {
  late Future<Map<String, dynamic>> _data = _load();
  Future<Map<String, dynamic>> _load() =>
      widget.api.get('/api/v1/receipts/${widget.id}', authenticated: true);

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final locale = Localizations.localeOf(context);
    final fmt = AppFormats(locale);
    return FutureBuilder<Map<String, dynamic>>(
      future: _data,
      builder: (context, state) {
        final data = state.data;
        final company = data?['company'];
        final time = DateTime.tryParse(
          data?['verified_at']?.toString() ?? '',
        )?.toLocal();
        return AccountScaffold(
          controller: widget.controller,
          title: l.payReceipt,
          children: [
            if (state.connectionState != ConnectionState.done)
              SkeletonList(label: l.checkingConnection),
            if (state.hasError)
              ErrorRetry(
                message: l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: () => setState(() => _data = _load()),
              ),
            if (data != null) ...[
              if (company is Map && company['name'] is String)
                Text(company['name'] as String),
              SelectableText(widget.id),
              if (time != null) Text('${fmt.date(time)} · ${fmt.time(time)}'),
              Text(data['method'] as String),
              for (final item in (data['items'] as List).whereType<Map>())
                ListTile(
                  title: Text(item['name'][locale.languageCode] as String),
                  trailing: Text(fmt.bdt((item['price_bdt'] as int) * 100)),
                ),
              Text(fmt.bdt(data['amount_minor'] as int)),
              if (!kIsWeb && defaultTargetPlatform == TargetPlatform.android)
                AppButton(
                  label: l.payPrint,
                  action: AppAction.secondary,
                  onPressed: () async {
                    try {
                      await printMembershipReceipt(data, l, fmt);
                    } on Exception {
                      if (context.mounted) {
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(l.apiUnavailable)),
                        );
                      }
                    }
                  },
                ),
            ],
          ],
        );
      },
    );
  }
}
