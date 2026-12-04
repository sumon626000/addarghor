import 'package:addar_ghor/l10n/app_formats.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('bn');
    await initializeDateFormatting('en');
  });

  test('Bangla formatting uses Bangla digits and named months', () {
    final formats = AppFormats(const Locale('bn'));

    expect(formats.number(1250), '১,২৫০');
    expect(formats.bdt(125050), '৳১,২৫০.৫০');
    expect(formats.date(DateTime(2026, 12, 3)), '৩ ডিসেম্বর ২০২৬');
  });

  test('English formatting uses Latin digits and month names', () {
    final formats = AppFormats(const Locale('en'));

    expect(formats.number(1250), '1,250');
    expect(formats.bdt(125050), '৳1,250.50');
    expect(formats.date(DateTime(2026, 12, 3)), '3 December 2026');
  });

  test('digit and month-name preferences are independently configurable', () {
    final banglaNumeric = AppFormats(
      const Locale('en'),
      bengaliDigits: true,
      namedMonths: false,
    );
    final numericDate = AppFormats(const Locale('bn'), namedMonths: false);

    expect(banglaNumeric.number(1250), '১,২৫০');
    expect(banglaNumeric.date(DateTime(2026, 12, 3)), '৩/১২/২০২৬');
    expect(numericDate.date(DateTime(2026, 12, 3)), '৩/১২/২০২৬');
    expect(AppFormats(const Locale('en')).bdt(-5), '-৳0.05');
  });
}
