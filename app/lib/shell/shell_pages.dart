import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';

import '../design/app_theme.dart';
import '../design/controls.dart';
import '../design/states.dart';
import '../l10n/generated/app_localizations.dart';
import '../l10n/language_action.dart';
import 'shell_state.dart';

class ShellSplash extends StatelessWidget {
  const ShellSplash({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      backgroundColor: AppColors.cream,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const BrandMark(),
            const SizedBox(height: AppSpace.lg),
            Text(
              l.appTitle,
              style: AppType.display.copyWith(color: AppColors.brown),
            ),
            const SizedBox(height: AppSpace.lg),
            CircularProgressIndicator(semanticsLabel: l.shellStarting),
          ],
        ),
      ),
    );
  }
}

class BrandMark extends StatelessWidget {
  const BrandMark({super.key});

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: BorderRadius.circular(AppMetrics.cardRadius),
    child: Image.asset(
      'assets/brand/mark.jpg',
      width: AppMetrics.avatarProfile,
      height: AppMetrics.avatarProfile,
      excludeFromSemantics: true,
    ),
  );
}

class LanguageSetup extends StatelessWidget {
  const LanguageSetup(this.controller, {super.key});

  final ShellController controller;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.appTitle)),
      body: SafeArea(
        child: ListView(
          padding: AppSpace.padding,
          children: [
            const Align(alignment: Alignment.centerLeft, child: BrandMark()),
            const SizedBox(height: AppSpace.xl),
            Text(
              l.shellLanguageTitle,
              style: AppType.display.copyWith(color: AppColors.brown),
            ),
            const SizedBox(height: AppSpace.sm),
            Text(l.shellLanguageDetail),
            const SizedBox(height: AppSpace.xl),
            RadioGroup<String>(
              groupValue: controller.locale.languageCode,
              onChanged: (language) {
                if (language != null) controller.setLanguage(Locale(language));
              },
              child: AppCard(
                child: Column(
                  children: [
                    RadioListTile(value: 'bn', title: Text(l.shellBangla)),
                    RadioListTile(value: 'en', title: Text(l.shellEnglish)),
                  ],
                ),
              ),
            ),
            const SizedBox(height: AppSpace.xl),
            AppButton(
              label: l.shellContinue,
              onPressed: () => _openOnboarding(context, '/intro'),
            ),
          ],
        ),
      ),
    );
  }
}

class IntroPages extends StatefulWidget {
  const IntroPages(this.controller, {super.key});

  final ShellController controller;

  @override
  State<IntroPages> createState() => _IntroPagesState();
}

class _IntroPagesState extends State<IntroPages> {
  int _page = 0;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    final steps = [
      (Icons.forum_outlined, l.introCommunityTitle, l.introCommunityDetail),
      (Icons.menu_book_outlined, l.introLibraryTitle, l.introLibraryDetail),
      (Icons.event_outlined, l.introAddaTitle, l.introAddaDetail),
    ];
    final (icon, title, detail) = steps[_page];
    final isLast = _page == steps.length - 1;
    return Scaffold(
      appBar: AppBar(
        title: Text(l.appTitle),
        leading: BackButton(
          onPressed: () {
            if (_page == 0) {
              _openOnboarding(context, '/language');
            } else {
              setState(() => _page--);
            }
          },
        ),
      ),
      body: SafeArea(
        child: ListView(
          padding: AppSpace.padding,
          children: [
            const SizedBox(height: AppSpace.lg),
            AppCard(
              child: Padding(
                padding: const EdgeInsets.symmetric(vertical: AppSpace.xl),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(
                      icon,
                      color: AppColors.brown,
                      size: AppMetrics.avatarLarge,
                    ),
                    const SizedBox(height: AppSpace.xl),
                    Text(
                      title,
                      style: AppType.display.copyWith(color: AppColors.brown),
                    ),
                    const SizedBox(height: AppSpace.sm),
                    Text(detail),
                  ],
                ),
              ),
            ),
            const SizedBox(height: AppSpace.xl),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var index = 0; index < steps.length; index++)
                  Padding(
                    padding: const EdgeInsets.all(AppSpace.xs),
                    child: DecoratedBox(
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: index == _page
                            ? AppColors.brown
                            : AppColors.border,
                      ),
                      child: const SizedBox.square(dimension: AppSpace.sm),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: AppSpace.lg),
            AppButton(
              label: isLast ? l.shellStart : l.shellNext,
              onPressed: isLast
                  ? widget.controller.finishOnboarding
                  : () => setState(() => _page++),
            ),
          ],
        ),
      ),
    );
  }
}

class AccessScreen extends StatelessWidget {
  const AccessScreen({
    required this.controller,
    this.membership = false,
    super.key,
  });

  final ShellController controller;
  final bool membership;

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(
        title: Text(l.appTitle),
        actions: [LanguageAction(onChanged: controller.setLanguage)],
      ),
      body: SafeArea(
        child: ListView(
          padding: AppSpace.padding,
          children: [
            if (membership && controller.account != null)
              AppButton(
                label: l.authAccount,
                onPressed: () => context.go('/account'),
              ),
            AppCard(
              child: EmptyState(
                title: membership ? l.shellMembershipTitle : l.shellSignInTitle,
                message: membership
                    ? l.shellMembershipDetail
                    : l.shellSignInDetail,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class RouteIssue extends StatelessWidget {
  const RouteIssue({super.key});

  @override
  Widget build(BuildContext context) {
    final l = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l.appTitle)),
      body: Padding(
        padding: AppSpace.padding,
        child: ErrorRetry(
          message: l.apiNotFound,
          retryLabel: l.tabHome,
          onRetry: () => context.go('/home'),
        ),
      ),
    );
  }
}

void _openOnboarding(BuildContext context, String path) {
  final to = GoRouterState.of(context).uri.queryParameters['to'];
  context.go(
    Uri(path: path, queryParameters: to == null ? null : {'to': to}).toString(),
  );
}
