import 'package:addar_ghor/l10n/api_error_text.dart';
import 'package:addar_ghor/l10n/generated/app_localizations.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('maps stable API error codes to Bangla and English messages', () async {
    final bangla = await AppLocalizations.delegate.load(const Locale('bn'));
    final english = await AppLocalizations.delegate.load(const Locale('en'));
    const cases = {
      'UNAUTHENTICATED': ApiErrorCode.unauthenticated,
      'FORBIDDEN': ApiErrorCode.forbidden,
      'NOT_FOUND': ApiErrorCode.notFound,
      'CONFLICT': ApiErrorCode.conflict,
      'PAYLOAD_TOO_LARGE': ApiErrorCode.payloadTooLarge,
      'VALIDATION_ERROR': ApiErrorCode.validation,
      'RATE_LIMITED': ApiErrorCode.rateLimited,
      'SERVICE_UNAVAILABLE': ApiErrorCode.unavailable,
    };

    for (final entry in cases.entries) {
      final error = ApiErrorCode.fromResponse({
        'error': {'code': entry.key},
      });
      expect(error, entry.value);
      expect(error.message(bangla), isNotEmpty);
      expect(error.message(english), isNotEmpty);
      expect(error.message(bangla), isNot(error.message(english)));
    }
  });

  test('falls back to HTTP status when the server code is unknown', () {
    expect(
      ApiErrorCode.fromResponse({
        'error': {'code': 'UNKNOWN'},
      }, status: 429),
      ApiErrorCode.rateLimited,
    );
    expect(
      ApiErrorCode.fromResponse(null, status: 401),
      ApiErrorCode.unauthenticated,
    );
    expect(
      ApiErrorCode.fromResponse(null, status: 409),
      ApiErrorCode.conflict,
    );
    expect(
      ApiErrorCode.fromResponse(null, status: 413),
      ApiErrorCode.payloadTooLarge,
    );
    expect(ApiErrorCode.fromResponse(null), ApiErrorCode.unavailable);
  });

  test('distinguishes connection and timeout failures', () {
    final request = RequestOptions(path: '/health');

    expect(
      ApiErrorCode.fromDio(
        DioException(
          requestOptions: request,
          type: DioExceptionType.connectionError,
        ),
      ),
      ApiErrorCode.connection,
    );
    expect(
      ApiErrorCode.fromDio(
        DioException(
          requestOptions: request,
          type: DioExceptionType.receiveTimeout,
        ),
      ),
      ApiErrorCode.timeout,
    );
  });
}
