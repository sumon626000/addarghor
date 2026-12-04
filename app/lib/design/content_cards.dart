import 'package:flutter/material.dart';
import 'app_theme.dart';
import 'controls.dart';
import 'states.dart';

class MiniPlayer extends StatelessWidget {
  const MiniPlayer({
    required this.title,
    required this.actionLabel,
    required this.playing,
    required this.onToggle,
    super.key,
  });

  final String title;
  final String actionLabel;
  final bool playing;
  final VoidCallback? onToggle;

  @override
  Widget build(BuildContext context) => AppCard(
    child: Row(
      children: [
        const Icon(Icons.music_note_outlined, color: AppColors.brown),
        const SizedBox(width: AppSpace.md),
        Expanded(child: Text(title, style: AppType.section)),
        IconButton(
          tooltip: actionLabel,
          onPressed: onToggle,
          icon: Icon(
            playing ? Icons.pause_circle_outline : Icons.play_circle_outline,
          ),
        ),
      ],
    ),
  );
}

class ReaderControls extends StatelessWidget {
  const ReaderControls({
    required this.pageLabel,
    required this.previousLabel,
    required this.nextLabel,
    this.onPrevious,
    this.onNext,
    super.key,
  });

  final String pageLabel;
  final String previousLabel;
  final String nextLabel;
  final VoidCallback? onPrevious;
  final VoidCallback? onNext;

  @override
  Widget build(BuildContext context) => AppCard(
    child: Row(
      children: [
        IconButton(
          tooltip: previousLabel,
          onPressed: onPrevious,
          icon: const Icon(Icons.chevron_left),
        ),
        Expanded(child: Text(pageLabel, textAlign: TextAlign.center)),
        IconButton(
          tooltip: nextLabel,
          onPressed: onNext,
          icon: const Icon(Icons.chevron_right),
        ),
      ],
    ),
  );
}

class MembershipCard extends StatelessWidget {
  const MembershipCard({
    required this.title,
    required this.detail,
    required this.status,
    this.action,
    super.key,
  });

  final String title;
  final String detail;
  final StatusChip status;
  final AppButton? action;

  @override
  Widget build(BuildContext context) => AppCard(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SectionHeader(title),
        Text(detail),
        const SizedBox(height: AppSpace.sm),
        status,
        if (action case final button?) ...[
          const SizedBox(height: AppSpace.md),
          button,
        ],
      ],
    ),
  );
}

class AddaCard extends StatelessWidget {
  const AddaCard({
    required this.title,
    required this.detail,
    this.action,
    this.status,
    super.key,
  });

  final String title;
  final String detail;
  final AppButton? action;
  final StatusChip? status;

  @override
  Widget build(BuildContext context) => AppCard(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Icon(Icons.event_outlined, color: AppColors.brown),
        const SizedBox(height: AppSpace.sm),
        SectionHeader(title),
        Text(detail),
        if (status case final badge?) ...[
          const SizedBox(height: AppSpace.sm),
          badge,
        ],
        if (action case final button?) ...[
          const SizedBox(height: AppSpace.md),
          button,
        ],
      ],
    ),
  );
}

class QrCard extends StatelessWidget {
  const QrCard({
    required this.title,
    required this.detail,
    required this.code,
    super.key,
  });

  final String title;
  final String detail;
  final Widget code;

  @override
  Widget build(BuildContext context) => AppCard(
    child: Column(
      children: [
        SectionHeader(title),
        const SizedBox(height: AppSpace.md),
        ColoredBox(
          color: AppColors.white,
          child: Padding(
            padding: const EdgeInsets.all(AppSpace.sm),
            child: SizedBox.square(dimension: AppMetrics.qr, child: code),
          ),
        ),
        const SizedBox(height: AppSpace.md),
        Text(detail, textAlign: TextAlign.center),
      ],
    ),
  );
}
