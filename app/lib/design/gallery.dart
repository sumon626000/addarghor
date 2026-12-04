import 'package:flutter/material.dart';
import '../l10n/generated/app_localizations.dart';
import '../l10n/language_action.dart';
import 'app_theme.dart';
import 'controls.dart';
import 'gallery_controls.dart';
import 'gallery_localization.dart';
import 'gallery_content.dart';
import 'states.dart';

enum _Section { controls, states, chat, cards, localization }

class DesignGallery extends StatelessWidget {
  const DesignGallery({required this.onLanguageChanged, super.key});

  final ValueChanged<Locale> onLanguageChanged;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final labels = {
      _Section.controls: l.galleryControls,
      _Section.states: l.galleryStates,
      _Section.chat: l.galleryChat,
      _Section.cards: l.galleryCards,
      _Section.localization: l.galleryLocalization,
    };
    const icons = {
      _Section.controls: Icons.tune,
      _Section.states: Icons.view_agenda_outlined,
      _Section.chat: Icons.forum_outlined,
      _Section.cards: Icons.dashboard_customize_outlined,
      _Section.localization: Icons.translate,
    };
    return Scaffold(
      appBar: AppBar(
        title: Text(l.appTitle),
        actions: [LanguageAction(onChanged: onLanguageChanged)],
      ),
      body: SafeArea(
        child: ListView(
          padding: AppSpace.padding,
          children: [
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.widgets_outlined,
                    color: AppColors.brown,
                    size: AppMetrics.avatarStandard,
                  ),
                  const SizedBox(height: AppSpace.md),
                  Text(
                    l.galleryTitle,
                    style: AppType.display.copyWith(color: AppColors.brown),
                  ),
                  Text(
                    l.galleryIntro,
                    style: AppType.body.copyWith(color: AppColors.muted),
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpace.lg),
            for (final section in _Section.values) ...[
              AppCard(
                child: ListTileRow(
                  title: labels[section]!,
                  leading: Icon(icons[section], color: AppColors.brown),
                  onTap: () => Navigator.push<void>(
                    context,
                    MaterialPageRoute(
                      builder: (_) =>
                          _GallerySection(section, onLanguageChanged),
                    ),
                  ),
                ),
              ),
              const SizedBox(height: AppSpace.sm),
            ],
          ],
        ),
      ),
    );
  }
}

class _GallerySection extends StatelessWidget {
  const _GallerySection(this.section, this.onLanguageChanged);

  final _Section section;
  final ValueChanged<Locale> onLanguageChanged;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final (title, content) = switch (section) {
      _Section.controls => (l.galleryControls, const GalleryControls()),
      _Section.states => (l.galleryStates, const GalleryStates()),
      _Section.chat => (l.galleryChat, const GalleryChat()),
      _Section.cards => (l.galleryCards, const GalleryCards()),
      _Section.localization => (
        l.galleryFormatsTitle,
        const GalleryLocalization(),
      ),
    };
    return Scaffold(
      appBar: AppBar(
        title: Text(title),
        actions: [LanguageAction(onChanged: onLanguageChanged)],
      ),
      body: SafeArea(
        child: ListView(padding: AppSpace.padding, children: [content]),
      ),
    );
  }
}
