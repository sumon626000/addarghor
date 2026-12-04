import 'dart:typed_data';

import 'package:dio/dio.dart';

import '../l10n/api_error_text.dart';
import 'session_interceptor.dart';
import 'session_token_store.dart';
import 'session_tokens.dart';

typedef RetryWait = Future<void> Function(Duration duration);

class ApiClient {
  ApiClient(
    String baseUrl, {
    ApiSession? session,
    SessionTokenStore? tokenStore,
    RotatingTokenRefresh? refreshSession,
    HttpClientAdapter? adapter,
    RetryWait? retryWait,
  }) : _retryWait = retryWait ?? _defaultRetryWait {
    _dio = Dio(
      BaseOptions(
        baseUrl: baseUrl,
        connectTimeout: const Duration(seconds: 5),
        receiveTimeout: const Duration(seconds: 5),
        followRedirects: false,
        headers: {'Accept': 'application/json', 'Accept-Encoding': 'gzip'},
      ),
    );
    _session =
        session ??
        ApiSession(
          tokenStore: tokenStore ?? SecureSessionTokenStore(),
          refresh: refreshSession ?? _refreshSession,
        );
    if (adapter != null) _dio.httpClientAdapter = adapter;
    _dio.interceptors.add(SessionInterceptor(_dio, _session));
  }

  late final Dio _dio;
  late final ApiSession _session;
  final RetryWait _retryWait;

  static const _maxRetries = 2;

  static Future<void> _defaultRetryWait(Duration duration) =>
      Future<void>.delayed(duration);

  String get origin => Uri.parse(_dio.options.baseUrl).origin;

  Future<void> saveSession(SessionTokens? tokens) => _session.replace(tokens);

  Future<bool> hasSession() async {
    await _session.ensureLoaded();
    return _session.accessToken != null;
  }

  Future<Uint8List> libraryPage(int edition, int page, String ticket) async {
    await _session.ensureLoaded();
    try {
      final response = await _dio.get<List<int>>(
        '/api/v1/library/editions/$edition/pages/$page',
        options: Options(
          responseType: ResponseType.bytes,
          headers: {'Accept': 'image/jpeg', 'X-Library-Ticket': ticket},
          receiveTimeout: const Duration(seconds: 25),
          extra: {SessionInterceptor.authenticated: true},
        ),
      );
      final data = response.data;
      if (data == null || data.length < 4 || data[0] != 255 || data[1] != 216) {
        throw const ApiFailure(ApiErrorCode.unavailable);
      }
      return Uint8List.fromList(data);
    } on DioException catch (error) {
      throw ApiFailure(ApiErrorCode.fromDio(error));
    }
  }

  Future<Map<String, dynamic>> send(
    String method,
    String path, {
    Map<String, Object?>? body,
    bool authenticated = false,
  }) async {
    try {
      if (authenticated) await _session.ensureLoaded();
      final response = await _dio.request<Object?>(
        path,
        data: body,
        options: Options(
          method: method,
          extra: {SessionInterceptor.authenticated: authenticated},
        ),
      );
      final envelope = response.data;
      final data = envelope is Map ? envelope['data'] : null;
      if (envelope is Map && envelope['success'] == true && data is Map) {
        return Map<String, dynamic>.from(data);
      }
      throw ApiFailure(ApiErrorCode.fromResponse(envelope));
    } on DioException catch (error) {
      throw ApiFailure(ApiErrorCode.fromDio(error));
    }
  }

  Future<SessionTokens?> _refreshSession(String refreshToken) async {
    final response = await _dio.post<Object?>(
      '/api/v1/auth/refresh',
      data: {'refresh_token': refreshToken},
      options: Options(extra: {SessionInterceptor.authenticated: false}),
    );
    final envelope = response.data;
    final data = envelope is Map ? envelope['data'] : null;
    if (envelope is! Map || envelope['success'] != true || data is! Map) {
      throw ApiFailure(ApiErrorCode.fromResponse(envelope));
    }

    final accessToken = data['access_token'];
    final rotatedRefreshToken = data['refresh_token'];
    if (accessToken is! String ||
        accessToken.isEmpty ||
        rotatedRefreshToken is! String ||
        rotatedRefreshToken.isEmpty) {
      throw const ApiFailure(ApiErrorCode.unavailable);
    }
    return SessionTokens(
      accessToken: accessToken,
      refreshToken: rotatedRefreshToken,
    );
  }

  Future<Map<String, dynamic>> get(
    String path, {
    bool authenticated = false,
  }) async {
    final data = await getData(path, authenticated: authenticated);
    if (data is Map) return Map<String, dynamic>.from(data);
    throw const ApiFailure(ApiErrorCode.unavailable);
  }

  Future<Object?> getData(String path, {bool authenticated = false}) async {
    try {
      if (authenticated) await _session.ensureLoaded();
      final response = await _getWithRetry(path, authenticated);
      final envelope = response.data;
      if (envelope is Map<String, dynamic> &&
          envelope['success'] == true &&
          envelope.containsKey('data')) {
        return envelope['data'];
      }
      throw ApiFailure(ApiErrorCode.fromResponse(envelope));
    } on DioException catch (error) {
      throw ApiFailure(ApiErrorCode.fromDio(error));
    }
  }

  Future<Response<Object?>> _getWithRetry(
    String path,
    bool authenticated,
  ) async {
    for (var attempt = 0; ; attempt++) {
      try {
        return await _dio.get<Object?>(
          path,
          options: Options(
            extra: {SessionInterceptor.authenticated: authenticated},
          ),
        );
      } on DioException catch (error) {
        if (attempt >= _maxRetries || !_isRetryable(error)) rethrow;
        await _retryWait(Duration(milliseconds: 200 << attempt));
      }
    }
  }

  bool _isRetryable(DioException error) {
    if (error.requestOptions.extra[SessionInterceptor.refreshFailed] == true) {
      return false;
    }
    return switch (error.type) {
      DioExceptionType.connectionTimeout ||
      DioExceptionType.sendTimeout ||
      DioExceptionType.receiveTimeout ||
      DioExceptionType.connectionError => true,
      _ => (error.response?.statusCode ?? 0) >= 500,
    };
  }

  Future<bool> health() async {
    final body = await get('/api/v1/health');
    if (body['status'] != 'ok') {
      throw const ApiFailure(ApiErrorCode.unavailable);
    }
    return true;
  }
}
