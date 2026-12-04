import 'dart:async';
import 'dart:convert';

import 'package:hive_ce/hive.dart';
import 'package:path_provider/path_provider.dart';

abstract interface class PublicCacheStore {
  Future<String?> read(String key);
  Future<void> write(String key, String value);
}

class HivePublicCache implements PublicCacheStore {
  Future<Box<String>>? _box;

  Future<Box<String>> _open() => _box ??= _openBox();

  Future<Box<String>> _openBox() async {
    try {
      final directory = await getApplicationSupportDirectory();
      return await Hive.openBox<String>('public_api_v1', path: directory.path);
    } catch (_) {
      _box = null;
      rethrow;
    }
  }

  @override
  Future<String?> read(String key) async => (await _open()).get(key);

  @override
  Future<void> write(String key, String value) async =>
      (await _open()).put(key, value);
}

/// Public data only. Each caller supplies a versioned key and a schema decoder.
class PublicCache<T> {
  PublicCache({
    required this.store,
    required this.key,
    required this.decode,
    required this.fetch,
    this.maxAge = const Duration(minutes: 5),
    DateTime Function()? now,
  }) : _now = now ?? DateTime.now;

  final PublicCacheStore store;
  final String key;
  final T? Function(Object? json) decode;
  final Future<Object?> Function() fetch;
  final Duration maxAge;
  final DateTime Function() _now;
  ({T value, DateTime savedAt})? _recent;
  Future<T?>? _refresh;

  Future<({T value, DateTime savedAt})?> _read() async {
    if (_recent != null) return _recent;
    try {
      final raw = await store.read(key);
      if (raw == null) return _recent;
      final entry = jsonDecode(raw);
      if (entry is! Map || entry['savedAt'] is! String) return _recent;
      final date = DateTime.tryParse(entry['savedAt'] as String);
      final value = decode(entry['data']);
      if (date != null && value != null) {
        _recent ??= (value: value, savedAt: date);
      }
    } on Exception {
      // A missing or unreadable cache is treated as a cache miss.
    }
    return _recent;
  }

  Future<T?> cached() async => (await _read())?.value;

  Stream<T> watch() async* {
    final entry = await _read();
    if (entry != null) {
      yield entry.value;
      if (isFresh(entry.savedAt)) return;
    }
    final latest = await refresh();
    if (latest != null && latest != entry?.value) yield latest;
  }

  bool isFresh(DateTime savedAt) {
    final age = _now().difference(savedAt);
    return !age.isNegative && age < maxAge;
  }

  Future<T?> refreshIfStale() async {
    final existing = await _read();
    if (existing != null && isFresh(existing.savedAt)) return existing.value;
    return refresh();
  }

  Future<T?> refresh() => _refresh ??= _fetch();

  Future<T?> _fetch() async {
    try {
      final payload = await fetch();
      final value = decode(payload);
      if (value == null) return (await _read())?.value;
      final date = _now();
      _recent = (value: value, savedAt: date);
      try {
        await store.write(
          key,
          jsonEncode({'savedAt': date.toIso8601String(), 'data': payload}),
        );
      } on Exception {
        // Keep the in-memory result if the local write fails.
      }
      return value;
    } on Exception {
      return (await _read())?.value;
    } finally {
      _refresh = null;
    }
  }
}
