import 'package:flutter/material.dart';
import '../l10n/generated/app_localizations.dart';
import 'app_theme.dart';
import 'controls.dart';
import 'states.dart';

class GalleryControls extends StatefulWidget {
  const GalleryControls({super.key});

  @override
  State<GalleryControls> createState() => _GalleryControlsState();
}

class _GalleryControlsState extends State<GalleryControls> {
  bool _selected = true;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    void saved() => AppSnack.show(context, l.gallerySaved);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SectionHeader(l.galleryActions),
        const SizedBox(height: AppSpace.sm),
        AppCard(
          child: Wrap(
            spacing: AppSpace.sm,
            runSpacing: AppSpace.sm,
            children: [
              AppButton(label: l.galleryPrimary, onPressed: saved),
              AppButton(
                label: l.gallerySecondary,
                action: AppAction.secondary,
                onPressed: () async {
                  final choice = await AppSheet.show<bool>(
                    context,
                    builder: (sheetContext) => Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        SectionHeader(l.gallerySecondary),
                        ListTileRow(
                          title: l.gallerySelected,
                          onTap: () => Navigator.pop(sheetContext, true),
                        ),
                      ],
                    ),
                  );
                  if (choice == true && context.mounted) saved();
                },
              ),
              AppButton(
                label: l.galleryDestructive,
                action: AppAction.destructive,
                onPressed: () async {
                  final confirmed = await showDialog<bool>(
                    context: context,
                    builder: (_) => AppDialog(
                      title: l.galleryRemoveTitle,
                      message: l.galleryRemoveDetail,
                      cancel: l.galleryCancel,
                      confirm: l.galleryDestructive,
                      destructive: true,
                    ),
                  );
                  if (confirmed == true && context.mounted) {
                    AppSnack.show(context, l.galleryRemoved);
                  }
                },
              ),
              AppButton(label: l.galleryDisabled, onPressed: null),
              AppButton(
                label: l.galleryError,
                action: AppAction.secondary,
                onPressed: () =>
                    AppSnack.show(context, l.galleryError, error: true),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpace.lg),
        AppTextField(label: l.galleryName),
        const SizedBox(height: AppSpace.sm),
        AppTextField(label: l.galleryName, error: l.galleryNameError),
        const SizedBox(height: AppSpace.sm),
        AppTextField(label: l.galleryName, enabled: false),
        const SizedBox(height: AppSpace.lg),
        SectionHeader(l.galleryAvatars),
        const SizedBox(height: AppSpace.sm),
        Wrap(
          spacing: AppSpace.sm,
          runSpacing: AppSpace.sm,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            AppAvatar(name: l.galleryMember, diameter: AppMetrics.avatarSmall),
            AppAvatar(name: l.galleryMember),
            AppAvatar(name: l.galleryMember, diameter: AppMetrics.avatarLarge),
            AppAvatar(
              name: l.galleryMember,
              diameter: AppMetrics.avatarProfile,
            ),
            AppBadge(label: l.galleryBadge),
          ],
        ),
        Wrap(
          spacing: AppSpace.sm,
          children: [
            AppChip(
              label: l.galleryFilter,
              selected: _selected,
              onSelected: (value) => setState(() => _selected = value),
            ),
            AppChip(
              label: l.galleryDisabled,
              selected: false,
              onSelected: null,
            ),
          ],
        ),
      ],
    );
  }
}

class GalleryStates extends StatelessWidget {
  const GalleryStates({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SkeletonList(label: l.checkingConnection),
        const Divider(),
        AppCard(
          child: EmptyState(
            title: l.galleryEmptyTitle,
            message: l.galleryEmptyDetail,
          ),
        ),
        const SizedBox(height: AppSpace.lg),
        AppCard(
          child: ErrorRetry(
            message: l.galleryError,
            retryLabel: l.retry,
            onRetry: () => AppSnack.show(context, l.galleryError, error: true),
          ),
        ),
        const SizedBox(height: AppSpace.lg),
        OfflineBanner(message: l.galleryOffline),
        const SizedBox(height: AppSpace.lg),
        SectionHeader(l.galleryStatus),
        Wrap(
          spacing: AppSpace.sm,
          runSpacing: AppSpace.sm,
          children: [
            StatusChip(l.galleryPending),
            StatusChip(l.gallerySuccess, tone: StatusTone.success),
            StatusChip(l.galleryFailed, tone: StatusTone.alert),
          ],
        ),
      ],
    );
  }
}
