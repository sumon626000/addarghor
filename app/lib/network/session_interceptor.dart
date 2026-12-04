import 'package:dio/dio.dart';

import 'session_token_store.dart';
import 'session_tokens.dart';

typedef RotatingTokenRefresh =
    Future<SessionTokens?> Function(String refreshToken);

class ApiSession {
  ApiSession({required this.tokenStore, this.refresh});

  final SessionTokenStore tokenStore;
  final RotatingTokenRefresh? refresh;
  SessionTokens? _tokens;
  int _epoch = 0;
  bool _loaded = false;
  Future<void>? _loading;
  Future<void> _writeQueue = Future<void>.value();
  Future<SessionTokens?>? _renewing;

  String? get accessToken => _tokens?.accessToken;
  int get epoch => _epoch;

  Future<void> ensureLoaded() async {
    if (_loaded) return;
    final existing = _loading;
    if (existing != null) return existing;
    final epoch = _epoch;
    final loading = tokenStore.read().then((tokens) {
      if (_epoch == epoch) {
        _tokens = tokens;
        _loaded = true;
      }
    });
    _loading = loading;
    try {
      await loading;
    } finally {
      if (identical(_loading, loading)) _loading = null;
    }
  }

  Future<void> replace(SessionTokens? tokens) async {
    _epoch++;
    _tokens = tokens;
    _loaded = true;
    _renewing = null;
    await _persist(tokens, _epoch);
  }

  Future<SessionTokens?> renew(int epoch, String rejectedToken) {
    final current = _tokens;
    if (_epoch != epoch || current == null || refresh == null) {
      return Future.value(null);
    }
    if (current.accessToken != rejectedToken) return Future.value(current);
    return _renewing ??= _renew(epoch, current);
  }

  Future<void> _persist(SessionTokens? tokens, int epoch) {
    final write = _writeQueue.then((_) async {
      if (_epoch == epoch) await tokenStore.write(tokens);
    });
    _writeQueue = write.catchError((Object _) {});
    return write;
  }

  Future<SessionTokens?> _renew(int epoch, SessionTokens current) async {
    try {
      if (_epoch != epoch) return null;
      final tokens = await refresh!(current.refreshToken);
      if (_epoch != epoch) return null;
      if (tokens == null) {
        await replace(null);
        return null;
      }
      if (tokens.accessToken.isEmpty || tokens.refreshToken.isEmpty) {
        throw StateError('The token refresh response was incomplete.');
      }
      await _persist(tokens, epoch);
      if (_epoch != epoch) return null;
      _tokens = tokens;
      return tokens;
    } on DioException catch (error) {
      if (error.response?.statusCode == 401) await replace(null);
      rethrow;
    } finally {
      if (_epoch == epoch) _renewing = null;
    }
  }
}

class SessionInterceptor extends Interceptor {
  SessionInterceptor(this._dio, this._session);

  static const authenticated = 'authenticated';
  static const refreshFailed = 'sessionRefreshFailed';
  static const _sentEpoch = 'sentSessionEpoch';
  static const _sentToken = 'sentSessionToken';
  static const _retryEpoch = 'retrySessionEpoch';

  final Dio _dio;
  final ApiSession _session;

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    final request = options;
    final url = request.uri;
    if (!url.hasAuthority ||
        (url.scheme != 'https' && url.scheme != 'http') ||
        url.origin != Uri.parse(_dio.options.baseUrl).origin) {
      handler.reject(
        DioException(requestOptions: request, type: DioExceptionType.cancel),
      );
      return;
    }

    final retryEpoch = request.extra[_retryEpoch];
    if (retryEpoch != null && retryEpoch != _session._epoch) {
      handler.reject(
        DioException(requestOptions: request, type: DioExceptionType.cancel),
      );
      return;
    }

    if (request.extra[authenticated] == true) {
      final token = _session.accessToken;
      request.headers.removeWhere(
        (key, _) => key.toLowerCase() == 'authorization',
      );
      if (token != null) {
        request.headers['Authorization'] = 'Bearer $token';
        request.extra[_sentEpoch] = _session.epoch;
        request.extra[_sentToken] = token;
      }
    } else {
      request.headers.removeWhere(
        (key, _) => key.toLowerCase() == 'authorization',
      );
    }
    handler.next(request);
  }

  @override
  void onError(DioException err, ErrorInterceptorHandler handler) async {
    final error = err;
    final request = error.requestOptions;
    final epoch = request.extra[_sentEpoch];
    final rejected = request.extra[_sentToken];
    if (error.response?.statusCode != 401 ||
        epoch is! int ||
        rejected is! String ||
        request.extra.containsKey(_retryEpoch) ||
        request.cancelToken?.isCancelled == true ||
        (request.method != 'GET' && request.method != 'HEAD') ||
        request.data != null) {
      handler.next(error);
      return;
    }

    final SessionTokens? tokens;
    try {
      tokens = await _session.renew(epoch, rejected);
    } on DioException catch (refreshError) {
      handler.next(
        DioException(
          requestOptions: request.copyWith(
            extra: {...request.extra, refreshFailed: true},
          ),
          response: refreshError.response,
          type: refreshError.type,
          error: refreshError.error ?? refreshError,
          message: refreshError.message,
        ),
      );
      return;
    } on Exception catch (refreshError) {
      handler.next(
        DioException(
          requestOptions: request.copyWith(
            extra: {...request.extra, refreshFailed: true},
          ),
          type: DioExceptionType.unknown,
          error: refreshError,
        ),
      );
      return;
    }

    if (tokens == null ||
        epoch != _session.epoch ||
        request.cancelToken?.isCancelled == true) {
      handler.next(error);
      return;
    }

    try {
      handler.resolve(
        await _dio.fetch(
          request.copyWith(
            headers: {
              ...request.headers,
              'Authorization': 'Bearer ${tokens.accessToken}',
            },
            extra: {...request.extra, _retryEpoch: epoch},
          ),
        ),
      );
    } on DioException catch (retryError) {
      handler.next(retryError);
    }
  }
}
