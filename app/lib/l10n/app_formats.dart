import 'package:flutter/widgets.dart';
import 'package:intl/intl.dart';

class AppFormats {
  AppFormats(this.locale, {bool? bengaliDigits, this.namedMonths = true})
    : bengaliDigits = bengaliDigits ?? locale.languageCode == 'bn';

  final Locale locale;
  final bool bengaliDigits;
  final bool namedMonths;

  String _digits(String value) {
    return value.replaceAllMapped(RegExp(r'[0-9\u09e6-\u09ef]'), (match) {
      final code = match[0]!.codeUnitAt(0);
      final digit = code >= 0x09e6 ? code - 0x09e6 : code - 0x30;
      return String.fromCharCode((bengaliDigits ? 0x09e6 : 0x30) + digit);
    });
  }

  String number(int value) =>
      _digits(NumberFormat.decimalPattern(locale.languageCode).format(value));

  String date(DateTime value) => _digits(
    DateFormat(
      namedMonths ? 'd MMMM yyyy' : 'd/M/yyyy',
      locale.languageCode,
    ).format(value),
  );

  String time(DateTime value) {
    final language = locale.languageCode;
    final format = language == 'bn'
        ? DateFormat('HH:mm', language)
        : DateFormat.jm(language);
    return _digits(format.format(value));
  }

  // Keep arithmetic in poisha so formatting cannot round away a decimal.
  String bdt(int minorUnits) {
    final whole = number((minorUnits ~/ 100).abs());
    final fraction = minorUnits.remainder(100).abs();
    final decimals = fraction == 0
        ? ''
        : '.${_digits(fraction.toString().padLeft(2, '0'))}';
    return '${minorUnits < 0 ? '-' : ''}\u09f3$whole$decimals';
  }
}
