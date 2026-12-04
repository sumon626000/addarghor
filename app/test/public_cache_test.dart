import 'dart:async';
import 'dart:convert';

import 'package:addar_ghor/network/public_cache.dart';
import 'package:flutter_test/flutter_test.dart';

class _MemoryCacheStore implements PublicCacheStore {
  final values = <String, String>{};

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String value) async {
    values[key] = value;
  }
}

void main() {
  test('serves fresh cached data without a network request', () async {
    final store = _MemoryCacheStore();
    final now = DateTime.utc(2026, 12, 3);
    store.values['config'] = jsonEncode({
      'savedAt': now.toIso8601String(),
      'data': 'six_tabs',
    });
    var fetches = 0;
    final cache = PublicCache<String>(
      store: store,
      key: 'config',
      decode: (value) => value is String ? value : null,
      fetch: () async {
        fetches++;
        return 'five_tabs_profile_top';
      },
      now: () => now,
    );

    expect(await cache.refreshIfStale(), 'six_tabs');
    expect(fetches, 0);
  });

  test('keeps stale data available when refresh fails', () async {
    final store = _MemoryCacheStore();
    final now = DateTime.utc(2026, 12, 3);
    store.values['config'] = jsonEncode({
      'savedAt': now.subtract(const Duration(hours: 1)).toIso8601String(),
      'data': 'six_tabs',
    });
    var fetches = 0;
    final cache = PublicCache<String>(
      store: store,
      key: 'config',
      decode: (value) => value is String ? value : null,
      fetch: () async {
        fetches++;
        throw Exception('offline');
      },
      now: () => now,
    );

    expect(await cache.refreshIfStale(), 'six_tabs');
    expect(fetches, 1);
  });

  test('coalesces concurrent refreshes and persists only valid data', () async {
    final store = _MemoryCacheStore();
    final result = Completer<Object?>();
    var fetches = 0;
    final cache = PublicCache<String>(
      store: store,
      key: 'config',
      decode: (value) => value is String ? value : null,
      fetch: () {
        fetches++;
        return result.future;
      },
    );

    final first = cache.refresh();
    final second = cache.refresh();
    expect(fetches, 1);
    result.complete({'nav_style': 'five_tabs_profile_top'});
    expect(await Future.wait([first, second]), [null, null]);
    expect(store.values, isEmpty);
  });

  test('replaces cache only after a valid remote value is decoded', () async {
    final store = _MemoryCacheStore();
    var now = DateTime.utc(2026, 12, 3);
    store.values['config'] = jsonEncode({
      'savedAt': now.subtract(const Duration(hours: 1)).toIso8601String(),
      'data': 'six_tabs',
    });
    Object? payload = {'nav_style': 'unknown'};
    final cache = PublicCache<String>(
      store: store,
      key: 'config',
      decode: (value) => value is String ? value : null,
      fetch: () async => payload,
      now: () => now,
    );

    expect(await cache.refresh(), 'six_tabs');
    expect(jsonDecode(store.values['config']!)['data'], 'six_tabs');

    payload = 'five_tabs_profile_top';
    now = now.add(const Duration(seconds: 1));
    expect(await cache.refresh(), 'five_tabs_profile_top');
    expect(
      jsonDecode(store.values['config']!)['data'],
      'five_tabs_profile_top',
    );
  });
}
