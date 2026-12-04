import 'package:addar_ghor/design/app_theme.dart';
import 'package:addar_ghor/l10n/generated/app_localizations.dart';
import 'package:addar_ghor/membership/checkout.dart';
import 'package:addar_ghor/network/api_client.dart';
import 'package:addar_ghor/network/session_tokens.dart';
import 'package:addar_ghor/shell/shell_state.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'support/json_http_adapter.dart';
import 'support/memory_token_store.dart';

class _Preferences implements ShellPreferences {
  @override
  Future<StartupPreferences> load() async =>
      (locale: const Locale('en'), onboarded: true);

  @override
  Future<void> save(StartupPreferences value) async {}
}

void main() {
  testWidgets(
    'checkout displays the server amount and waits for verification',
    (tester) async {
      const pending = {
        'id': 'order-1',
        'status': 'pending',
        'amount_minor': 300000,
      };
      var checks = 0;
      final api = ApiClient(
        'https://example.test',
        tokenStore: MemoryTokenStore(),
        adapter: JsonHttpAdapter((request) async {
          final Map<String, dynamic> data;
          if (request.path == '/api/v1/me') {
            data = {};
          } else if (request.path == '/api/v1/orders') {
            expect((request.data as Map)['package_code'], 'membership-6m');
            expect((request.data as Map).containsKey('amount_minor'), isFalse);
            data = pending;
          } else if (request.path == '/api/v1/orders/order-1/recheck') {
            checks++;
            data = {...pending, 'status': 'paid'};
          } else {
            data = pending;
          }
          return jsonResponse({'success': true, 'data': data, 'error': null});
        }),
      );
      await api.saveSession(
        const SessionTokens(accessToken: 'access', refreshToken: 'refresh'),
      );
      final controller = ShellController(
        preferences: _Preferences(),
        probe: () async => true,
        networkChanges: const Stream<bool>.empty(),
      );
      addTearDown(controller.dispose);
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.light(),
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          home: CheckoutPage(
            controller: controller,
            api: api,
            packageCode: 'membership-6m',
          ),
        ),
      );

      await tester.tap(find.text('Review payment'));
      await tester.pumpAndSettle();
      expect(find.text('৳3,000'), findsOneWidget);
      expect(find.text('Awaiting payment confirmation'), findsOneWidget);
      expect(find.text('Receipt'), findsNothing);
      await tester.tap(find.text('Check payment status'));
      await tester.pumpAndSettle();
      expect(checks, 1);
      expect(find.text('Payment confirmed'), findsOneWidget);
      expect(find.text('Receipt'), findsOneWidget);
    },
  );
}
