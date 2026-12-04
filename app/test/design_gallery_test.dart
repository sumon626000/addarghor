import 'package:addar_ghor/design/content_cards.dart';
import 'package:addar_ghor/design/controls.dart';
import 'package:addar_ghor/design/gallery.dart';
import 'package:addar_ghor/design/states.dart';
import 'package:addar_ghor/design/chat.dart';
import 'package:addar_ghor/l10n/generated/app_localizations.dart';
import 'package:addar_ghor/main.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  for (final language in ['bn', 'en']) {
    testWidgets('gallery sections fit 360 dp at large text ($language)', (
      tester,
    ) async {
      tester.view.devicePixelRatio = 1;
      tester.view.physicalSize = const Size(360, 772);
      tester.platformDispatcher.textScaleFactorTestValue = 1.3;
      addTearDown(tester.view.reset);
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
      await tester.pumpWidget(
        AddarGhor(
          checkHealth: () async => true,
          previewDesign: true,
          locale: Locale(language),
        ),
      );
      await tester.pumpAndSettle();
      final strings = AppLocalizations.of(
        tester.element(find.byType(DesignGallery)),
      )!;
      for (final (section, types) in <(String, List<Type>)>[
        (
          strings.galleryControls,
          [AppButton, AppTextField, AppAvatar, AppBadge, AppChip, AppCard],
        ),
        (
          strings.galleryStates,
          [SkeletonList, EmptyState, ErrorRetry, OfflineBanner, StatusChip],
        ),
        (
          strings.galleryChat,
          [MessageBubble, TypingIndicator, MessageComposer, AppTextField],
        ),
        (
          strings.galleryCards,
          [
            MembershipCard,
            AddaCard,
            PriceTag,
            MiniPlayer,
            ReaderControls,
            QrCard,
            StatusChip,
          ],
        ),
        (
          strings.galleryLocalization,
          [SwitchListTile, PriceTag, AppCard, SectionHeader],
        ),
      ]) {
        await tester.scrollUntilVisible(
          find.text(section),
          100,
          scrollable: find.byType(Scrollable).first,
        );
        await tester.tap(find.text(section));
        await tester.pump();
        await tester.pump(const Duration(milliseconds: 350));
        await tester.ensureVisible(find.byType(types.last).first);
        await tester.pump();
        for (final type in types) {
          expect(find.byType(type), findsWidgets, reason: '$section: $type');
        }
        expect(tester.takeException(), isNull, reason: section);
        Navigator.of(tester.element(find.byType(Scaffold).last)).pop();
        await tester.pumpAndSettle();
      }
    });
  }

  testWidgets('controls gallery demonstrates widget actions and states', (
    tester,
  ) async {
    await tester.pumpWidget(
      AddarGhor(
        checkHealth: () async => true,
        previewDesign: true,
        locale: const Locale('en'),
      ),
    );
    await tester.pumpAndSettle();
    final strings = AppLocalizations.of(
      tester.element(find.byType(DesignGallery)),
    )!;
    await tester.tap(find.text(strings.galleryControls));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));

    expect(find.byType(AppButton), findsNWidgets(5));
    expect(find.byType(AppTextField), findsNWidgets(3));
    expect(find.byType(AppAvatar), findsNWidgets(4));
    expect(find.byType(AppChip), findsNWidgets(2));

    await tester.tap(find.text(strings.galleryPrimary));
    await tester.pumpAndSettle();
    expect(find.text(strings.gallerySaved), findsOneWidget);

    await tester.tap(find.text(strings.gallerySecondary));
    await tester.pumpAndSettle();
    expect(find.text(strings.gallerySelected), findsOneWidget);
    await tester.tap(find.text(strings.gallerySelected));
    await tester.pumpAndSettle();
    expect(find.text(strings.gallerySaved), findsOneWidget);

    await tester.tap(find.text(strings.galleryDestructive));
    await tester.pumpAndSettle();
    expect(find.byType(AppDialog), findsOneWidget);
    await tester.tap(
      find.widgetWithText(AppButton, strings.galleryDestructive).last,
    );
    await tester.pumpAndSettle();
    expect(find.text(strings.galleryRemoved), findsOneWidget);

    await tester.tap(find.text(strings.galleryError));
    await tester.pumpAndSettle();
    expect(
      find.descendant(
        of: find.byType(SnackBar),
        matching: find.text(strings.galleryError),
      ),
      findsOneWidget,
    );
    expect(tester.takeException(), isNull);
  });

  testWidgets('gallery locale switches and card controls respond', (
    tester,
  ) async {
    await tester.pumpWidget(
      AddarGhor(
        checkHealth: () async => true,
        previewDesign: true,
        locale: const Locale('en'),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('বাংলা'));
    await tester.pumpAndSettle();
    final strings = AppLocalizations.of(
      tester.element(find.byType(DesignGallery)),
    )!;
    expect(strings.localeName, 'bn');
    await tester.tap(find.text(strings.galleryCards));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.byTooltip(strings.galleryPlay));
    await tester.tap(find.byTooltip(strings.galleryPlay));
    await tester.pump();
    expect(find.byTooltip(strings.galleryPause), findsOneWidget);
    await tester.ensureVisible(find.byTooltip(strings.galleryNext));
    await tester.tap(find.byTooltip(strings.galleryNext));
    await tester.pump();
    expect(find.text(strings.galleryPageProgress('২', '২')), findsOneWidget);
  });
}
