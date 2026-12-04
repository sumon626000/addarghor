import 'dart:math';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../network/api_client.dart';
import '../network/session_tokens.dart';

typedef OtpChallenge = ({String id, int resendAfter});

class MemberAccount {
  const MemberAccount({
    required this.complete,
    required this.membershipRequired,
    required this.singleDevice,
    required this.status,
    required this.name,
    this.reason,
    this.id,
    this.textSize = 100,
    this.policyConsentRequired = false,
  });

  factory MemberAccount.fromJson(Map data) => MemberAccount(
    complete: data['profile_complete'] == true,
    membershipRequired: data['membership_required'] != false,
    singleDevice: data['single_device'] != false,
    status: data['status'] as String? ?? 'restricted',
    reason: data['reason'] as String?,
    name: data['name'] as String? ?? '',
    id: data['id'] as int?,
    textSize: data['text_size'] as int? ?? 100,
    policyConsentRequired: data['policy_consent_required'] == true,
  );

  final bool complete;
  final bool membershipRequired;
  final bool singleDevice;
  final String status;
  final String name;
  final String? reason;
  final int? id;
  final int textSize;
  final bool policyConsentRequired;
}

class MemberApi {
  MemberApi(this.client, {this.localOtp = false});

  final ApiClient client;
  final bool localOtp;
  static const _root = '/api/v1';
  static const _offlineKey = 'addar.offline.account.v1';
  static const _secure = FlutterSecureStorage();
  late final Future<String> _device = _loadDevice();

  Future<String> _loadDevice() async {
    final prefs = SharedPreferencesAsync();
    const key = 'addar.device.v1';
    final saved = await prefs.getString(key);
    if (saved != null) return saved;
    final random = Random.secure();
    String hex(int size) =>
        List.generate(size, (_) => random.nextInt(16).toRadixString(16)).join();
    final id =
        '${hex(8)}-${hex(4)}-4${hex(3)}-${['8', '9', 'a', 'b'][random.nextInt(4)]}${hex(3)}-${hex(12)}';
    await prefs.setString(key, id);
    return id;
  }

  Future<OtpChallenge> requestOtp(String phone, String locale) async {
    final data = await client.send(
      'POST',
      '$_root/auth/otp/request',
      body: {'phone': phone, 'locale': locale, 'device_id': await _device},
    );
    return (
      id: data['challenge_id'] as String,
      resendAfter: data['resend_after'] as int,
    );
  }

  Future<String> readLocalOtp(String challengeId) async {
    if (!localOtp) throw StateError('Local OTP is disabled.');
    final data = await client.get(
      '$_root/dev/otp?challenge_id=$challengeId&device_id=${await _device}',
    );
    return data['code'] as String;
  }

  Future<MemberAccount> verifyOtp(
    String challenge,
    String code,
    String locale,
  ) async {
    final data = await client.send(
      'POST',
      '$_root/auth/otp/verify',
      body: {
        'challenge_id': challenge,
        'device_id': await _device,
        'code': code,
        'locale': locale,
      },
    );
    final account = MemberAccount.fromJson(data['account'] as Map);
    await client.saveSession(
      SessionTokens(
        accessToken: data['access_token'] as String,
        refreshToken: data['refresh_token'] as String,
      ),
    );
    await _rememberOffline(account);
    return account;
  }

  Future<MemberAccount?> restore() async {
    if (!await client.hasSession()) return null;
    final account = MemberAccount.fromJson(
      await client.get('$_root/me', authenticated: true),
    );
    await _rememberOffline(account);
    return account;
  }

  Future<Map<String, dynamic>> startEmail(
    String path,
    String email,
    String locale, {
    String? password,
    bool authenticated = false,
  }) async {
    return client.send(
      'POST',
      '$_root/auth/email/$path',
      authenticated: authenticated,
      body: {
        'email': email,
        'locale': locale,
        'device_id': await _device,
        'password': ?password,
      },
    );
  }

  Future<MemberAccount?> finishEmail(
    String path,
    String challenge,
    String code, {
    String? password,
    bool authenticated = false,
  }) async {
    final result = await client.send(
      'POST',
      '$_root/auth/email/$path',
      authenticated: authenticated,
      body: {
        'challenge_id': challenge,
        'code': code,
        'device_id': await _device,
        'password': ?password,
      },
    );
    if (path != 'verify') return null;
    final account = MemberAccount.fromJson(result['account'] as Map);
    await client.saveSession(
      SessionTokens(
        accessToken: result['access_token'] as String,
        refreshToken: result['refresh_token'] as String,
      ),
    );
    await _rememberOffline(account);
    return account;
  }

  Future<int?> offlineReaderMember() async {
    try {
      if (!await client.hasSession()) return null;
      return int.tryParse(await _secure.read(key: _offlineKey) ?? '');
    } on Exception {
      return null;
    }
  }

  Future<void> _rememberOffline(MemberAccount? account) async {
    try {
      final id = account?.id;
      if (id == null ||
          account?.status != 'active' ||
          account?.complete != true) {
        await _secure.delete(key: _offlineKey);
      } else {
        await _secure.write(key: _offlineKey, value: '$id');
      }
    } on Exception {
      // Offline reading is optional when device storage is unavailable.
    }
  }

  Future<bool> nicknameAvailable(String nickname) async {
    final data = await client.get(
      '$_root/auth/nickname?nickname=${Uri.encodeQueryComponent(nickname)}',
      authenticated: true,
    );
    return data['available'] == true;
  }

  Future<MemberAccount> createProfile(Map<String, Object?> profile) async {
    return MemberAccount.fromJson(
      await _change('POST', '$_root/auth/profile', body: profile),
    );
  }

  Future<Map<String, dynamic>> export() =>
      client.get('$_root/me/export', authenticated: true);

  Future<List<Map>> devices() async {
    final result = await client.get('$_root/auth/devices', authenticated: true);
    return (result['devices'] as List).cast<Map>();
  }

  Future<void> revoke(String id) async {
    await _change('DELETE', '$_root/auth/devices/${Uri.encodeComponent(id)}');
  }

  Future<void> logout() async {
    await _change('POST', '$_root/auth/logout');
    await client.saveSession(null);
    await _rememberOffline(null);
  }

  Future<void> delete() async {
    await _change('DELETE', '$_root/me', body: {'confirmation': 'DELETE'});
    await client.saveSession(null);
    await _rememberOffline(null);
  }

  Future<Map<String, dynamic>> _change(
    String method,
    String path, {
    Map<String, Object?>? body,
  }) async {
    // Refresh on a safe read before an authenticated mutation.
    await client.get('$_root/me', authenticated: true);
    return client.send(method, path, body: body, authenticated: true);
  }
}
