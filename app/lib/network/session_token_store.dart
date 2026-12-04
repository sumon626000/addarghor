import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'session_tokens.dart';

abstract interface class SessionTokenStore {
  Future<SessionTokens?> read();
  Future<void> write(SessionTokens? tokens);
}

class SecureSessionTokenStore implements SessionTokenStore {
  SecureSessionTokenStore({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  static const _key = 'addar.session.tokens.v1';

  final FlutterSecureStorage _storage;

  @override
  Future<SessionTokens?> read() async {
    final raw = await _storage.read(key: _key);
    if (raw == null) return null;

    final Object? decoded;
    try {
      decoded = jsonDecode(raw);
    } on FormatException {
      await _storage.delete(key: _key);
      return null;
    }

    if (decoded is! Map ||
        decoded['access_token'] is! String ||
        decoded['refresh_token'] is! String ||
        (decoded['access_token'] as String).isEmpty ||
        (decoded['refresh_token'] as String).isEmpty) {
      await _storage.delete(key: _key);
      return null;
    }
    return SessionTokens(
      accessToken: decoded['access_token'] as String,
      refreshToken: decoded['refresh_token'] as String,
    );
  }

  @override
  Future<void> write(SessionTokens? tokens) async {
    if (tokens == null) {
      await _storage.delete(key: _key);
      return;
    }
    if (tokens.accessToken.isEmpty || tokens.refreshToken.isEmpty) {
      throw ArgumentError('Session tokens must not be empty.');
    }
    await _storage.write(
      key: _key,
      value: jsonEncode({
        'access_token': tokens.accessToken,
        'refresh_token': tokens.refreshToken,
      }),
    );
  }
}
