import 'dart:async';

import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../community/member_push.dart';
import '../gate/adda_mode_layer.dart';
import '../music/music_session.dart';
import '../updates/update_layer.dart';
import '../design/app_theme.dart';
import '../l10n/generated/app_localizations.dart';
import 'shell_routes.dart';
import 'shell_state.dart';

class ShellApp extends StatefulWidget {
  const ShellApp({
    required this.controller,
    this.initialLocation = '/',
    super.key,
  });

  final ShellController controller;
  final String initialLocation;

  @override
  State<ShellApp> createState() => _ShellAppState();
}

class _ShellAppState extends State<ShellApp> {
  late final GoRouter _router;
  late final AppLifecycleListener _lifecycle;
  late final ThemeData _theme = AppTheme.light();
  final _messages = GlobalKey<ScaffoldMessengerState>();
  bool _registeredForSession = false;
  int? _pendingNotice;

  @override
  void initState() {
    super.initState();
    _router = createShellRouter(
      widget.controller,
      initial: widget.initialLocation,
    );
    _lifecycle = AppLifecycleListener(
      onResume: () {
        _registeredForSession = false;
        unawaited(widget.controller.recheck());
        _syncPush();
      },
    );
    widget.controller.addListener(_syncPush);
    // Start after the first frame so the launch UI can paint immediately.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final api = widget.controller.memberApi?.client;
      if (api != null) {
        unawaited(
          MemberPush.instance.listen(
            api: api,
            open: _openNotice,
            highlight: _highlightNotice,
          ),
        );
      }
      unawaited(widget.controller.start());
    });
  }

  void _syncPush() {
    final access = widget.controller.access;
    if (access != MemberAccess.member ||
        widget.controller.account?.policyConsentRequired == true) {
      final music = MusicSession.current.value;
      if (music?.mediaItem.value != null) unawaited(music!.stop());
    }
    if (access != MemberAccess.member &&
        access != MemberAccess.membershipRequired) {
      _registeredForSession = false;
      return;
    }
    final api = widget.controller.memberApi?.client;
    if (api == null || !widget.controller.ready) return;
    if (!_registeredForSession) {
      _registeredForSession = true;
      unawaited(MemberPush.instance.sync(api));
    }
    final notice = _pendingNotice;
    if (notice != null) {
      _pendingNotice = null;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) _router.push('/notifications?id=$notice');
      });
    }
  }

  void _openNotice(int id) {
    if (AddaModeLayer.active.value) return;
    _pendingNotice = id;
    _syncPush();
  }

  void _highlightNotice(int id) {
    if (AddaModeLayer.active.value) return;
    final messenger = _messages.currentState;
    if (messenger == null || !_registeredForSession) return;
    final l = AppLocalizations.of(messenger.context)!;
    messenger.showSnackBar(
      SnackBar(
        content: Text(l.noticeTitle),
        action: SnackBarAction(
          label: l.noticeView,
          onPressed: () => _openNotice(id),
        ),
      ),
    );
  }

  @override
  void dispose() {
    widget.controller.removeListener(_syncPush);
    MemberPush.instance.dispose();
    _lifecycle.dispose();
    _router.dispose();
    widget.controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: widget.controller,
    builder: (context, _) => MaterialApp.router(
      scaffoldMessengerKey: _messages,
      onGenerateTitle: (context) => AppLocalizations.of(context)!.appTitle,
      theme: _theme,
      darkTheme: widget.controller.fullFlag('dark_theme')
          ? AppTheme.dark()
          : null,
      themeMode: widget.controller.fullFlag('dark_theme')
          ? ThemeMode.system
          : ThemeMode.light,
      locale: widget.controller.locale,
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      supportedLocales: AppLocalizations.supportedLocales,
      routerConfig: _router,
      builder: (context, child) {
        final source = MediaQuery.of(context);
        final preferred = (widget.controller.account?.textSize ?? 100) / 100;
        final api = widget.controller.memberApi?.client;
        final shell = AddaModeLayer(
          controller: widget.controller,
          child: api == null ? child! : UpdateLayer(api: api, child: child!),
        );
        if (preferred <= source.textScaler.scale(1)) return shell;
        return MediaQuery(
          data: source.copyWith(textScaler: TextScaler.linear(preferred)),
          child: shell,
        );
      },
    ),
  );
}
