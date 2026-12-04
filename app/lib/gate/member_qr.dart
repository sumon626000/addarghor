import 'dart:async';

import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import '../network/api_client.dart';

class MemberQr extends StatefulWidget {
  const MemberQr({required this.api, super.key});
  final ApiClient api;

  @override
  State<MemberQr> createState() => _MemberQrState();
}

class _MemberQrState extends State<MemberQr> {
  late final Timer _timer;
  DateTime? _until;
  String? _token;
  bool _busy = false;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (!mounted) return;
      final remaining = _until?.difference(DateTime.now()).inSeconds ?? 0;
      if (remaining <= 5 && !_busy && !_failed) _load();
      if (mounted) setState(() {});
    });
    _load();
  }

  Future<void> _load() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _failed = false;
    });
    final started = DateTime.now();
    try {
      final data = await widget.api.get(
        '/api/v1/me/qr-token',
        authenticated: true,
      );
      if (!mounted) return;
      setState(() {
        _token = data['token'] as String;
        _until = started.add(const Duration(seconds: 60));
      });
    } on Exception {
      if (mounted) {
        setState(() {
          _token = null;
          _failed = true;
        });
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    _timer.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final fmt = AppFormats(Localizations.localeOf(context));
    final seconds = _until?.difference(DateTime.now()).inSeconds ?? 0;
    return Scaffold(
      appBar: AppBar(title: Text(l.gateQr)),
      body: SafeArea(
        child: ListView(
          padding: AppSpace.padding,
          children: [
            Text(l.gateQrHint),
            if (seconds > 0 && _token != null) ...[
              Center(
                child: QrImageView(
                  data: _token!,
                  size: 248,
                  backgroundColor: AppColors.white,
                  semanticsLabel: l.gateQr,
                ),
              ),
              Center(child: Text(l.gateQrExpires(fmt.number(seconds)))),
            ],
            if (_busy) const LinearProgressIndicator(),
            if (_failed)
              ErrorRetry(
                message: l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: _load,
              ),
            if (!_busy && !_failed && seconds <= 0)
              AppButton(label: l.retry, onPressed: _load),
          ],
        ),
      ),
    );
  }
}
