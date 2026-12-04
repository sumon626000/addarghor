import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../community/notice_bell.dart';
import '../music/music_player_view.dart';
import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../l10n/language_action.dart';
import 'shell_pages.dart';
import 'shell_routes.dart';
import 'shell_state.dart';

class ShellTabs extends StatelessWidget {
  const ShellTabs({
    required this.controller,
    required this.navigation,
    super.key,
  });

  final ShellController controller;
  final StatefulNavigationShell navigation;

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: controller,
    builder: (context, _) {
      final l = AppLocalizations.of(context)!;
      final current = ShellTab.values[navigation.currentIndex];
      final topProfile = controller.navStyle == NavStyle.fiveTabsProfileTop;
      final tabs = topProfile ? ShellTab.values.take(5) : ShellTab.values;
      return Scaffold(
        appBar: AppBar(
          title: Text(current == ShellTab.home ? l.appTitle : current.label(l)),
          actions: [
            LanguageAction(onChanged: controller.setLanguage),
            if (controller.fullFlag('shop_emoji') ||
                controller.fullFlag('paid_books_store'))
              IconButton(
                tooltip: l.fullStore,
                icon: const Icon(Icons.storefront_outlined),
                onPressed: () => context.push('/full-store'),
              ),
            if (controller.memberApi != null)
              NoticeBell(api: controller.memberApi!.client),
            if (topProfile)
              IconButton(
                tooltip: l.tabProfile,
                onPressed: () => navigation.goBranch(ShellTab.profile.index),
                icon: Icon(
                  current == ShellTab.profile
                      ? Icons.person
                      : Icons.person_outline,
                ),
              ),
          ],
        ),
        body: SafeArea(
          child: Column(
            children: [
              if (controller.connection == ShellConnection.offline)
                OfflineBanner(message: l.shellOffline),
              Expanded(child: navigation),
              if (controller.account?.id != null) const MusicMiniPlayer(),
            ],
          ),
        ),
        bottomNavigationBar: Material(
          color: Theme.of(context).colorScheme.surface,
          elevation: 2,
          child: SafeArea(
            top: false,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                for (final tab in tabs)
                  Expanded(
                    flex: tab == ShellTab.profile ? 12 : 10,
                    child: _TabButton(
                      tab: tab,
                      selected: tab == current,
                      onTap: () => navigation.goBranch(tab.index),
                    ),
                  ),
              ],
            ),
          ),
        ),
      );
    },
  );
}

class _TabButton extends StatelessWidget {
  const _TabButton({
    required this.tab,
    required this.selected,
    required this.onTap,
  });

  final ShellTab tab;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final label = tab.label(AppLocalizations.of(context)!);
    final scheme = Theme.of(context).colorScheme;
    final ink = selected ? scheme.primary : scheme.onSurfaceVariant;
    return Semantics(
      selected: selected,
      button: true,
      label: label,
      excludeSemantics: true,
      onTap: onTap,
      child: InkWell(
        onTap: onTap,
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: AppMetrics.navigation),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              SizedBox(
                height: AppSpace.xs,
                width: AppSpace.xl,
                child: selected
                    ? const ColoredBox(color: AppColors.orange)
                    : null,
              ),
              const SizedBox(height: AppSpace.xs),
              Icon(
                selected ? tab.selectedIcon : tab.icon,
                color: ink,
                size: AppSpace.xl,
              ),
              Padding(
                padding: const EdgeInsets.symmetric(vertical: AppSpace.xs),
                child: Text(
                  label,
                  key: ValueKey(tab.path),
                  style: AppType.small.copyWith(color: ink),
                  textAlign: TextAlign.center,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class TabLanding extends StatelessWidget {
  const TabLanding({required this.controller, required this.tab, super.key});

  final ShellController controller;
  final ShellTab tab;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return ListenableBuilder(
      listenable: controller,
      builder: (context, _) => ListView(
        key: PageStorageKey(tab.path),
        padding: AppSpace.padding,
        children: [
          if (tab == ShellTab.profile && controller.account != null)
            AppButton(
              label: l.authAccount,
              onPressed: () => context.go('/account'),
            ),
          if (tab == ShellTab.home) ...[
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const BrandMark(),
                  const SizedBox(height: AppSpace.md),
                  Text(
                    l.shellWelcome,
                    style: AppType.display.copyWith(color: AppColors.brown),
                  ),
                  Text(l.shellTagline),
                ],
              ),
            ),
            const SizedBox(height: AppSpace.lg),
          ],
          switch (controller.connection) {
            ShellConnection.checking => SkeletonList(
              label: l.checkingConnection,
            ),
            ShellConnection.failed => AppCard(
              child: ErrorRetry(
                message: controller.failure?.message(l) ?? l.serverUnavailable,
                retryLabel: l.retry,
                onRetry: controller.recheck,
              ),
            ),
            ShellConnection.online || ShellConnection.offline => AppCard(
              child: EmptyState(
                title: tab.label(l),
                message: tab.detail(l),
                icon: tab.icon,
              ),
            ),
          },
        ],
      ),
    );
  }
}
