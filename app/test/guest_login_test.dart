import 'package:adda_er_ghor/auth/login_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  testWidgets('guest can leave sign-in without a phone number', (tester) async {
    bool? signedIn;
    await tester.pumpWidget(MaterialApp(
      home: Builder(
        builder: (context) => Scaffold(
          body: TextButton(
            onPressed: () async {
              signedIn = await Navigator.of(context).push<bool>(
                MaterialPageRoute(builder: (_) => const LoginScreen(bn: false)),
              );
            },
            child: const Text('Open sign-in'),
          ),
        ),
      ),
    ));

    await tester.tap(find.text('Open sign-in'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Continue as guest'));
    await tester.pumpAndSettle();

    expect(find.text('Open sign-in'), findsOneWidget);
    expect(signedIn, isFalse);
  });
}
