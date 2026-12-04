import 'dart:async';

import 'package:flutter/material.dart';

import '../design/controls.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../library/library_shelf.dart';
import '../shell/shell_state.dart';
import 'account_scaffold.dart';
import 'member_api.dart';

class OtpScreen extends StatefulWidget {
  const OtpScreen({required this.controller, required this.api, super.key});

  final ShellController controller;
  final MemberApi api;

  @override
  State<OtpScreen> createState() => _OtpScreenState();
}

class _OtpScreenState extends State<OtpScreen> {
  final _phone = TextEditingController();
  final _code = TextEditingController();
  OtpChallenge? _challenge;
  Timer? _timer;
  int _remaining = 0;
  bool _busy = false;
  ApiErrorCode? _error;
  late final _offlineMember = widget.api.offlineReaderMember();

  @override
  void dispose() {
    _timer?.cancel();
    _phone.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _run(Future<void> Function() work) async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await work();
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _error = error.code);
    } on Exception {
      if (mounted) setState(() => _error = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _send() => _run(() async {
    final phone = _phone.text.trim();
    if (!RegExp(r'^(?:\+88)?01[3-9][0-9]{8}$').hasMatch(phone)) {
      throw const ApiFailure(ApiErrorCode.validation);
    }
    final result = await widget.api.requestOtp(
      phone,
      widget.controller.locale.languageCode,
    );
    if (!mounted) return;
    _code.clear();
    _timer?.cancel();
    setState(() {
      _challenge = result;
      _remaining = result.resendAfter;
    });
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      setState(() => _remaining--);
      if (_remaining == 0) timer.cancel();
    });
  });

  Future<void> _verify() => _run(() async {
    final code = _code.text.trim();
    if (!RegExp(r'^[0-9]{6}$').hasMatch(code)) {
      throw const ApiFailure(ApiErrorCode.validation);
    }
    final account = await widget.api.verifyOtp(
      _challenge!.id,
      code,
      widget.controller.locale.languageCode,
    );
    if (mounted) widget.controller.updateAccount(account);
  });

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final challenge = _challenge;
    return AccountScaffold(
      controller: widget.controller,
      title: l.shellSignInTitle,
      busy: _busy,
      children: [
        if (widget.controller.connection == ShellConnection.offline ||
            widget.controller.connection == ShellConnection.failed)
          FutureBuilder<int?>(
            future: _offlineMember,
            builder: (context, snapshot) {
              final member = snapshot.data;
              if (member == null) return const SizedBox.shrink();
              return AppButton(
                label: l.libraryOffline,
                action: AppAction.secondary,
                onPressed: () => Navigator.of(context).push<void>(
                  MaterialPageRoute(
                    builder: (_) =>
                        OfflineShelf(api: widget.api.client, member: member),
                  ),
                ),
              );
            },
          ),
        if (_error case final error?)
          Text(
            error.message(l),
            style: TextStyle(color: Theme.of(context).colorScheme.error),
          ),
        if (challenge == null) ...[
          AppTextField(
            label: l.authPhone,
            controller: _phone,
            enabled: !_busy,
            keyboardType: TextInputType.phone,
          ),
          AppButton(label: l.authSend, onPressed: _busy ? null : _send),
        ] else ...[
          Text(_phone.text.trim()),
          AppTextField(
            label: l.authCode,
            controller: _code,
            enabled: !_busy,
            keyboardType: TextInputType.number,
          ),
          AppButton(label: l.authVerify, onPressed: _busy ? null : _verify),
          AppButton(
            action: AppAction.secondary,
            label: _remaining == 0
                ? l.authResend
                : '${l.authResend} ($_remaining)',
            onPressed: _busy || _remaining > 0 ? null : _send,
          ),
          AppButton(
            action: AppAction.secondary,
            label: l.authOtherPhone,
            onPressed: _busy
                ? null
                : () {
                    _timer?.cancel();
                    setState(() {
                      _challenge = null;
                      _error = null;
                    });
                  },
          ),
          if (widget.api.localOtp)
            AppButton(
              action: AppAction.secondary,
              label: l.authLocalCode,
              onPressed: _busy
                  ? null
                  : () => _run(() async {
                      final code = await widget.api.readLocalOtp(challenge.id);
                      if (mounted) _code.text = code;
                    }),
            ),
        ],
      ],
    );
  }
}
