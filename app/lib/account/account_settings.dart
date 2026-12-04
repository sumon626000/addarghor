import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:go_router/go_router.dart';

import '../design/controls.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../shell/shell_state.dart';
import '../membership/payment_history.dart';
import 'account_scaffold.dart';
import 'member_api.dart';
import 'member_profile_settings.dart';
import '../full/avatar_editor.dart';
import '../full/email_otp_screen.dart';

class AccountSettings extends StatefulWidget {
  const AccountSettings({
    required this.controller,
    required this.api,
    super.key,
  });

  final ShellController controller;
  final MemberApi api;

  @override
  State<AccountSettings> createState() => _AccountSettingsState();
}

class _AccountSettingsState extends State<AccountSettings> {
  bool _busy = false;
  ApiErrorCode? _error;
  List<Map>? _devices;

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

  Future<void> _delete() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => const _DeleteAccountDialog(),
    );
    if (confirmed != true || !mounted) return;
    await _run(() async {
      await widget.api.delete();
      if (mounted) widget.controller.updateAccount(null);
    });
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final account = widget.controller.account;
    final status = account?.status;
    final restricted = status != null && status != 'active';
    final title = switch (status) {
      'banned' => l.authBanned,
      'suspended' => l.authSuspended,
      'under_age' => l.authUnderAge,
      _ => l.authAccount,
    };
    return AccountScaffold(
      controller: widget.controller,
      title: title,
      busy: _busy,
      children: [
        if (_error case final error?)
          Text(
            error.message(l),
            style: TextStyle(color: Theme.of(context).colorScheme.error),
          ),
        if (account != null && account.name.isNotEmpty) Text(account.name),
        if (restricted) ...[
          if (account?.reason case final reason?) Text(reason),
          AppButton(
            label: l.authRefresh,
            onPressed: _busy
                ? null
                : () => _run(widget.controller.refreshAccount),
          ),
          AppButton(
            label: l.authSupport,
            action: AppAction.secondary,
            onPressed: _busy
                ? null
                : () => _run(() async {
                    final config = await widget.api.client.get(
                      '/api/v1/config',
                    );
                    final company = config['company'];
                    final contact = company is Map
                        ? [company['email'], company['phone']]
                              .whereType<String>()
                              .where((value) => value.isNotEmpty)
                              .join('\n')
                        : '';
                    if (contact.isEmpty) {
                      throw const ApiFailure(ApiErrorCode.unavailable);
                    }
                    if (!context.mounted) return;
                    await showDialog<void>(
                      context: context,
                      builder: (dialog) => AlertDialog(
                        title: Text(l.authSupport),
                        content: SelectableText(contact),
                        actions: [
                          TextButton(
                            onPressed: () => Navigator.pop(dialog),
                            child: Text(l.authCancel),
                          ),
                        ],
                      ),
                    );
                  }),
          ),
        ] else
          AppButton(
            label: l.tabHome,
            action: AppAction.secondary,
            onPressed: _busy ? null : () => context.go('/home'),
          ),
        AppButton(
          label: l.authExport,
          action: AppAction.secondary,
          onPressed: _busy
              ? null
              : () => _run(() async {
                  final export = await widget.api.export();
                  await Clipboard.setData(
                    ClipboardData(
                      text: const JsonEncoder.withIndent('  ').convert(export),
                    ),
                  );
                  if (context.mounted) {
                    ScaffoldMessenger.of(
                      context,
                    ).showSnackBar(SnackBar(content: Text(l.authCopied)));
                  }
                }),
        ),
        if (!restricted && account?.complete == true)
          AppButton(
            label: l.packagesTitle,
            action: AppAction.secondary,
            onPressed: _busy ? null : () => context.go('/membership'),
          ),
        if (account?.complete == true) ...[
          if (!restricted) ...[
            if (widget.controller.fullFlag('gamification'))
              AppButton(
                label: l.fullRewards,
                action: AppAction.secondary,
                onPressed: () => context.push('/full-rewards'),
              ),
            if (widget.controller.fullFlag('shop_emoji') ||
                widget.controller.fullFlag('paid_books_store'))
              AppButton(
                label: l.fullRefund,
                action: AppAction.secondary,
                onPressed: () => context.push('/full-refunds'),
              ),
            if (widget.controller.emailOtp)
              AppButton(
                label: l.fullLinkEmail,
                action: AppAction.secondary,
                onPressed: () => Navigator.of(context).push<void>(
                  MaterialPageRoute(
                    builder: (_) => EmailOtpScreen(
                      controller: widget.controller,
                      api: widget.api,
                      link: true,
                    ),
                  ),
                ),
              ),
            if (widget.controller.fullFlag('avatar_upload'))
              AppButton(
                label: l.fullAvatar,
                action: AppAction.secondary,
                onPressed: () => Navigator.of(context).push<void>(
                  MaterialPageRoute(
                    builder: (_) => AvatarEditor(api: widget.api.client),
                  ),
                ),
              ),
            AppButton(
              label: l.profileEdit,
              action: AppAction.secondary,
              onPressed: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => MemberProfileSettings(
                    api: widget.api.client,
                    controller: widget.controller,
                  ),
                ),
              ),
            ),
            AppButton(
              label: l.communityMyBookings,
              action: AppAction.secondary,
              onPressed: () => context.push('/addas?mine=1'),
            ),
            AppButton(
              label: l.helpTickets,
              action: AppAction.secondary,
              onPressed: () => context.push('/support'),
            ),
            AppButton(
              label: l.profileHelp,
              action: AppAction.secondary,
              onPressed: () => Navigator.of(context).push<void>(
                MaterialPageRoute(
                  builder: (_) => MemberHelp(api: widget.api.client),
                ),
              ),
            ),
          ],
          AppButton(
            label: l.payMembership,
            action: AppAction.secondary,
            onPressed: () {
              Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => MembershipCardPage(
                    controller: widget.controller,
                    api: widget.api.client,
                  ),
                ),
              );
            },
          ),
          AppButton(
            label: l.payHistory,
            action: AppAction.secondary,
            onPressed: () {
              Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => PaymentHistory(
                    controller: widget.controller,
                    api: widget.api.client,
                  ),
                ),
              );
            },
          ),
        ],
        if (account?.singleDevice == false) ...[
          AppButton(
            label: l.authDevices,
            action: AppAction.secondary,
            onPressed: _busy
                ? null
                : () => _run(() async {
                    final devices = await widget.api.devices();
                    if (mounted) setState(() => _devices = devices);
                  }),
          ),
          for (final device in _devices ?? const <Map>[])
            ListTile(
              title: Text(
                device['current'] == true
                    ? l.authCurrentDevice
                    : device['last_active_at']?.toString() ?? '',
              ),
              trailing: device['current'] == true
                  ? null
                  : TextButton(
                      onPressed: _busy
                          ? null
                          : () => _run(() async {
                              await widget.api.revoke(device['id'] as String);
                              final devices = await widget.api.devices();
                              if (mounted) setState(() => _devices = devices);
                            }),
                      child: Text(l.authRevoke),
                    ),
            ),
        ],
        AppButton(
          label: l.authLogout,
          onPressed: _busy
              ? null
              : () => _run(() async {
                  await widget.api.logout();
                  if (mounted) widget.controller.updateAccount(null);
                }),
        ),
        AppButton(
          label: l.authDelete,
          action: AppAction.destructive,
          onPressed: _busy ? null : _delete,
        ),
      ],
    );
  }
}

class _DeleteAccountDialog extends StatefulWidget {
  const _DeleteAccountDialog();

  @override
  State<_DeleteAccountDialog> createState() => _DeleteAccountDialogState();
}

class _DeleteAccountDialogState extends State<_DeleteAccountDialog> {
  bool _ready = false;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return AlertDialog(
      title: Text(l.authDelete),
      content: AppTextField(
        label: l.authConfirm,
        onChanged: (text) => setState(() => _ready = text == 'DELETE'),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context, false),
          child: Text(l.authCancel),
        ),
        AppButton(
          label: l.authDelete,
          action: AppAction.destructive,
          onPressed: _ready ? () => Navigator.pop(context, true) : null,
        ),
      ],
    );
  }
}
