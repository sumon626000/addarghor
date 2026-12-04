import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:cryptography/cryptography.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:path_provider/path_provider.dart';

class OfflineEditions {
  OfflineEditions(this.member);

  final int member;
  final _storage = const FlutterSecureStorage();
  final _cipher = AesGcm.with256bits();

  String get _prefix => 'addar.offline.book.v1.$member.';
  String _name(int edition) => '$_prefix$edition';

  Future<Directory> _directory(int edition) async {
    final root = await getApplicationSupportDirectory();
    return Directory('${root.path}/${_name(edition)}');
  }

  Future<List<Map<String, dynamic>>> list() async {
    final values = await _storage.readAll();
    final items = <Map<String, dynamic>>[];
    for (final entry in values.entries.where(
      (item) => item.key.startsWith(_prefix),
    )) {
      final id = int.tryParse(entry.key.substring(_prefix.length));
      if (id == null) continue;
      final data = jsonDecode(entry.value) as Map<String, dynamic>;
      if (_valid(data)) {
        items.add(data);
      } else {
        await remove(id);
      }
    }
    return items;
  }

  bool _valid(Map<String, dynamic> manifest) {
    final now = DateTime.now().toUtc();
    final expires = DateTime.tryParse(manifest['until']?.toString() ?? '');
    final saved = DateTime.tryParse(manifest['checked']?.toString() ?? '');
    return expires != null &&
        saved != null &&
        now.isBefore(expires) &&
        !now.add(const Duration(minutes: 2)).isBefore(saved);
  }

  Future<void> save({
    required int edition,
    required String title,
    required Map<String, dynamic> grant,
    required Future<Uint8List> Function(int page) readPage,
    required void Function(int count) progress,
    required bool Function() active,
  }) async {
    final count = grant['page_count'] as int;
    final expires = DateTime.parse(grant['offline_until'] as String);
    final localNow = DateTime.now().toUtc();
    final server = DateTime.parse(grant['server_time'] as String);
    final localExpiry = localNow.add(expires.difference(server));
    if (!localExpiry.isAfter(localNow)) {
      throw const FileSystemException('Offline license expired');
    }
    final key = await _cipher.newSecretKey();
    final directory = await _directory(edition);
    await remove(edition);
    await directory.create(recursive: true);
    try {
      for (var page = 1; page <= count; page++) {
        if (!active() || DateTime.now().toUtc().isAfter(localExpiry)) {
          throw const FileSystemException('Offline copy cancelled or expired');
        }
        final bytes = await readPage(page);
        final encrypted = await _cipher.encrypt(
          bytes,
          secretKey: key,
          aad: utf8.encode('$edition:$page'),
        );
        await File(
          '${directory.path}/$page.bin',
        ).writeAsBytes(encrypted.concatenation(), flush: true);
        progress(page);
      }
      await _storage.write(
        key: _name(edition),
        value: jsonEncode({
          'id': edition,
          'title': title,
          'until': localExpiry.toIso8601String(),
          'checked': localNow.toIso8601String(),
          'pages': count,
          'watermark': grant['watermark'],
          'key': base64Encode(await key.extractBytes()),
          'position': grant['last_page'],
        }),
      );
    } on Object {
      await remove(edition);
      rethrow;
    }
  }

  Future<Uint8List> page(int edition, int page) async {
    final raw = await _storage.read(key: _name(edition));
    if (raw == null) {
      throw const FileSystemException('Offline copy is unavailable');
    }
    final manifest = jsonDecode(raw) as Map<String, dynamic>;
    if (!_valid(manifest)) {
      await remove(edition);
      throw const FileSystemException('Offline license expired');
    }
    if (page < 1 || page > (manifest['pages'] as int)) {
      throw const FileSystemException('Invalid page');
    }
    final directory = await _directory(edition);
    final encrypted = await File('${directory.path}/$page.bin').readAsBytes();
    final box = SecretBox.fromConcatenation(
      encrypted,
      nonceLength: 12,
      macLength: 16,
    );
    final bytes = await _cipher.decrypt(
      box,
      secretKey: SecretKey(base64Decode(manifest['key'] as String)),
      aad: utf8.encode('$edition:$page'),
    );
    manifest['checked'] = DateTime.now().toUtc().toIso8601String();
    manifest['position'] = page;
    await _storage.write(key: _name(edition), value: jsonEncode(manifest));
    return Uint8List.fromList(bytes);
  }

  Future<void> remove(int edition) async {
    await _storage.delete(key: _name(edition));
    final directory = await _directory(edition);
    if (await directory.exists()) await directory.delete(recursive: true);
  }
}
