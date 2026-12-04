import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import 'generated/app_localizations.dart';

class LanguageAction extends StatelessWidget {
  const LanguageAction({required this.onChanged, super.key});

  final ValueChanged<Locale> onChanged;

  @override
  Widget build(BuildContext context) {
    final current = Localizations.localeOf(context);
    final next = Locale(current.languageCode == 'bn' ? 'en' : 'bn');
    return TextButton(
      style: TextButton.styleFrom(foregroundColor: AppColors.cream),
      onPressed: () => onChanged(next),
      child: Text(AppLocalizations.of(context)!.galleryLanguage),
    );
  }
}
