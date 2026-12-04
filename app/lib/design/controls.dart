import 'package:flutter/material.dart';

import 'app_theme.dart';

enum AppAction { primary, secondary, destructive }

class AppButton extends StatelessWidget {
  const AppButton({
    required this.label,
    required this.onPressed,
    this.action = AppAction.primary,
    super.key,
  });

  final String label;
  final VoidCallback? onPressed;
  final AppAction action;

  @override
  Widget build(BuildContext context) {
    final shape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(AppMetrics.controlRadius),
    );
    const minimumSize = Size(AppMetrics.touch, AppMetrics.button);
    final isDestructive = action == AppAction.destructive;
    final content = Text(label, textAlign: TextAlign.center);
    if (action == AppAction.secondary) {
      return OutlinedButton(
        onPressed: onPressed,
        style: OutlinedButton.styleFrom(shape: shape, minimumSize: minimumSize),
        child: content,
      );
    }
    return FilledButton(
      onPressed: onPressed,
      style: FilledButton.styleFrom(
        shape: shape,
        minimumSize: minimumSize,
        backgroundColor: isDestructive ? AppColors.red : AppColors.orange,
        foregroundColor: isDestructive ? AppColors.white : AppColors.onOrange,
        disabledBackgroundColor: AppColors.disabled,
        disabledForegroundColor: AppColors.ink,
      ),
      child: content,
    );
  }
}

class AppTextField extends StatelessWidget {
  const AppTextField({
    required this.label,
    this.controller,
    this.error,
    this.keyboardType,
    this.enabled = true,
    this.onChanged,
    super.key,
  });

  final String label;
  final TextEditingController? controller;
  final String? error;
  final TextInputType? keyboardType;
  final bool enabled;
  final ValueChanged<String>? onChanged;

  @override
  Widget build(BuildContext context) => ConstrainedBox(
    constraints: const BoxConstraints(minHeight: AppMetrics.button),
    child: TextField(
      controller: controller,
      enabled: enabled,
      keyboardType: keyboardType,
      onChanged: onChanged,
      decoration: InputDecoration(
        labelText: label,
        errorText: error,
        errorMaxLines: 3,
      ),
    ),
  );
}

class AppCard extends StatelessWidget {
  const AppCard({required this.child, this.onTap, super.key});

  final Widget child;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => Card(
    margin: EdgeInsets.zero,
    elevation: 0,
    color: Theme.of(context).colorScheme.surfaceContainerLow,
    clipBehavior: Clip.antiAlias,
    shape: RoundedRectangleBorder(
      side: const BorderSide(color: AppColors.border),
      borderRadius: BorderRadius.circular(AppMetrics.cardRadius),
    ),
    child: InkWell(
      onTap: onTap,
      child: Padding(padding: AppSpace.padding, child: child),
    ),
  );
}

class AppAvatar extends StatelessWidget {
  const AppAvatar({
    required this.name,
    this.diameter = AppMetrics.avatarStandard,
    super.key,
  });

  final String name;
  final double diameter;

  @override
  Widget build(BuildContext context) {
    final initial = name.trim().characters.firstOrNull ?? '?';
    return Semantics(
      label: name,
      excludeSemantics: true,
      child: CircleAvatar(
        radius: diameter / 2,
        backgroundColor: AppColors.brown,
        foregroundColor: AppColors.cream,
        child: Padding(
          padding: const EdgeInsets.all(AppSpace.xs),
          child: FittedBox(child: Text(initial, style: AppType.section)),
        ),
      ),
    );
  }
}

class AppChip extends StatelessWidget {
  const AppChip({
    required this.label,
    required this.selected,
    required this.onSelected,
    super.key,
  });

  final String label;
  final bool selected;
  final ValueChanged<bool>? onSelected;

  @override
  Widget build(BuildContext context) => FilterChip(
    label: Text(label),
    selected: selected,
    onSelected: onSelected,
    selectedColor: AppColors.ownMessage,
    materialTapTargetSize: MaterialTapTargetSize.padded,
    visualDensity: const VisualDensity(vertical: 1),
  );
}

class AppBadge extends StatelessWidget {
  const AppBadge({required this.label, super.key});

  final String label;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      color: AppColors.brown,
      borderRadius: BorderRadius.circular(AppMetrics.controlRadius),
    ),
    child: Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpace.sm,
        vertical: AppSpace.xs,
      ),
      child: Text(label, style: AppType.small.copyWith(color: AppColors.cream)),
    ),
  );
}

abstract final class AppSnack {
  static void show(BuildContext context, String message, {bool error = false}) {
    final messenger = ScaffoldMessenger.of(context);
    messenger
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          backgroundColor: error ? AppColors.red : AppColors.successInk,
          content: Text(
            message,
            style: AppType.body.copyWith(color: AppColors.white),
          ),
        ),
      );
  }
}

class AppDialog extends StatelessWidget {
  const AppDialog({
    required this.title,
    required this.message,
    required this.cancel,
    required this.confirm,
    this.destructive = false,
    super.key,
  });

  final String title;
  final String message;
  final String cancel;
  final String confirm;
  final bool destructive;

  @override
  Widget build(BuildContext context) => AlertDialog(
    title: Text(title),
    content: Text(message),
    scrollable: true,
    actionsOverflowButtonSpacing: AppSpace.sm,
    actions: [
      AppButton(
        label: cancel,
        action: AppAction.secondary,
        onPressed: () => Navigator.pop(context, false),
      ),
      AppButton(
        label: confirm,
        action: destructive ? AppAction.destructive : AppAction.primary,
        onPressed: () => Navigator.pop(context, true),
      ),
    ],
  );
}

abstract final class AppSheet {
  static Future<T?> show<T>(
    BuildContext context, {
    required WidgetBuilder builder,
  }) => showModalBottomSheet<T>(
    context: context,
    useSafeArea: true,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (context) => SafeArea(
      top: false,
      child: SingleChildScrollView(
        padding: AppSpace.padding,
        child: builder(context),
      ),
    ),
  );
}
