// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'Adda Er Ghor';

  @override
  String get language => 'Language';

  @override
  String get continueButton => 'Continue';

  @override
  String get retry => 'Try again';

  @override
  String get loading => 'Loading';

  @override
  String get offline => 'No internet connection';

  @override
  String get forbidden => 'You do not have permission';

  @override
  String get sessionExpired => 'Please sign in again';

  @override
  String get paymentPending =>
      'Payment verification is pending. Do not pay again.';

  @override
  String get genericError => 'Something went wrong. Please try again.';

  @override
  String get save => 'Save';

  @override
  String get cancel => 'Cancel';

  @override
  String get empty => 'No information yet';

  @override
  String get maintenance => 'Maintenance in progress';
}
