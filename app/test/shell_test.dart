import 'dart:async';

import 'package:addar_ghor/shell/shell_app.dart';
import 'package:addar_ghor/shell/shell_pages.dart';
import 'package:addar_ghor/shell/shell_state.dart';
import 'package:addar_ghor/shell/shell_tabs.dart';
import 'package:addar_ghor/design/states.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

class _MemoryPreferences implements ShellPreferences {
  _MemoryPreferences({StartupPreferences? initial, this.loadCompleter})
    : saved = initial ?? (locale: const Locale('bn'), onboarded: false);

  final Completer<StartupPreferences>? loadCompleter;
  StartupPreferences saved;

  @override
  Future<StartupPreferences> load() =>
      loadCompleter?.future ?? Future.value(saved);

  @override
  Future<void> save(StartupPreferences value) async {
    saved = value;
  }
}

ShellController _controller({
  required ShellPreferences preferences,
  Future<bool> Function()? probe,
  Stream<bool>? networkChanges,
  Future<bool> Function()? networkAvailable,
  MemberAccess access = MemberAccess.foundation,
  NavStyle navStyle = NavStyle.sixTabs,
}) => ShellController(
  preferences: preferences,
  probe: probe ?? () async => true,
  networkChanges: networkChanges ?? const Stream<bool>.empty(),
  networkAvailable: networkAvailable,
  access: access,
  navStyle: navStyle,
);

Future<void> _advance(WidgetTester tester) async {
  for (var frame = 0; frame < 5; frame++) {
    await tester.pump(const Duration(milliseconds: 100));
  }
}

void main() {
  testWidgets(
    'shows splash, completes language and onboarding, then opens tabs',
    (tester) async {
      final load = Completer<StartupPreferences>();
      final preferences = _MemoryPreferences(loadCompleter: load);
      final controller = _controller(preferences: preferences);
      await tester.pumpWidget(ShellApp(controller: controller));
      await tester.pump();
      expect(find.byType(ShellSplash), findsOneWidget);

      load.complete((locale: const Locale('bn'), onboarded: false));
      await _advance(tester);
      expect(find.text('ভাষা বেছে নিন'), findsOneWidget);
      await tester.tap(find.text('English'));
      await tester.pump();
      await tester.tap(find.text('Continue'));
      await _advance(tester);
      expect(find.text('Make time for conversation'), findsOneWidget);

      await tester.tap(find.text('Next'));
      await _advance(tester);
      expect(find.text('Read and listen'), findsOneWidget);
      await tester.tap(find.text('Next'));
      await _advance(tester);
      expect(find.text('Meet at an adda'), findsOneWidget);
      await tester.tap(find.text('Open Addar Ghor'));
      await _advance(tester);

      expect(find.byType(ShellTabs), findsOneWidget);
      for (final path in [
        '/home',
        '/groups',
        '/chat',
        '/books',
        '/music',
        '/profile',
      ]) {
        expect(find.byKey(ValueKey(path)), findsOneWidget);
      }
      expect(preferences.saved.locale, const Locale('en'));
      expect(preferences.saved.onboarded, isTrue);
    },
  );

  testWidgets('route guard preserves the intended tab after sign-in', (
    tester,
  ) async {
    final controller = _controller(
      preferences: _MemoryPreferences(
        initial: (locale: const Locale('en'), onboarded: true),
      ),
      access: MemberAccess.signedOut,
    );
    await tester.pumpWidget(
      ShellApp(controller: controller, initialLocation: '/chat'),
    );
    await tester.pumpAndSettle();
    expect(find.text('Sign in required'), findsOneWidget);

    controller.setAccess(MemberAccess.foundation);
    await tester.pumpAndSettle();
    expect(find.text('There are no conversations to show.'), findsOneWidget);
  });

  testWidgets('membership guard preserves the intended tab', (tester) async {
    final controller = _controller(
      preferences: _MemoryPreferences(
        initial: (locale: const Locale('en'), onboarded: true),
      ),
      access: MemberAccess.membershipRequired,
    );
    await tester.pumpWidget(
      ShellApp(controller: controller, initialLocation: '/books'),
    );
    await tester.pumpAndSettle();
    expect(find.text('Membership required'), findsOneWidget);

    controller.setAccess(MemberAccess.member);
    await tester.pumpAndSettle();
    expect(find.text('There are no books to show.'), findsOneWidget);
  });

  testWidgets('shows checking, error and empty states with retry', (
    tester,
  ) async {
    final pendingProbe = Completer<bool>();
    var attempts = 0;
    final controller = _controller(
      preferences: _MemoryPreferences(
        initial: (locale: const Locale('en'), onboarded: true),
      ),
      probe: () => ++attempts == 1 ? pendingProbe.future : Future.value(true),
    );
    await tester.pumpWidget(
      ShellApp(controller: controller, initialLocation: '/home'),
    );
    await tester.pump();
    await tester.pump();
    expect(find.byType(SkeletonList), findsOneWidget);

    pendingProbe.complete(false);
    await tester.pumpAndSettle();
    expect(find.text('Could not connect to the server.'), findsOneWidget);
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle();
    expect(find.text('There are no adda updates to show.'), findsOneWidget);
  });

  testWidgets('shows offline status and the five-tab profile action', (
    tester,
  ) async {
    final changes = StreamController<bool>.broadcast();
    var online = false;
    final controller = _controller(
      preferences: _MemoryPreferences(
        initial: (locale: const Locale('en'), onboarded: true),
      ),
      networkChanges: changes.stream,
      networkAvailable: () async => online,
      navStyle: NavStyle.fiveTabsProfileTop,
    );
    await tester.pumpWidget(
      ShellApp(controller: controller, initialLocation: '/home'),
    );
    await tester.pumpAndSettle();

    expect(find.text('You’re offline.'), findsOneWidget);
    expect(find.byTooltip('Profile'), findsOneWidget);
    expect(find.text('Profile'), findsNothing);

    online = true;
    changes.add(true);
    await tester.pumpAndSettle();
    expect(find.text('You’re offline.'), findsNothing);
    expect(find.byKey(const ValueKey('/home')), findsOneWidget);
    expect(find.text('Group'), findsOneWidget);
    expect(find.text('Chat'), findsOneWidget);
    expect(find.text('Books'), findsOneWidget);
    expect(find.text('Music'), findsOneWidget);

    await tester.tap(find.byTooltip('Profile'));
    await tester.pumpAndSettle();
    expect(find.text('There are no profile details to show.'), findsOneWidget);
    await tester.pumpWidget(const SizedBox.shrink());
    await changes.close();
  });
}
