import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:uuid/uuid.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class UpdateLayer extends StatefulWidget {
  const UpdateLayer({required this.api, required this.child, super.key});
  final ApiClient api;
  final Widget child;

  @override
  State<UpdateLayer> createState() => _UpdateLayerState();
}

class _UpdateLayerState extends State<UpdateLayer> {
  static const _native = MethodChannel('addar/updates');
  late final _preferences = SharedPreferencesAsync();
  late final AppLifecycleListener _lifecycle;
  Map<String, dynamic>? _details;
  Map<String, dynamic>? _notice;
  DateTime? _checked;
  bool _checking = false;
  bool _busy = false;
  bool _error = false;
  bool _permission = false;
  double? _progress;

  @override
  void initState() {
    super.initState();
    _lifecycle = AppLifecycleListener(onResume: () => _read());
    _native.setMethodCallHandler((call) async {
      if (mounted && call.method == 'progress' && call.arguments is int) {
        setState(() => _progress = (call.arguments as int) / 100);
      }
    });
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) unawaited(_read());
    });
  }

  Future<void> _read({bool force = false}) async {
    if (_checking ||
        (!force &&
            _checked
                    ?.add(const Duration(minutes: 10))
                    .isAfter(DateTime.now()) ==
                true)) {
      return;
    }
    _checking = true;
    try {
      _details ??= await _native.invokeMapMethod<String, dynamic>(
        'releaseInfo',
      );
      final channel = _details?['channel'];
      if (channel != 'direct' && channel != 'play') return;
      var install = await _preferences.getString('updates.install');
      if (install == null) {
        install = const Uuid().v4();
        await _preferences.setString('updates.install', install);
      }
      final query = Uri(
        path: '/api/v1/updates/latest',
        queryParameters: {
          'channel': channel as String,
          'code': _details!['code'].toString(),
          'install': install,
        },
      );
      final reply = await widget.api.get(query.toString());
      final notice = reply['update'] as Map<String, dynamic>?;
      final snooze = notice == null
          ? null
          : await _preferences.getInt(
              'updates.snooze.$channel.${notice['code']}',
            );
      if (!mounted) return;
      _checked = DateTime.now();
      setState(
        () => _notice =
            notice?['required'] != true &&
                (snooze ?? 0) > DateTime.now().millisecondsSinceEpoch
            ? null
            : notice,
      );
    } on Exception {
      // Existing mandatory state remains visible during a transient outage.
    } finally {
      _checking = false;
    }
  }

  Future<void> _later() async {
    final channel = _details?['channel'];
    final code = _notice?['code'];
    if (_notice?['required'] == true) return;
    setState(() => _notice = null);
    try {
      await _preferences.setInt(
        'updates.snooze.$channel.$code',
        DateTime.now().add(const Duration(days: 1)).millisecondsSinceEpoch,
      );
    } on Exception {
      // This session stays dismissed if the preference cannot be written.
    }
  }

  Future<void> _install() async {
    if (_busy || _notice == null) return;
    setState(() {
      _busy = true;
      _progress = null;
      _error = false;
      _permission = false;
    });
    try {
      if (_details?['channel'] == 'play') {
        final id = _details!['package'] as String;
        final store = Uri.https('play.google.com', '/store/apps/details', {
          'id': id,
        });
        if (!await launchUrl(store, mode: LaunchMode.externalApplication)) {
          throw const FormatException();
        }
      } else {
        await _read(force: true);
        final release = _notice;
        if (release == null) return;
        final relative = Uri.parse(release['file'] as String);
        if (relative.hasAuthority ||
            relative.hasScheme ||
            !relative.path.startsWith('/api/v1/updates/files/')) {
          throw const FormatException();
        }
        final url = Uri.parse(widget.api.origin).resolveUri(relative);
        if (url.scheme != 'https') throw const FormatException();
        final launched = await _native.invokeMethod<bool>('installDirect', {
          'url': url.toString(),
          'sha256': release['sha256'],
          'code': release['code'],
        });
        if (mounted && launched == false) setState(() => _permission = true);
      }
    } on Exception {
      if (mounted) setState(() => _error = true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    _lifecycle.dispose();
    _native.setMethodCallHandler(null);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final notice = _notice;
    final required = notice?['required'] == true;
    final notes = notice?['notes'] as Map?;
    return Stack(
      fit: StackFit.expand,
      children: [
        Offstage(offstage: required, child: widget.child),
        if (notice != null)
          Positioned(
            top: required ? 0 : null,
            left: 0,
            right: 0,
            bottom: 0,
            child: Material(
              color: Theme.of(context).colorScheme.surface,
              child: SafeArea(
                child: SingleChildScrollView(
                  padding: AppSpace.padding,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        required ? l.updateRequired : l.updateAvailable,
                        style: AppType.title,
                      ),
                      if (notes?[Localizations.localeOf(context).languageCode]
                          case final String text)
                        Text(
                          text,
                          maxLines: required ? null : 4,
                          overflow: required ? null : TextOverflow.ellipsis,
                        ),
                      if (_busy) LinearProgressIndicator(value: _progress),
                      if (_error) Text(l.updateFailed),
                      if (_permission) Text(l.updatePermission),
                      Wrap(
                        spacing: AppSpace.sm,
                        runSpacing: AppSpace.sm,
                        children: [
                          AppButton(
                            label: l.updateNow,
                            onPressed: _busy ? null : _install,
                          ),
                          if (!required)
                            AppButton(
                              label: l.updateLater,
                              action: AppAction.secondary,
                              onPressed: _busy ? null : _later,
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}
