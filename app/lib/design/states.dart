import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'controls.dart';

class SkeletonList extends StatefulWidget {
  const SkeletonList({required this.label, this.count = 3, super.key});

  final String label;
  final int count;

  @override
  State<SkeletonList> createState() => _SkeletonListState();
}

class _SkeletonListState extends State<SkeletonList>
    with SingleTickerProviderStateMixin {
  late final AnimationController _animation = AnimationController(
    vsync: this,
    duration: AppMetrics.motion * 5,
  );

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (MediaQuery.disableAnimationsOf(context) ||
        MediaQuery.accessibleNavigationOf(context)) {
      _animation.stop();
    } else if (!_animation.isAnimating) {
      _animation.repeat();
    }
  }

  @override
  void dispose() {
    _animation.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Semantics(
    container: true,
    label: widget.label,
    liveRegion: true,
    child: AnimatedBuilder(
      animation: _animation,
      builder: (context, _) => Column(
        children: [
          for (var index = 0; index < widget.count; index++)
            Padding(
              padding: const EdgeInsets.only(bottom: AppSpace.sm),
              child: Container(
                height: AppMetrics.button,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(AppMetrics.cardRadius),
                  gradient: LinearGradient(
                    begin: Alignment(-2 + 4 * _animation.value, 0),
                    end: Alignment(-1 + 4 * _animation.value, 0),
                    colors: const [
                      AppColors.skeleton,
                      AppColors.background,
                      AppColors.skeleton,
                    ],
                  ),
                ),
              ),
            ),
        ],
      ),
    ),
  );
}

class EmptyState extends StatelessWidget {
  const EmptyState({
    required this.title,
    required this.message,
    this.icon = Icons.coffee_outlined,
    super.key,
  });

  final String title;
  final String message;
  final IconData icon;

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: AppSpace.padding,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          ExcludeSemantics(
            child: Icon(
              icon,
              size: AppMetrics.avatarLarge,
              color: AppColors.brown,
            ),
          ),
          const SizedBox(height: AppSpace.md),
          Text(title, style: AppType.section, textAlign: TextAlign.center),
          Text(message, textAlign: TextAlign.center),
        ],
      ),
    ),
  );
}

class ErrorRetry extends StatelessWidget {
  const ErrorRetry({
    required this.message,
    required this.retryLabel,
    required this.onRetry,
    super.key,
  });

  final String message;
  final String retryLabel;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Column(
    mainAxisSize: MainAxisSize.min,
    children: [
      Text(message, textAlign: TextAlign.center),
      const SizedBox(height: AppSpace.sm),
      AppButton(
        label: retryLabel,
        action: AppAction.secondary,
        onPressed: onRetry,
      ),
    ],
  );
}

class OfflineBanner extends StatelessWidget {
  const OfflineBanner({required this.message, super.key});

  final String message;

  @override
  Widget build(BuildContext context) => Semantics(
    liveRegion: true,
    child: ColoredBox(
      color: AppColors.ownMessage,
      child: Padding(
        padding: AppSpace.padding,
        child: Row(
          children: [
            const Icon(Icons.wifi_off, color: AppColors.brown),
            const SizedBox(width: AppSpace.sm),
            Expanded(child: Text(message)),
          ],
        ),
      ),
    ),
  );
}

class ListTileRow extends StatelessWidget {
  const ListTileRow({
    required this.title,
    this.subtitle,
    this.leading,
    this.onTap,
    super.key,
  });

  final String title;
  final String? subtitle;
  final Widget? leading;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => ListTile(
    leading: leading,
    title: Text(title),
    subtitle: subtitle == null ? null : Text(subtitle!),
    trailing: onTap == null ? null : const Icon(Icons.chevron_right),
    onTap: onTap,
    minTileHeight: AppMetrics.touch,
  );
}

class SectionHeader extends StatelessWidget {
  const SectionHeader(this.title, {super.key});

  final String title;

  @override
  Widget build(BuildContext context) => Semantics(
    header: true,
    child: Text(title, style: AppType.section.copyWith(color: AppColors.brown)),
  );
}

class PriceTag extends StatelessWidget {
  const PriceTag(this.formattedPrice, {super.key});

  final String formattedPrice;

  @override
  Widget build(BuildContext context) => Text(
    formattedPrice,
    style: AppType.section.copyWith(color: AppColors.brown),
  );
}

enum StatusTone { neutral, success, alert }

class StatusChip extends StatelessWidget {
  const StatusChip(this.label, {this.tone = StatusTone.neutral, super.key});

  final String label;
  final StatusTone tone;

  @override
  Widget build(BuildContext context) {
    final (surface, ink, icon) = switch (tone) {
      StatusTone.neutral => (AppColors.cream, AppColors.brown, Icons.schedule),
      StatusTone.success => (
        AppColors.successSurface,
        AppColors.successInk,
        Icons.check_circle_outline,
      ),
      StatusTone.alert => (
        AppColors.ownMessage,
        AppColors.red,
        Icons.error_outline,
      ),
    };
    return DecoratedBox(
      decoration: BoxDecoration(
        color: surface,
        borderRadius: BorderRadius.circular(AppMetrics.controlRadius),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppSpace.sm,
          vertical: AppSpace.xs,
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: ink, size: AppSpace.lg),
            const SizedBox(width: AppSpace.xs),
            Flexible(
              child: Text(label, style: AppType.small.copyWith(color: ink)),
            ),
          ],
        ),
      ),
    );
  }
}
