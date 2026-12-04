import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../l10n/generated/app_localizations.dart';
import '../music/music_session.dart';
import '../shell/shell_state.dart';

class AddaModeLayer extends StatefulWidget {
  const AddaModeLayer({
    required this.controller,
    required this.child,
    super.key,
  });

  static final active = ValueNotifier<bool>(false);

  final ShellController controller;
  final Widget child;

  @override
  State<AddaModeLayer> createState() => _AddaModeLayerState();
}

class _AddaModeLayerState extends State<AddaModeLayer> {
  late final Timer _poll;
  late final AppLifecycleListener _lifecycle;
  Timer? _ends;
  MusicSession? _resume;
  Map<String, dynamic>? _event;
  bool _busy = false;
  int? _member;

  @override
  void initState() {
    super.initState();
    _poll = Timer.periodic(const Duration(seconds: 15), (_) => _refresh());
    _lifecycle = AppLifecycleListener(onResume: _refresh);
    widget.controller.addListener(_accountChanged);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _accountChanged();
    });
  }

  void _accountChanged() {
    final member = widget.controller.account;
    final id = member?.status == 'active' && member?.complete == true
        ? member?.id
        : null;
    if (id == _member) return;
    _member = id;
    _show(null, resume: false);
    if (id != null) unawaited(_refresh());
  }

  Future<void> _refresh() async {
    final api = widget.controller.memberApi?.client;
    final member = _member;
    if (api == null || member == null || _busy) return;
    _busy = true;
    final started = DateTime.now();
    try {
      final value = await api.get('/api/v1/me/adda-mode', authenticated: true);
      if (!mounted || member != _member) return;
      final seconds = value['seconds_left'] as int? ?? 0;
      _show(value['active'] == true && seconds > 0 ? value : null);
      if (_event != null) {
        _ends?.cancel();
        final remaining = started
            .add(Duration(seconds: seconds))
            .difference(DateTime.now());
        _ends = Timer(remaining, () {
          if (mounted) _show(null);
        });
      }
    } on Exception {
      // Keep the last authorized window until the local deadline.
    } finally {
      _busy = false;
    }
  }

  void _show(Map<String, dynamic>? value, {bool resume = true}) {
    if (_event == null && value == null) return;
    final wasActive = _event != null;
    final revision = value != null;
    if (!wasActive && revision) {
      final music = MusicSession.current.value;
      if (music != null) music.addaPaused = true;
      if (music?.player.playing == true) {
        _resume = music;
        unawaited(music!.pause());
      }
    }
    if (!revision) {
      _ends?.cancel();
      MusicSession.current.value?.addaPaused = false;
      final music = _resume;
      _resume = null;
      if (resume && music?.mediaItem.value != null) unawaited(music!.play());
    }
    setState(() => _event = value);
    AddaModeLayer.active.value = revision;
  }

  @override
  void dispose() {
    widget.controller.removeListener(_accountChanged);
    _poll.cancel();
    _lifecycle.dispose();
    _ends?.cancel();
    MusicSession.current.value?.addaPaused = false;
    AddaModeLayer.active.value = false;
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final event = _event;
    final titles = event?['title'] as Map?;
    final title = titles?[Localizations.localeOf(context).languageCode]
        ?.toString();
    final phone =
        event?['phone']?.toString().replaceAll(RegExp(r'[^0-9+]'), '') ?? '';
    return Stack(
      fit: StackFit.expand,
      children: [
        Offstage(offstage: event != null, child: widget.child),
        if (event != null)
          Material(
            color: AppColors.brown,
            child: SafeArea(
              child: Center(
                child: SingleChildScrollView(
                  padding: AppSpace.padding,
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (title != null)
                        Text(
                          title,
                          style: AppType.title.copyWith(color: AppColors.cream),
                          textAlign: TextAlign.center,
                        ),
                      const SizedBox(height: AppSpace.md),
                      Text(
                        l.gateMode,
                        style: AppType.display.copyWith(color: AppColors.white),
                        textAlign: TextAlign.center,
                      ),
                      if (RegExp(r'^\+?[0-9]{5,20}$').hasMatch(phone)) ...[
                        const SizedBox(height: AppSpace.xl),
                        AppButton(
                          label: l.gateCall,
                          onPressed: () async {
                            await launchUrl(
                              Uri(scheme: 'tel', path: phone),
                              mode: LaunchMode.externalApplication,
                            );
                          },
                        ),
                      ],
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
