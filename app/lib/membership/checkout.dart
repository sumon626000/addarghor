import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../account/account_scaffold.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/api_error_text.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import '../shell/shell_state.dart';
import 'receipt_page.dart';

class CheckoutPage extends StatefulWidget {
  const CheckoutPage({
    required this.controller,
    required this.api,
    this.packageCode,
    this.packageName,
    this.initialOrder,
    this.shop = false,
    super.key,
  });
  final ShellController controller;
  final ApiClient api;
  final String? packageCode;
  final String? packageName;
  final Map<String, dynamic>? initialOrder;
  final bool shop;

  @override
  State<CheckoutPage> createState() => _CheckoutPageState();
}

class _CheckoutPageState extends State<CheckoutPage> {
  final _email = TextEditingController();
  final _gift = TextEditingController();
  final _coupon = TextEditingController();
  late final String _key = _uuid();
  late Map<String, dynamic>? _order = widget.initialOrder;
  bool _busy = false;
  ApiErrorCode? _error;

  static String _uuid() {
    final random = Random.secure();
    String hex(int count) => List.generate(
      count,
      (_) => random.nextInt(16).toRadixString(16),
    ).join();
    return '${hex(8)}-${hex(4)}-4${hex(3)}-${'89ab'[random.nextInt(4)]}${hex(3)}-${hex(12)}';
  }

  @override
  void dispose() {
    _email.dispose();
    _gift.dispose();
    _coupon.dispose();
    super.dispose();
  }

  Future<void> _run(Future<void> Function() action) async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await action();
    } on ApiFailure catch (e) {
      if (mounted) setState(() => _error = e.code);
    } on Exception {
      if (mounted) setState(() => _error = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _create() => _run(() async {
    await widget.api.get('/api/v1/me', authenticated: true);
    final email = _email.text.trim();
    final order = await widget.api.send(
      'POST',
      '/api/v1/orders',
      authenticated: true,
      body: {
        'package_code': widget.packageCode,
        'idempotency_key': _key,
        if (email.isNotEmpty) 'receipt_email': email,
        if (widget.shop && _gift.text.trim().isNotEmpty)
          'gift_to': _gift.text.trim().toLowerCase().replaceFirst(
            RegExp(r'^@'),
            '',
          ),
        if (widget.shop && _coupon.text.trim().isNotEmpty)
          'coupon': _coupon.text.trim().toUpperCase(),
      },
    );
    if (mounted) setState(() => _order = order);
  });

  Future<void> _verify({String? invoice}) async {
    final id = _order!['id'] as String;
    final current = await widget.api.get(
      '/api/v1/orders/$id',
      authenticated: true,
    );
    if (mounted) setState(() => _order = current);
    if (current['status'] == 'paid') {
      await widget.controller.refreshAccount();
      return;
    }
    final result = await widget.api.send(
      'POST',
      '/api/v1/orders/$id/recheck',
      authenticated: true,
      body: {'invoice_id': ?invoice},
    );
    if (mounted) setState(() => _order = result);
    if (result['status'] == 'paid') await widget.controller.refreshAccount();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    final order = _order;
    final status = order?['status'];
    final digitalOrder =
        widget.shop ||
        (order?['package_code'] as String?)?.startsWith('full-') == true;
    final canBuy = appFlavor != 'play' || !digitalOrder;
    final checkout = Uri.tryParse(order?['checkout_url'] as String? ?? '');
    final returnUrl = Uri.tryParse(order?['return_url'] as String? ?? '');
    return AccountScaffold(
      controller: widget.controller,
      title: l.payCheckout,
      busy: _busy,
      children: [
        if (widget.packageName case final name?) Text(name),
        if (_error case final error?) Text(error.message(l)),
        if (!canBuy &&
            (order == null || status == 'pending' || status == 'creating'))
          Text(l.fullPlayPurchaseUnavailable),
        if (order == null && canBuy) ...[
          AppTextField(
            label: l.authEmail,
            controller: _email,
            enabled: !_busy,
            keyboardType: TextInputType.emailAddress,
          ),
          if (widget.shop) ...[
            AppTextField(
              label: l.fullCoupon,
              controller: _coupon,
              enabled: !_busy,
            ),
            AppTextField(label: l.fullGift, controller: _gift, enabled: !_busy),
          ],
          AppButton(label: l.payPrepare, onPressed: _busy ? null : _create),
        ] else if (order != null) ...[
          Semantics(liveRegion: true, child: Text(orderStatus(l, status))),
          Text(fmt.bdt(order['amount_minor'] as int)),
          if (canBuy &&
              status == 'pending' &&
              checkout?.scheme == 'https' &&
              returnUrl?.scheme == 'https')
            AppButton(
              label: l.payOpen,
              onPressed: _busy
                  ? null
                  : () async {
                      final invoice = await Navigator.of(context).push<String>(
                        MaterialPageRoute(
                          builder: (_) => _HostedPayment(
                            checkout: checkout!,
                            resultUrl: returnUrl!,
                          ),
                        ),
                      );
                      if (mounted) await _run(() => _verify(invoice: invoice));
                    },
            ),
          if (status == 'creating' || status == 'pending')
            AppButton(
              label: l.payVerify,
              onPressed: _busy ? null : () => _run(_verify),
            ),
          if (status == 'paid' || status == 'refunded')
            AppButton(
              label: l.payReceipt,
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => ReceiptPage(
                    controller: widget.controller,
                    api: widget.api,
                    id: order['id'] as String,
                  ),
                ),
              ),
            ),
        ],
      ],
    );
  }
}

String orderStatus(AppLocalizations l, Object? status) => switch (status) {
  'paid' => l.payPaid,
  'failed' => l.payFailed,
  'refunded' => l.payRefunded,
  _ => l.payPending,
};

class _HostedPayment extends StatefulWidget {
  const _HostedPayment({required this.checkout, required this.resultUrl});
  final Uri checkout;
  final Uri resultUrl;

  @override
  State<_HostedPayment> createState() => _HostedPaymentState();
}

class _HostedPaymentState extends State<_HostedPayment> {
  bool _error = false;
  late final WebViewController _web = WebViewController();

  @override
  void initState() {
    super.initState();
    _start();
  }

  Future<void> _start() async {
    await _web.setJavaScriptMode(JavaScriptMode.unrestricted);
    await _web.setNavigationDelegate(
      NavigationDelegate(
        onWebResourceError: (error) {
          if (mounted && error.isForMainFrame == true) {
            setState(() => _error = true);
          }
        },
        onNavigationRequest: (request) {
          final target = Uri.tryParse(request.url);
          if (target == null ||
              target.scheme != 'https' ||
              target.userInfo.isNotEmpty) {
            return NavigationDecision.prevent;
          }
          if (request.isMainFrame &&
              target.origin == widget.resultUrl.origin &&
              target.path == widget.resultUrl.path) {
            if (mounted) {
              Navigator.pop(context, target.queryParameters['invoice_id']);
            }
            return NavigationDecision.prevent;
          }
          return NavigationDecision.navigate;
        },
      ),
    );
    await _web.loadRequest(widget.checkout);
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.payCheckout)),
      body: SafeArea(
        child: _error
            ? ErrorRetry(
                message: l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: () {
                  setState(() => _error = false);
                  _web.reload();
                },
              )
            : WebViewWidget(controller: _web),
      ),
    );
  }
}
