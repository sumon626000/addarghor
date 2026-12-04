import 'dart:async';
import 'dart:convert';

import 'package:addar_ghor/l10n/api_error_text.dart';
import 'package:addar_ghor/network/api_client.dart';
import 'package:addar_ghor/network/public_cache.dart';
import 'package:addar_ghor/network/public_config.dart';
import 'package:addar_ghor/network/session_tokens.dart';
import 'package:addar_ghor/shell/shell_state.dart';
import 'package:flutter_test/flutter_test.dart';

import 'support/json_http_adapter.dart';
import 'support/memory_token_store.dart';

class _MemoryPublicCacheStore implements PublicCacheStore {
  final values = <String, String>{};

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String value) async {
    values[key] = value;
  }
}

void main() {
  test('maps an HTTP 401 response through the API envelope', () async {
    final client = ApiClient(
      'https://api.example.test',
      adapter: JsonHttpAdapter(
        (_) async => jsonResponse({
          'success': false,
          'error': {'code': 'UNAUTHENTICATED'},
        }, status: 401),
      ),
    );

    await expectLater(
      client.get('/private'),
      throwsA(
        isA<ApiFailure>().having(
          (failure) => failure.code,
          'code',
          ApiErrorCode.unauthenticated,
        ),
      ),
    );
  });

  test(
    'returns list-shaped envelope data without casting it to an object',
    () async {
      final client = ApiClient(
        'https://api.example.test',
        adapter: JsonHttpAdapter(
          (_) async => jsonResponse({
            'success': true,
            'data': [
              {'id': 1},
            ],
          }),
        ),
      );

      expect(await client.getData('/items'), [
        {'id': 1},
      ]);
    },
  );

  test(
    'fetches versioned remote navigation config from the API envelope',
    () async {
      late String requestedPath;
      late String acceptEncoding;
      final store = _MemoryPublicCacheStore();
      final client = ApiClient(
        'https://api.example.test',
        adapter: JsonHttpAdapter((request) async {
          requestedPath = request.path;
          acceptEncoding = request.headers['Accept-Encoding'] as String;
          return jsonResponse({
            'success': true,
            'data': {
              'version': 1,
              'flags': {'nav_style': 'five_tabs_profile_top'},
              'texts': {'welcome': 'আড্ডার ঘরে স্বাগতম'},
              'maintenance': {'enabled': false},
            },
          });
        }),
      );
      final config = publicConfigCache(
        client,
        Uri.parse('https://api.example.test'),
        store: store,
      );

      expect(await config.refresh(), NavStyle.fiveTabsProfileTop);
      expect(requestedPath, '/api/v1/config');
      expect(acceptEncoding, 'gzip');
      expect(jsonDecode(store.values.values.single)['data'], {
        'version': 1,
        'flags': {'nav_style': 'five_tabs_profile_top'},
        'texts': {'welcome': 'আড্ডার ঘরে স্বাগতম'},
        'maintenance': {'enabled': false},
      });
    },
  );

  test(
    'refreshes concurrent authenticated GETs once and rotates tokens',
    () async {
      final oldTokens = const SessionTokens(
        accessToken: 'expired-access',
        refreshToken: 'refresh-1',
      );
      final newTokens = const SessionTokens(
        accessToken: 'fresh-access',
        refreshToken: 'refresh-2',
      );
      final store = MemoryTokenStore(oldTokens);
      final refreshResult = Completer<SessionTokens?>();
      final refreshStarted = Completer<void>();
      var refreshCalls = 0;
      var protectedRequests = 0;

      final client = ApiClient(
        'https://api.example.test',
        tokenStore: store,
        refreshSession: (refreshToken) {
          expect(refreshToken, 'refresh-1');
          refreshCalls++;
          if (!refreshStarted.isCompleted) refreshStarted.complete();
          return refreshResult.future;
        },
        retryWait: (_) async {},
        adapter: JsonHttpAdapter((request) async {
          if (request.uri.path != '/private') {
            throw StateError('Unexpected path: ${request.uri.path}');
          }
          expect(request.extra['authenticated'], isTrue);
          expect(request.extra.containsKey('sentSessionEpoch'), isTrue);
          expect(request.extra.containsKey('sentSessionToken'), isTrue);
          expect(request.method, 'GET');
          expect(request.data, isNull);
          expect(request.headers['Authorization'], isNotNull);
          protectedRequests++;
          if (request.headers['Authorization'] == 'Bearer fresh-access') {
            expect(request.extra['retrySessionEpoch'], 0);
            return jsonResponse({
              'success': true,
              'data': {'value': request.uri.queryParameters['id']},
            });
          }
          expect(request.extra.containsKey('retrySessionEpoch'), isFalse);
          return jsonResponse({
            'success': false,
            'error': {'code': 'UNAUTHENTICATED'},
          }, status: 401);
        }),
      );

      final first = client.get('/private?id=1', authenticated: true);
      final second = client.get('/private?id=2', authenticated: true);
      await refreshStarted.future.timeout(const Duration(seconds: 1));
      expect(refreshCalls, 1);
      refreshResult.complete(newTokens);

      expect(await Future.wait([first, second]), [
        {'value': '1'},
        {'value': '2'},
      ]);
      expect(protectedRequests, 4);
      expect(store.tokens, newTokens);
    },
  );

  test(
    'uses the refresh endpoint without sending the expired access token',
    () async {
      final store = MemoryTokenStore(
        const SessionTokens(accessToken: 'expired', refreshToken: 'refresh-1'),
      );
      var protectedRequests = 0;
      var refreshRequests = 0;
      final client = ApiClient(
        'https://api.example.test',
        tokenStore: store,
        retryWait: (_) async {},
        adapter: JsonHttpAdapter((request) async {
          if (request.uri.path == '/api/v1/auth/refresh') {
            refreshRequests++;
            expect(request.method, 'POST');
            expect(request.headers.containsKey('Authorization'), isFalse);
            return jsonResponse({
              'success': true,
              'data': {
                'access_token': 'fresh-access',
                'refresh_token': 'refresh-2',
              },
            });
          }

          protectedRequests++;
          if (request.headers['Authorization'] == 'Bearer fresh-access') {
            return jsonResponse({
              'success': true,
              'data': {'status': 'ok'},
            });
          }
          return jsonResponse({
            'success': false,
            'error': {'code': 'UNAUTHENTICATED'},
          }, status: 401);
        }),
      );

      expect(await client.get('/private', authenticated: true), {
        'status': 'ok',
      });
      expect(refreshRequests, 1);
      expect(protectedRequests, 2);
      expect(store.tokens?.refreshToken, 'refresh-2');
    },
  );

  test(
    'clears tokens when the refresh endpoint rejects the refresh token',
    () async {
      final store = MemoryTokenStore(
        const SessionTokens(accessToken: 'expired', refreshToken: 'invalid'),
      );
      final client = ApiClient(
        'https://api.example.test',
        tokenStore: store,
        retryWait: (_) async {},
        adapter: JsonHttpAdapter((request) async {
          return jsonResponse({
            'success': false,
            'error': {'code': 'UNAUTHENTICATED'},
          }, status: 401);
        }),
      );

      await expectLater(
        client.get('/private', authenticated: true),
        throwsA(
          isA<ApiFailure>().having(
            (failure) => failure.code,
            'code',
            ApiErrorCode.unauthenticated,
          ),
        ),
      );
      expect(store.tokens, isNull);
    },
  );

  test('does not restore tokens if logout races with token refresh', () async {
    final store = MemoryTokenStore(
      const SessionTokens(accessToken: 'old', refreshToken: 'refresh-old'),
    );
    final refreshResult = Completer<SessionTokens?>();
    final refreshStarted = Completer<void>();
    var protectedRequests = 0;
    final client = ApiClient(
      'https://api.example.test',
      tokenStore: store,
      refreshSession: (_) {
        refreshStarted.complete();
        return refreshResult.future;
      },
      retryWait: (_) async {},
      adapter: JsonHttpAdapter((request) async {
        protectedRequests++;
        return jsonResponse({
          'success': false,
          'error': {'code': 'UNAUTHENTICATED'},
        }, status: 401);
      }),
    );

    final request = client.get('/private', authenticated: true);
    await refreshStarted.future.timeout(const Duration(seconds: 1));
    await client.saveSession(null);
    refreshResult.complete(
      const SessionTokens(
        accessToken: 'stale-new',
        refreshToken: 'stale-refresh',
      ),
    );

    await expectLater(
      request,
      throwsA(
        isA<ApiFailure>().having(
          (failure) => failure.code,
          'code',
          ApiErrorCode.unauthenticated,
        ),
      ),
    );
    expect(protectedRequests, 1);
    expect(store.tokens, isNull);
  });

  test(
    'retries transient GET failures twice with exponential backoff',
    () async {
      var calls = 0;
      final delays = <Duration>[];
      final client = ApiClient(
        'https://api.example.test',
        retryWait: (duration) async => delays.add(duration),
        adapter: JsonHttpAdapter((_) async {
          calls++;
          if (calls < 3) return jsonResponse({}, status: 503);
          return jsonResponse({
            'success': true,
            'data': {'status': 'ok'},
          });
        }),
      );

      expect(await client.get('/status'), {'status': 'ok'});
      expect(calls, 3);
      expect(delays, const [
        Duration(milliseconds: 200),
        Duration(milliseconds: 400),
      ]);
    },
  );

  test('does not attach a bearer token to another origin', () async {
    var adapterCalls = 0;
    final client = ApiClient(
      'https://api.example.test',
      tokenStore: MemoryTokenStore(
        const SessionTokens(accessToken: 'secret', refreshToken: 'refresh'),
      ),
      adapter: JsonHttpAdapter((_) async {
        adapterCalls++;
        return jsonResponse({'success': true, 'data': {}});
      }),
    );

    await expectLater(
      client.get('https://outside.example.test/private', authenticated: true),
      throwsA(
        isA<ApiFailure>().having(
          (failure) => failure.code,
          'code',
          ApiErrorCode.unavailable,
        ),
      ),
    );
    expect(adapterCalls, 0);
  });
}
