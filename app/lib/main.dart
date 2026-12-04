import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'design/app_theme.dart';
import 'account/member_api.dart';
import 'design/gallery.dart';
import 'design/states.dart';
import 'l10n/api_error_text.dart';
import 'l10n/language_action.dart';
import 'network/api_client.dart';
import 'network/public_config.dart';
import 'shell/shell_app.dart';
import 'shell/shell_state.dart';
import 'l10n/generated/app_localizations.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  final isLocal = kDebugMode && (appFlavor == 'dev' || appFlavor == null);
  final baseUrl = Uri.tryParse(
    const String.fromEnvironment(
      'API_BASE_URL',
      defaultValue: 'http://10.0.2.2:8080',
    ),
  );
  final client =
      baseUrl != null &&
          baseUrl.host.isNotEmpty &&
          (baseUrl.scheme == 'https' || (isLocal && baseUrl.scheme == 'http'))
      ? ApiClient(baseUrl.toString())
      : null;

  Future<bool> probe() =>
      client?.health() ??
      Future.error(const ApiFailure(ApiErrorCode.connection));

  const gallery = bool.fromEnvironment('DESIGN_GALLERY');
  const healthPreview = bool.fromEnvironment('HEALTH_PREVIEW');
  if (!isLocal || (!gallery && !healthPreview)) {
    final connectivity = Connectivity();
    bool online(List<ConnectivityResult> results) =>
        results.any((result) => result != ConnectivityResult.none);
    runApp(
      ShellApp(
        controller: ShellController(
          preferences: LocalShellPreferences(),
          access: const bool.fromEnvironment('FOUNDATION_PREVIEW') && isLocal
              ? MemberAccess.foundation
              : MemberAccess.signedOut,
          memberApi:
              client == null ||
                  (const bool.fromEnvironment('FOUNDATION_PREVIEW') && isLocal)
              ? null
              : MemberApi(
                  client,
                  localOtp: isLocal && const bool.fromEnvironment('LOCAL_OTP'),
                ),
          probe: probe,
          config: client == null ? null : publicConfigCache(client, baseUrl!),
          networkChanges: connectivity.onConnectivityChanged.map(online),
          networkAvailable: () async =>
              online(await connectivity.checkConnectivity()),
          navStyle: NavStyle.fromWire(
            const String.fromEnvironment('NAV_STYLE'),
          ),
        ),
      ),
    );
    return;
  }

  const smokeLocale = String.fromEnvironment('HEALTH_LOCALE');
  runApp(
    AddarGhor(
      checkHealth: probe,
      previewDesign: gallery,
      locale: isLocal && smokeLocale == 'en' ? const Locale('en') : null,
    ),
  );
}

class AddarGhor extends StatefulWidget {
  const AddarGhor({
    required this.checkHealth,
    this.locale,
    this.previewDesign = false,
    super.key,
  });

  final Future<bool> Function() checkHealth;
  final Locale? locale;
  final bool previewDesign;

  @override
  State<AddarGhor> createState() => _AddarGhorState();
}

class _AddarGhorState extends State<AddarGhor> {
  Locale? _selectedLocale;

  @override
  Widget build(BuildContext context) {
    void setLanguage(Locale locale) => setState(() => _selectedLocale = locale);
    return MaterialApp(
      onGenerateTitle: (context) => AppLocalizations.of(context)!.appTitle,
      theme: AppTheme.light(),
      locale: _selectedLocale ?? widget.locale ?? const Locale('bn'),
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      supportedLocales: AppLocalizations.supportedLocales,
      home: kDebugMode && widget.previewDesign
          ? DesignGallery(onLanguageChanged: setLanguage)
          : HealthScreen(
              checkHealth: widget.checkHealth,
              onLanguageChanged: setLanguage,
            ),
    );
  }
}

class HealthScreen extends StatefulWidget {
  const HealthScreen({
    required this.checkHealth,
    required this.onLanguageChanged,
    super.key,
  });

  final Future<bool> Function() checkHealth;
  final ValueChanged<Locale> onLanguageChanged;

  @override
  State<HealthScreen> createState() => _HealthScreenState();
}

class _HealthScreenState extends State<HealthScreen> {
  late Future<bool> _health = widget.checkHealth();

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(
        title: Text(strings.appTitle),
        actions: [LanguageAction(onChanged: widget.onLanguageChanged)],
      ),
      body: Center(
        child: FutureBuilder<bool>(
          future: _health,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return CircularProgressIndicator(
                semanticsLabel: strings.checkingConnection,
              );
            }
            if (snapshot.data == true) return Text(strings.serverAvailable);
            final error = snapshot.error;
            return Padding(
              padding: AppSpace.padding,
              child: ErrorRetry(
                message: error is ApiFailure
                    ? error.code.message(strings)
                    : strings.serverUnavailable,
                retryLabel: strings.retry,
                onRetry: () => setState(() {
                  _health = widget.checkHealth();
                }),
              ),
            );
          },
        ),
      ),
    );
  }
}
