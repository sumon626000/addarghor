import 'package:addar_ghor/account/member_api.dart';
import 'package:addar_ghor/network/api_client.dart';
import 'package:addar_ghor/shell/shell_app.dart';
import 'package:addar_ghor/shell/shell_state.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

class _Preferences implements ShellPreferences {
  @override
  Future<StartupPreferences> load() async =>
      (locale: const Locale('en'), onboarded: true);

  @override
  Future<void> save(StartupPreferences value) async {}
}

class _LocalAccountFixture extends MemberApi {
  _LocalAccountFixture() : super(ApiClient('https://example.test'));

  String? submittedPhone;
  String? submittedCode;

  @override
  Future<MemberAccount?> restore() async => null;

  @override
  Future<OtpChallenge> requestOtp(String phone, String locale) async {
    submittedPhone = phone;
    return (id: 'challenge', resendAfter: 60);
  }

  @override
  Future<MemberAccount> verifyOtp(
    String challenge,
    String code,
    String locale,
  ) async {
    submittedCode = code;
    return const MemberAccount(
      complete: false,
      membershipRequired: true,
      singleDevice: true,
      status: 'active',
      name: '',
    );
  }
}

void main() {
  testWidgets('phone OTP leads to the bilingual first profile at 360 dp', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 780);
    tester.view.devicePixelRatio = 1;
    tester.platformDispatcher.textScaleFactorTestValue = 1.3;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
    final api = _LocalAccountFixture();
    final controller = ShellController(
      preferences: _Preferences(),
      probe: () async => true,
      networkChanges: const Stream<bool>.empty(),
      access: MemberAccess.signedOut,
      memberApi: api,
    );

    await tester.pumpWidget(ShellApp(controller: controller));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), '01900004711');
    await tester.tap(find.text('Send verification code'));
    await tester.pumpAndSettle();
    expect(api.submittedPhone, '01900004711');
    expect(find.text('Resend code (60)'), findsOneWidget);

    await tester.enterText(find.byType(TextField), '123456');
    await tester.tap(find.text('Verify code'));
    await tester.pumpAndSettle();
    expect(api.submittedCode, '123456');
    expect(find.text('Create your profile'), findsOneWidget);

    await tester.tap(find.text('বাংলা'));
    await tester.pumpAndSettle();
    expect(find.text('আপনার প্রোফাইল তৈরি করুন'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });

  testWidgets(
    'restricted account can open self-service but protected tabs stay gated',
    (tester) async {
      final api = _LocalAccountFixture();
      final controller = ShellController(
        preferences: _Preferences(),
        probe: () async => true,
        networkChanges: const Stream<bool>.empty(),
        access: MemberAccess.signedOut,
        memberApi: api,
      );
      await tester.pumpWidget(
        ShellApp(controller: controller, initialLocation: '/chat'),
      );
      await tester.pumpAndSettle();
      controller.updateAccount(
        const MemberAccount(
          complete: true,
          membershipRequired: true,
          singleDevice: true,
          status: 'suspended',
          name: 'Test member',
          reason: 'Account review',
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Your account is suspended'), findsOneWidget);
      expect(find.text('Account review'), findsOneWidget);
      expect(find.text('Copy my data as JSON'), findsOneWidget);
      expect(find.text('There are no conversations to show.'), findsNothing);
    },
  );
}
