import 'package:flutter/material.dart';

import '../design/app_theme.dart';
import '../l10n/generated/app_localizations.dart';
import '../l10n/language_action.dart';
import '../shell/shell_state.dart';

class AccountScaffold extends StatelessWidget {
  const AccountScaffold({
    required this.controller,
    required this.title,
    required this.children,
    this.busy = false,
    super.key,
  });

  final ShellController controller;
  final String title;
  final List<Widget> children;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final strings = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(
        title: Text(strings.appTitle),
        actions: [LanguageAction(onChanged: controller.setLanguage)],
      ),
      body: SafeArea(
        child: ListView(
          padding: AppSpace.padding,
          children: [
            Text(title, style: Theme.of(context).textTheme.headlineSmall),
            if (busy) const LinearProgressIndicator(),
            for (final child in children) ...[
              const SizedBox(height: AppSpace.md),
              child,
            ],
          ],
        ),
      ),
    );
  }
}
