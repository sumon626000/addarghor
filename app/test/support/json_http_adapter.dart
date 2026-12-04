import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';

typedef JsonRequestHandler =
    Future<ResponseBody> Function(RequestOptions request);

class JsonHttpAdapter implements HttpClientAdapter {
  JsonHttpAdapter(this.handle);

  final JsonRequestHandler handle;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) => handle(options);

  @override
  void close({bool force = false}) {}
}

ResponseBody jsonResponse(Object? value, {int status = 200}) =>
    ResponseBody.fromString(
      jsonEncode(value),
      status,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
