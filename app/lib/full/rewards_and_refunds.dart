import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class RewardsAndRefunds extends StatefulWidget {
  const RewardsAndRefunds({required this.api, this.refunds = false, super.key});
  final ApiClient api;
  final bool refunds;

  @override
  State<RewardsAndRefunds> createState() => _RewardsAndRefundsState();
}

class _RewardsAndRefundsState extends State<RewardsAndRefunds> {
  late Future<Map<String, dynamic>> _data = _read();
  final _entry = TextEditingController();
  bool _busy = false;
  bool _failed = false;
  int _page = 1;

  Future<Map<String, dynamic>> _read() async {
    if (!widget.refunds) {
      return widget.api.get('/api/v1/full/rewards', authenticated: true);
    }
    final orders = await widget.api.get(
      '/api/v1/orders?page=$_page',
      authenticated: true,
    );
    final requests = await widget.api.get(
      '/api/v1/full/refunds',
      authenticated: true,
    );
    return orders..['refunds'] = requests['items'];
  }

  Future<void> _send(String path, [Map<String, Object?>? body]) async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _failed = false;
    });
    try {
      await widget.api.send('POST', path, body: body, authenticated: true);
      if (mounted) setState(() => _data = _read());
    } on Exception {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _refund(String order) async {
    final l = AppLocalizations.of(context)!;
    _entry.clear();
    final reason = await showDialog<String>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text(l.fullRefund),
        content: TextField(
          controller: _entry,
          maxLength: 1000,
          maxLines: 3,
          decoration: InputDecoration(labelText: l.groupsReportReason),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialog),
            child: Text(l.authCancel),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialog, _entry.text.trim()),
            child: Text(l.groupsSend),
          ),
        ],
      ),
    );
    if (reason != null && reason.isNotEmpty && mounted) {
      await _send('/api/v1/full/refunds/$order', {'reason': reason});
    }
  }

  @override
  void dispose() {
    _entry.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    return Scaffold(
      appBar: AppBar(
        title: Text(widget.refunds ? l.fullRefund : l.fullRewards),
      ),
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
          final rows = snapshot.data;
          if (rows == null) return SkeletonList(label: l.checkingConnection);
          return ListView(
            padding: AppSpace.padding,
            children: [
              if (_failed) Text(l.serverUnavailable),
              if (!widget.refunds) ...[
                Text(l.fullDays(fmt.number(rows['days'] as int))),
                Text(l.fullInvites(fmt.number(rows['referrals'] as int))),
                for (final badge in (rows['badges'] as List).cast<String>())
                  ListTile(
                    leading: const Icon(Icons.verified_outlined),
                    title: Text(switch (badge) {
                      'seven_days' => l.fullWeekBadge,
                      'thirty_days' => l.fullMonthBadge,
                      _ => l.fullInviteBadge,
                    }),
                  ),
                AppButton(
                  label: rows['claimed'] == true ? l.fullClaimed : l.fullClaim,
                  onPressed: _busy || rows['claimed'] == true
                      ? null
                      : () => _send('/api/v1/full/rewards/claim'),
                ),
                TextField(
                  controller: _entry,
                  maxLength: 20,
                  decoration: InputDecoration(labelText: l.fullReferrer),
                ),
                AppButton(
                  label: l.profileSave,
                  onPressed: _busy
                      ? null
                      : () => _send('/api/v1/full/rewards/referral', {
                          'nickname': _entry.text.trim().toLowerCase(),
                        }),
                ),
              ] else ...[
                for (final row
                    in ((rows['orders'] ?? rows['items'] ?? []) as List)
                        .cast<Map>()
                        .where(
                          (row) =>
                              row['package_code'].toString().startsWith(
                                'full-',
                              ) &&
                              ['paid', 'refunded'].contains(row['status']),
                        ))
                  ListTile(
                    title: Text(
                      (row['items'] as List).first['name'][fmt
                              .locale
                              .languageCode]
                          as String,
                    ),
                    subtitle: Text(
                      _state(l, row, (rows['refunds'] as List).cast<Map>()),
                    ),
                    trailing: TextButton(
                      onPressed:
                          _busy ||
                              row['status'] != 'paid' ||
                              (rows['refunds'] as List).cast<Map>().any(
                                (request) => request['order_id'] == row['id'],
                              )
                          ? null
                          : () => _refund(row['id'] as String),
                      child: Text(l.fullRefund),
                    ),
                  ),
                if (_page > 1)
                  TextButton(
                    onPressed: () => setState(() {
                      _page--;
                      _data = _read();
                    }),
                    child: Text(l.profilePrevious),
                  ),
                if (rows['has_more'] == true)
                  TextButton(
                    onPressed: () => setState(() {
                      _page++;
                      _data = _read();
                    }),
                    child: Text(l.communityMore),
                  ),
              ],
            ],
          );
        },
      ),
    );
  }

  String _state(AppLocalizations l, Map order, List<Map> refunds) {
    final matches = refunds.where((item) => item['order_id'] == order['id']);
    return switch (matches.firstOrNull?['status']) {
      'refunded' => l.payRefunded,
      'declined' => l.groupsReject,
      'pending' => l.groupsRequested,
      _ => order['status'] == 'refunded' ? l.payRefunded : l.payPaid,
    };
  }
}
