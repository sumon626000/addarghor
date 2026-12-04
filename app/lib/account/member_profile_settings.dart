import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../community/notice_inbox.dart';
import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/api_error_text.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';
import '../shell/shell_state.dart';

class MemberProfileSettings extends StatefulWidget {
  const MemberProfileSettings({
    required this.api,
    required this.controller,
    super.key,
  });

  final ApiClient api;
  final ShellController controller;

  @override
  State<MemberProfileSettings> createState() => _MemberProfileSettingsState();
}

class _MemberProfileSettingsState extends State<MemberProfileSettings> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _nickname = TextEditingController();
  final _bio = TextEditingController();
  bool _loading = true;
  bool _saving = false;
  bool _ready = false;
  bool _online = true;
  bool _typing = true;
  bool _receipts = true;
  String _requests = 'members';
  String _language = 'bn';
  int _text = 100;
  ApiErrorCode? _failure;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _failure = null;
    });
    try {
      final profile = await widget.api.get(
        '/api/v1/me/profile',
        authenticated: true,
      );
      if (!mounted) return;
      setState(() {
        _name.text = profile['name'] as String? ?? '';
        _nickname.text = profile['nickname'] as String? ?? '';
        _bio.text = profile['bio'] as String? ?? '';
        _text = profile['text_size'] as int? ?? 100;
        _requests = profile['chat_request_policy'] as String? ?? 'members';
        _online = profile['show_online_status'] == true;
        _typing = profile['share_typing'] == true;
        _receipts = profile['share_receipts'] == true;
        _language = widget.controller.locale.languageCode;
        _ready = true;
      });
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _failure = error.code);
    } on Exception {
      if (mounted) setState(() => _failure = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _failure = null;
    });
    try {
      await widget.api.send(
        'PATCH',
        '/api/v1/me/profile',
        authenticated: true,
        body: {
          'name': _name.text.trim(),
          'nickname': _nickname.text.trim(),
          'bio': _bio.text.trim(),
          'show_online_status': _online,
          'share_typing': _typing,
          'share_receipts': _receipts,
          'chat_request_policy': _requests,
          'text_size': _text,
          'language': _language,
        },
      );
      if (!mounted) return;
      widget.controller.setLanguage(Locale(_language));
      await widget.controller.refreshAccount();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context)!.profileSaved)),
        );
      }
    } on ApiFailure catch (error) {
      if (mounted) setState(() => _failure = error.code);
    } on Exception {
      if (mounted) setState(() => _failure = ApiErrorCode.unavailable);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  void dispose() {
    _name.dispose();
    _nickname.dispose();
    _bio.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.profileEdit)),
      body: SafeArea(
        child: Form(
          key: _form,
          child: ListView(
            padding: AppSpace.padding,
            children: [
              if (_loading) SkeletonList(label: l.checkingConnection),
              if (_failure case final error?)
                ErrorRetry(
                  message: error.message(l),
                  retryLabel: l.retry,
                  onRetry: _ready ? _save : _load,
                ),
              if (_ready) ...[
                TextFormField(
                  controller: _name,
                  maxLength: 80,
                  decoration: InputDecoration(labelText: l.profileName),
                  validator: (value) => value == null || value.trim().isEmpty
                      ? l.apiValidation
                      : null,
                ),
                TextFormField(
                  controller: _nickname,
                  maxLength: 20,
                  decoration: InputDecoration(labelText: l.profileNickname),
                  validator: (value) =>
                      !RegExp(
                        r'^[a-z0-9_]{3,20}$',
                      ).hasMatch(value?.trim() ?? '')
                      ? l.profileNicknameRule
                      : null,
                ),
                TextFormField(
                  controller: _bio,
                  maxLength: 280,
                  maxLines: 3,
                  decoration: InputDecoration(labelText: l.profileBio),
                ),
                DropdownButtonFormField<int>(
                  initialValue: _text,
                  decoration: InputDecoration(labelText: l.profileTextSize),
                  items: [
                    DropdownMenuItem(
                      value: 100,
                      child: Text(l.profileTextNormal),
                    ),
                    DropdownMenuItem(
                      value: 115,
                      child: Text(l.profileTextLarge),
                    ),
                    DropdownMenuItem(
                      value: 130,
                      child: Text(l.profileTextLargest),
                    ),
                  ],
                  onChanged: _saving
                      ? null
                      : (value) => setState(() => _text = value ?? 100),
                ),
                DropdownButtonFormField<String>(
                  initialValue: _language,
                  decoration: InputDecoration(labelText: l.profileLanguage),
                  items: [
                    DropdownMenuItem(value: 'bn', child: Text(l.profileBangla)),
                    DropdownMenuItem(
                      value: 'en',
                      child: Text(l.profileEnglish),
                    ),
                  ],
                  onChanged: _saving
                      ? null
                      : (value) => setState(() => _language = value ?? 'bn'),
                ),
                DropdownButtonFormField<String>(
                  initialValue: _requests,
                  decoration: InputDecoration(
                    labelText: l.profileWhoCanRequest,
                  ),
                  items: [
                    DropdownMenuItem(
                      value: 'members',
                      child: Text(l.profileAllMembers),
                    ),
                    DropdownMenuItem(
                      value: 'friends',
                      child: Text(l.profileFriends),
                    ),
                    DropdownMenuItem(
                      value: 'nobody',
                      child: Text(l.profileNobody),
                    ),
                  ],
                  onChanged: _saving
                      ? null
                      : (value) =>
                            setState(() => _requests = value ?? 'members'),
                ),
                SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: Text(l.profileShowOnline),
                  value: _online,
                  onChanged: _saving
                      ? null
                      : (value) => setState(() => _online = value),
                ),
                SwitchListTile(
                  title: Text(l.dmShareTyping),
                  value: _typing,
                  onChanged: _saving
                      ? null
                      : (value) => setState(() => _typing = value),
                ),
                SwitchListTile(
                  title: Text(l.dmShareReceipts),
                  value: _receipts,
                  onChanged: _saving
                      ? null
                      : (value) => setState(() => _receipts = value),
                ),
                AppButton(
                  label: l.profileSave,
                  onPressed: _saving ? null : _save,
                ),
                ListTile(
                  title: Text(l.profileBlocked),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute(
                      builder: (_) => _BlockedMembers(api: widget.api),
                    ),
                  ),
                ),
                ListTile(
                  title: Text(l.noticeSettings),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute(
                      builder: (_) => NoticeSettings(api: widget.api),
                    ),
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _BlockedMembers extends StatefulWidget {
  const _BlockedMembers({required this.api});
  final ApiClient api;

  @override
  State<_BlockedMembers> createState() => _BlockedMembersState();
}

class _BlockedMembersState extends State<_BlockedMembers> {
  late Future<Map<String, dynamic>> _data = _read();
  int _page = 1;
  bool _saving = false;
  bool _error = false;

  Future<Map<String, dynamic>> _read() => widget.api.get(
    '/api/v1/me/blocked-members?page=$_page',
    authenticated: true,
  );

  Future<void> _unblock(int id) async {
    setState(() {
      _saving = true;
      _error = false;
    });
    try {
      await widget.api.send(
        'DELETE',
        '/api/v1/me/blocked-members/$id',
        authenticated: true,
      );
      if (mounted) {
        setState(() {
          _page = 1;
          _data = _read();
        });
      }
    } on Exception {
      if (mounted) setState(() => _error = true);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.profileBlocked)),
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
          final data = snapshot.data;
          if (data == null) return SkeletonList(label: l.checkingConnection);
          final rows = (data['items'] as List).cast<Map>();
          return ListView(
            padding: AppSpace.padding,
            children: [
              if (_error) Text(l.serverUnavailable),
              if (rows.isEmpty)
                EmptyState(title: l.profileBlocked, message: l.communityEmpty),
              for (final user in rows)
                ListTile(
                  title: Text('@${user['nickname']}'),
                  trailing: TextButton(
                    onPressed: _saving
                        ? null
                        : () => _unblock(user['id'] as int),
                    child: Text(l.profileUnblock),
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
      ),
    );
  }
}

class MemberHelp extends StatefulWidget {
  const MemberHelp({required this.api, super.key});
  final ApiClient api;

  @override
  State<MemberHelp> createState() => _MemberHelpState();
}

class _MemberHelpState extends State<MemberHelp> {
  late Future<Map<String, dynamic>> _data = widget.api.get('/api/v1/config');

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.profileHelp)),
      body: FutureBuilder(
        future: _data,
        builder: (context, snapshot) {
          if (snapshot.hasError) {
            return ErrorRetry(
              message: l.serverUnavailable,
              retryLabel: l.retry,
              onRetry: () =>
                  setState(() => _data = widget.api.get('/api/v1/config')),
            );
          }
          final data = snapshot.data;
          if (data == null) return SkeletonList(label: l.checkingConnection);
          final company = (data['company'] as Map?) ?? {};
          String value(String key) => (company[key] as String? ?? '').trim();
          return ListView(
            padding: AppSpace.padding,
            children: [
              Text(
                value('name').isEmpty ? l.appTitle : value('name'),
                style: AppType.title,
              ),
              if (value('address').isNotEmpty) SelectableText(value('address')),
              if (value('email').isNotEmpty)
                ListTile(
                  title: Text(value('email')),
                  leading: const Icon(Icons.email_outlined),
                  onTap: () =>
                      _contact(Uri(scheme: 'mailto', path: value('email'))),
                ),
              if (value('phone').isNotEmpty)
                ListTile(
                  title: Text(value('phone')),
                  leading: const Icon(Icons.call_outlined),
                  onTap: () =>
                      _contact(Uri(scheme: 'tel', path: value('phone'))),
                ),
              if (value('email').isEmpty && value('phone').isEmpty)
                Text(l.profileNoContact),
            ],
          );
        },
      ),
    );
  }

  Future<void> _contact(Uri uri) async {
    try {
      if (await launchUrl(uri)) return;
    } on Exception {
      // The device might have no matching mail client or dialer.
    }
    if (!mounted) return;
    final l = AppLocalizations.of(context)!;
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(l.serverUnavailable)));
  }
}
