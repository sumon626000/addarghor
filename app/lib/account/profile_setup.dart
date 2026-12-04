import 'dart:async';

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../design/controls.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../shell/shell_state.dart';
import '../support/help_documents.dart';
import 'account_scaffold.dart';
import 'member_api.dart';

class ProfileSetup extends StatefulWidget {
  const ProfileSetup({required this.controller, required this.api, super.key});

  final ShellController controller;
  final MemberApi api;

  @override
  State<ProfileSetup> createState() => _ProfileSetupState();
}

class _ProfileSetupState extends State<ProfileSetup> {
  final _nickname = TextEditingController();
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _validNickname = RegExp(r'^[a-z0-9_]{3,20}$');
  Timer? _lookup;
  DateTime? _dob;
  bool? _available;
  bool _consent = false;
  bool _busy = false;
  ApiErrorCode? _error;

  @override
  void dispose() {
    _lookup?.cancel();
    _nickname.dispose();
    _name.dispose();
    _email.dispose();
    super.dispose();
  }

  void _checkNickname(String input) {
    _lookup?.cancel();
    setState(() => _available = null);
    if (!_validNickname.hasMatch(input)) return;
    _lookup = Timer(const Duration(milliseconds: 380), () async {
      try {
        final available = await widget.api.nicknameAvailable(input);
        if (mounted && _nickname.text == input) {
          setState(() => _available = available);
        }
      } on Exception {
        // Submission still validates the nickname on the server.
      }
    });
  }

  Future<void> _save() async {
    final dob = _dob;
    if (!_validNickname.hasMatch(_nickname.text) ||
        _name.text.trim().isEmpty ||
        dob == null ||
        !_consent) {
      setState(() => _error = ApiErrorCode.validation);
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final result = await widget.api.createProfile({
        'nickname': _nickname.text,
        'name': _name.text.trim(),
        'email': _email.text.trim().isEmpty ? null : _email.text.trim(),
        'dob': dob.toIso8601String().split('T').first,
        'locale': widget.controller.locale.languageCode,
        'consent': _consent,
      });
      if (mounted) widget.controller.updateAccount(result);
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _error = error.code);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final dob = _dob;
    return AccountScaffold(
      controller: widget.controller,
      title: l.authProfile,
      busy: _busy,
      children: [
        if (_error case final error?)
          Text(
            error.message(l),
            style: TextStyle(color: Theme.of(context).colorScheme.error),
          ),
        AppTextField(
          label: l.authNickname,
          controller: _nickname,
          enabled: !_busy,
          onChanged: _checkNickname,
        ),
        Text(switch (_available) {
          true => l.authNicknameFree,
          false => l.authNicknameTaken,
          null => l.authNicknameHint,
        }),
        AppTextField(label: l.authName, controller: _name, enabled: !_busy),
        AppButton(
          action: AppAction.secondary,
          label: dob == null
              ? l.authDob
              : MaterialLocalizations.of(context).formatMediumDate(dob),
          onPressed: _busy
              ? null
              : () async {
                  final now = DateTime.now();
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: dob ?? DateTime(now.year - 20),
                    firstDate: DateTime(1901),
                    lastDate: now,
                  );
                  if (mounted && picked != null) setState(() => _dob = picked);
                },
        ),
        if (!widget.controller.emailOtp)
          AppTextField(
            label: l.authEmail,
            controller: _email,
            enabled: !_busy,
            keyboardType: TextInputType.emailAddress,
          ),
        TextButton(
          onPressed: () => Navigator.of(context).push<void>(
            MaterialPageRoute(
              builder: (_) => HelpDocuments(api: widget.api.client),
            ),
          ),
          child: Text(l.helpPolicies),
        ),
        CheckboxListTile(
          value: _consent,
          title: Text(l.authConsent),
          onChanged: _busy
              ? null
              : (value) => setState(() => _consent = value ?? false),
        ),
        AppButton(
          label: l.authSaveProfile,
          onPressed: _busy || !_consent || _available == false ? null : _save,
        ),
        AppButton(
          action: AppAction.secondary,
          label: l.authAccount,
          onPressed: _busy ? null : () => context.go('/account'),
        ),
      ],
    );
  }
}
