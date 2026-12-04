import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../account/account_scaffold.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../gate/member_qr.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import '../shell/shell_state.dart';
import 'checkout.dart';

class PaymentHistory extends StatefulWidget {
  const PaymentHistory({
    required this.controller,
    required this.api,
    super.key,
  });
  final ShellController controller;
  final ApiClient api;

  @override
  State<PaymentHistory> createState() => _PaymentHistoryState();
}

class _PaymentHistoryState extends State<PaymentHistory> {
  int _page = 1;
  late Future<Map<String, dynamic>> _data = _load();
  Future<Map<String, dynamic>> _load() =>
      widget.api.get('/api/v1/orders?page=$_page', authenticated: true);

  void _changePage(int page) => setState(() {
    _page = page;
    _data = _load();
  });

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final locale = Localizations.localeOf(context);
    final format = AppFormats(locale);
    return FutureBuilder<Map<String, dynamic>>(
      future: _data,
      builder: (context, state) {
        final orders = state.data?['orders'];
        return AccountScaffold(
          controller: widget.controller,
          title: l.payHistory,
          children: [
            if (state.connectionState != ConnectionState.done)
              SkeletonList(label: l.checkingConnection)
            else if (state.hasError)
              ErrorRetry(
                message: l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: () => _changePage(_page),
              )
            else if (orders is List) ...[
              if (orders.isEmpty)
                EmptyState(title: l.payHistory, message: l.payEmpty),
              for (final raw in orders.whereType<Map<String, dynamic>>())
                AppCard(
                  onTap: () async {
                    await Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => CheckoutPage(
                          api: widget.api,
                          controller: widget.controller,
                          initialOrder: raw,
                        ),
                      ),
                    );
                    if (mounted) _changePage(_page);
                  },
                  child: ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(
                      (raw['items'] as List).first['name'][locale.languageCode]
                          as String,
                    ),
                    subtitle: Text(orderStatus(l, raw['status'])),
                    trailing: Text(format.bdt(raw['amount_minor'] as int)),
                  ),
                ),
              if (_page > 1)
                AppButton(
                  label: l.galleryPrevious,
                  action: AppAction.secondary,
                  onPressed: () => _changePage(_page - 1),
                ),
              if (state.data?['has_more'] == true)
                AppButton(
                  label: l.galleryNext,
                  action: AppAction.secondary,
                  onPressed: () => _changePage(_page + 1),
                ),
            ],
          ],
        );
      },
    );
  }
}

class MembershipCardPage extends StatefulWidget {
  const MembershipCardPage({
    required this.controller,
    required this.api,
    super.key,
  });
  final ShellController controller;
  final ApiClient api;

  @override
  State<MembershipCardPage> createState() => _MembershipCardPageState();
}

class _MembershipCardPageState extends State<MembershipCardPage> {
  Future<Map<String, dynamic>> _load() =>
      widget.api.get('/api/v1/me/membership', authenticated: true);
  late Future<Map<String, dynamic>> _data = _load();

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    return FutureBuilder<Map<String, dynamic>>(
      future: _data,
      builder: (context, state) {
        final data = state.data;
        final expiry = DateTime.tryParse(
          data?['ends_at']?.toString() ?? '',
        )?.toLocal();
        return AccountScaffold(
          controller: widget.controller,
          title: l.payMembership,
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
              if (widget.controller.account?.status == 'active')
                AppButton(
                  label: l.gateQr,
                  onPressed: () => Navigator.of(context).push<void>(
                    MaterialPageRoute(
                      builder: (_) => MemberQr(api: widget.api),
                    ),
                  ),
                ),
              Text(data['name'] as String),
              if (data['nickname'] case final String nickname)
                Text('@$nickname'),
              Text('#${fmt.number(data['member_id'] as int)}'),
              Text(
                data['active'] == true
                    ? l.galleryMembershipDetail
                    : l.shellMembershipTitle,
              ),
              if (data['package_name'] case final Map names)
                Text(names[fmt.locale.languageCode] as String),
              if (expiry != null) Text(l.payExpiry(fmt.date(expiry))),
              if (data['days_remaining'] case final int days)
                Text(l.payRemaining(fmt.number(days))),
              if (widget.controller.account?.status == 'active')
                AppButton(
                  label: l.payRenew,
                  onPressed: () => context.go('/membership'),
                ),
              if (data['booking_total'] case final int value)
                Text(l.packageTotal(fmt.number(value))),
              if (data['booking_per_month'] case final int value)
                Text(l.packageMonthly(fmt.number(value))),
              if (data['single_adda_passes'] case final int value
                  when value > 0)
                Text(l.payPasses(fmt.number(value))),
            ],
          ],
        );
      },
    );
  }
}
