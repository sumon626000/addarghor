import 'package:addar_ghor/design/app_theme.dart';
import 'package:addar_ghor/l10n/generated/app_localizations.dart';
import 'package:addar_ghor/membership/package_catalog.dart';
import 'package:addar_ghor/network/api_client.dart';
import 'package:addar_ghor/network/public_cache.dart';
import 'package:addar_ghor/shell/shell_state.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

class _Preferences implements ShellPreferences {
  @override
  Future<StartupPreferences> load() async =>
      (locale: const Locale('bn'), onboarded: true);

  @override
  Future<void> save(StartupPreferences value) async {}
}

class _CatalogMemory implements PublicCacheStore {
  String? _entry;

  @override
  Future<String?> read(String key) async => _entry;

  @override
  Future<void> write(String key, String value) async => _entry = value;
}

void main() {
  for (final language in ['bn', 'en']) {
    testWidgets('published package and details fit at 360 dp in $language', (
      tester,
    ) async {
      tester.view.physicalSize = const Size(360, 780);
      tester.view.devicePixelRatio = 1;
      tester.platformDispatcher.textScaleFactorTestValue = 1.3;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
      final controller = ShellController(
        preferences: _Preferences(),
        probe: () async => true,
        networkChanges: const Stream<bool>.empty(),
      );
      addTearDown(controller.dispose);
      final api = ApiClient('https://example.test');
      final catalog = PublicCache<List<CatalogPackage>>(
        store: _CatalogMemory(),
        key: 'catalog-test',
        decode: decodePackageCatalog,
        fetch: () async => {
          'packages': [
            {
              'kind': 'membership',
              'currency': 'BDT',
              'price_bdt': 3000,
              'name': {'en': 'Six-month membership', 'bn': 'ছয় মাসের সদস্যপদ'},
              'description': {'en': 'Six bookings.', 'bn': 'ছয়টি বুকিং।'},
              'duration_months': 6,
              'booking_total': 6,
              'booking_per_month': 1,
              'includes_registration': true,
            },
          ],
        },
      );
      await tester.pumpWidget(
        MaterialApp(
          locale: Locale(language),
          theme: AppTheme.light(),
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          home: PackageCatalog(
            controller: controller,
            api: api,
            cache: catalog,
          ),
        ),
      );
      await tester.pumpAndSettle();
      final title = language == 'bn'
          ? 'ছয় মাসের সদস্যপদ'
          : 'Six-month membership';
      expect(find.text(title), findsOneWidget);
      await tester.tap(find.text(title));
      await tester.pumpAndSettle();
      expect(
        find.text(
          language == 'bn' ? 'মাসে বুকিং ১টি' : 'Bookings per month: 1',
        ),
        findsOneWidget,
      );
      expect(tester.takeException(), isNull);
    });
  }
}
