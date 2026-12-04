import 'package:addar_ghor/main.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('reports connection in the default locale', (tester) async {
    await tester.pumpWidget(AddarGhor(checkHealth: () async => true));
    await tester.pumpAndSettle();
    expect(find.text('সার্ভারের সঙ্গে সংযোগ হয়েছে'), findsOneWidget);
  });

  testWidgets('changes the health screen language without restarting', (
    tester,
  ) async {
    await tester.pumpWidget(AddarGhor(checkHealth: () async => true));
    await tester.pumpAndSettle();
    expect(find.text('সার্ভারের সঙ্গে সংযোগ হয়েছে'), findsOneWidget);

    await tester.tap(find.text('English'));
    await tester.pumpAndSettle();
    expect(find.text('Server connected'), findsOneWidget);

    await tester.tap(find.text('বাংলা'));
    await tester.pumpAndSettle();
    expect(find.text('সার্ভারের সঙ্গে সংযোগ হয়েছে'), findsOneWidget);
  });

  testWidgets('retries a failed health check', (tester) async {
    var attempts = 0;
    await tester.pumpWidget(
      AddarGhor(
        checkHealth: () async => ++attempts > 1,
        locale: const Locale('en'),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Could not connect to the server.'), findsOneWidget);
    await tester.tap(find.text('Try again'));
    await tester.pumpAndSettle();
    expect(find.text('Server connected'), findsOneWidget);
  });
}
