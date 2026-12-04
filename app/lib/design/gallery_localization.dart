import 'package:flutter/material.dart';

import '../l10n/api_error_text.dart';
import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';
import 'app_theme.dart';
import 'controls.dart';
import 'states.dart';

class GalleryLocalization extends StatefulWidget {
  const GalleryLocalization({super.key});

  @override
  State<GalleryLocalization> createState() => _GalleryLocalizationState();
}

class _GalleryLocalizationState extends State<GalleryLocalization> {
  bool? _bengaliDigits;
  bool _namedMonths = true;

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    final formats = AppFormats(
      Localizations.localeOf(context),
      bengaliDigits: _bengaliDigits,
      namedMonths: _namedMonths,
    );
    final example = DateTime(2026, 12, 2, 16, 15);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionHeader(strings.formatDate),
              Text(formats.date(example)),
              const SizedBox(height: AppSpace.md),
              SectionHeader(strings.formatTime),
              Text(formats.time(example)),
              const SizedBox(height: AppSpace.md),
              SectionHeader(strings.formatNumber),
              Text(formats.number(123456)),
              const SizedBox(height: AppSpace.md),
              SectionHeader(strings.formatAmount),
              PriceTag(formats.bdt(150025)),
            ],
          ),
        ),
        const SizedBox(height: AppSpace.md),
        AppCard(
          child: Column(
            children: [
              SwitchListTile(
                title: Text(strings.formatBengaliDigits),
                value: formats.bengaliDigits,
                onChanged: (value) => setState(() => _bengaliDigits = value),
              ),
              SwitchListTile(
                title: Text(strings.formatNamedMonths),
                value: _namedMonths,
                onChanged: (value) => setState(() => _namedMonths = value),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpace.md),
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionHeader(strings.formatError),
              Text(ApiErrorCode.rateLimited.message(strings)),
            ],
          ),
        ),
      ],
    );
  }
}
