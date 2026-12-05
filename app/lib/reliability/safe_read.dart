import 'dart:async';
import 'dart:math';
import 'package:http/http.dart' as http;

/// Only for GET requests; never use for payment or mutation replay.
Future<http.Response> safeRead(http.Client client, Uri uri,
    {required bool Function() cancelled}) async {
  final random = Random();
  for (var attempt = 0; ; attempt++) {
    if (cancelled()) throw StateError('read_cancelled');
    try {
      final response = await client.get(uri, headers: {'Accept': 'application/json'})
          .timeout(const Duration(seconds: 8));
      if (attempt >= 2 || !{502, 503, 504}.contains(response.statusCode) ||
          response.headers.containsKey('retry-after')) return response;
    } on TimeoutException {
      if (attempt >= 2) rethrow;
    } on http.ClientException {
      if (attempt >= 2) rethrow;
    }
    await Future<void>.delayed(Duration(milliseconds: 500 * (1 << attempt) + random.nextInt(250)));
  }
}
