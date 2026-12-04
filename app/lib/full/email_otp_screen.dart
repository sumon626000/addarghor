import 'package:flutter/material.dart';

import '../account/account_scaffold.dart';
import '../account/member_api.dart';
import '../design/controls.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../shell/shell_state.dart';

class EmailOtpScreen extends StatefulWidget {
  const EmailOtpScreen({
    required this.controller,
    required this.api,
    this.link = false,
    super.key,
  });

  final ShellController controller;
  final MemberApi api;
  final bool link;

  @override
  State<EmailOtpScreen> createState() => _EmailOtpScreenState();
}

class _EmailOtpScreenState extends State<EmailOtpScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();
  String _intent = 'login';
  String? _challenge;
  bool _busy = false;
  ApiErrorCode? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy || !_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final link = widget.link;
      if (_challenge == null) {
        final data = await widget.api.startEmail(
          link ? 'link/request' : _intent,
          _email.text.trim().toLowerCase(),
          widget.controller.locale.languageCode,
          password: link || _intent == 'forgot' ? null : _password.text,
          authenticated: link,
        );
        if (mounted) {
          setState(() {
            _challenge = data['challenge_id'] as String;
            _password.clear();
          });
        }
      } else {
        final account = await widget.api.finishEmail(
          link
              ? 'link/verify'
              : _intent == 'forgot'
              ? 'reset'
              : 'verify',
          _challenge!,
          _code.text.trim(),
          authenticated: link,
          password: link || _intent == 'forgot' ? _password.text : null,
        );
        if (!mounted) return;
        if (account != null) {
          widget.controller.updateAccount(account);
        } else if (link) {
          await widget.controller.refreshAccount();
          if (mounted) Navigator.of(context).pop();
        } else {
          setState(() {
            _intent = 'login';
            _challenge = null;
            _code.clear();
            _password.clear();
          });
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(AppLocalizations.of(context)!.fullPasswordSaved),
            ),
          );
        }
      }
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _error = error.code);
    } on Exception {
      if (mounted) setState(() => _error = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final verify = _challenge != null;
    final passwordRequired = verify
        ? (widget.link || _intent == 'forgot')
        : (!widget.link && _intent != 'forgot');
    return AccountScaffold(
      controller: widget.controller,
      busy: _busy,
      title: widget.link ? l.fullLinkEmail : l.shellSignInTitle,
      children: [
        Form(
          key: _form,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (!verify && !widget.link)
                DropdownButtonFormField<String>(
                  initialValue: _intent,
                  decoration: InputDecoration(labelText: l.helpType),
                  items: [
                    DropdownMenuItem(
                      value: 'login',
                      child: Text(l.shellSignInTitle),
                    ),
                    DropdownMenuItem(
                      value: 'register',
                      child: Text(l.fullRegister),
                    ),
                    DropdownMenuItem(
                      value: 'forgot',
                      child: Text(l.fullForgot),
                    ),
                  ],
                  onChanged: _busy
                      ? null
                      : (value) => setState(() => _intent = value ?? 'login'),
                ),
              if (!verify)
                TextFormField(
                  controller: _email,
                  maxLength: 254,
                  keyboardType: TextInputType.emailAddress,
                  decoration: InputDecoration(labelText: l.authEmail),
                  validator: (value) => value == null || !value.contains('@')
                      ? l.apiValidation
                      : null,
                ),
              if (verify) ...[
                Text(l.fullCheckEmail),
                TextFormField(
                  controller: _code,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  decoration: InputDecoration(labelText: l.fullCode),
                  validator: (value) =>
                      RegExp(r'^[0-9]{6}$').hasMatch(value?.trim() ?? '')
                      ? null
                      : l.apiValidation,
                ),
              ],
              if (passwordRequired)
                TextFormField(
                  controller: _password,
                  obscureText: true,
                  maxLength: 64,
                  decoration: InputDecoration(labelText: l.fullPassword),
                  validator: (value) =>
                      (value?.length ?? 0) >= 10 ? null : l.fullPasswordHint,
                ),
              if (_error case final error?) Text(error.message(l)),
              AppButton(
                label: verify ? l.authVerify : l.authSend,
                onPressed: _busy ? null : _submit,
              ),
              if (verify)
                TextButton(
                  onPressed: _busy
                      ? null
                      : () => setState(() {
                          _challenge = null;
                          _code.clear();
                          _password.clear();
                        }),
                  child: Text(l.retry),
                ),
            ],
          ),
        ),
      ],
    );
  }
}
