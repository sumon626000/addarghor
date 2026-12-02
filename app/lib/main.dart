import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'l10n/generated/app_localizations.dart';

void main() {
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
      ? Dio(
          BaseOptions(
            baseUrl: baseUrl.toString(),
            connectTimeout: const Duration(seconds: 5),
            receiveTimeout: const Duration(seconds: 5),
          ),
        )
      : null;

  const smokeLocale = String.fromEnvironment('HEALTH_LOCALE');
  runApp(
    AddarGhor(
      checkHealth: () => checkHealth(client),
      locale: isLocal && smokeLocale == 'en' ? const Locale('en') : null,
    ),
  );
}

Future<bool> checkHealth(Dio? client) async {
  if (client == null) return false;
  try {
    final response = await client.get<Map<String, dynamic>>('/api/v1/health');
    final body = response.data;
    final data = body?['data'];
    return body?['success'] == true && data is Map && data['status'] == 'ok';
  } on DioException {
    return false;
  }
}

class AddarGhor extends StatelessWidget {
  const AddarGhor({required this.checkHealth, this.locale, super.key});

  final Future<bool> Function() checkHealth;
  final Locale? locale;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      onGenerateTitle: (context) => AppLocalizations.of(context)!.appTitle,
      locale: locale ?? const Locale('bn'),
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      supportedLocales: AppLocalizations.supportedLocales,
      home: HealthScreen(checkHealth: checkHealth),
    );
  }
}

class HealthScreen extends StatefulWidget {
  const HealthScreen({required this.checkHealth, super.key});

  final Future<bool> Function() checkHealth;

  @override
  State<HealthScreen> createState() => _HealthScreenState();
}

class _HealthScreenState extends State<HealthScreen> {
  late Future<bool> _health = widget.checkHealth();

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(strings.appTitle)),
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
            return Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(strings.serverUnavailable),
                FilledButton(
                  onPressed: () => setState(() {
                    _health = widget.checkHealth();
                  }),
                  child: Text(strings.retry),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}
