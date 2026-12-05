import 'dart:convert';
import 'package:http/http.dart' as http;
class ReadingApi {
  ReadingApi(this.base, this.client, this.token) {
    if (base.scheme != 'https' || base.host.isEmpty || base.userInfo.isNotEmpty || base.hasQuery || base.hasFragment) throw ArgumentError('HTTPS base required');
  }
  final Uri base;
  final http.Client client;
  final Future<String?> Function() token;
  Future<void> save(int book, int position, {bool? bookmark}) async {
    if (book <= 0 || position < 0) throw ArgumentError('Invalid reading position');
    final bearer = await token();
    if (bearer == null || bearer.isEmpty) throw StateError('unauthenticated');
    final uri = base.replace(path: '${base.path.replaceFirst(RegExp(r"/$"), "")}/api/books/$book/reading/${bookmark == null ? "progress" : "bookmark"}');
    final result = await client.put(uri, headers: {'Authorization':'Bearer $bearer','Accept':'application/json','Content-Type':'application/json'}, body: jsonEncode({'position':position, if(bookmark != null) 'add':bookmark})).timeout(const Duration(seconds:15));
    if(result.statusCode != 200 || (jsonDecode(result.body) as Map)['saved'] != true) throw StateError('reading_save_failed');
  }
}
