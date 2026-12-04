import 'package:dio/dio.dart';

import 'generated/app_localizations.dart';

enum ApiErrorCode {
  connection,
  timeout,
  unauthenticated,
  forbidden,
  notFound,
  conflict,
  payloadTooLarge,
  validation,
  rateLimited,
  unavailable,
  otpInvalid,
  otpExpired,
  otpLocked,
  underAge;

  static ApiErrorCode fromResponse(Object? payload, {int? status}) {
    final error = payload is Map ? payload['error'] : null;
    final code = error is Map ? error['code'] : null;
    return switch (code) {
      'UNAUTHENTICATED' => unauthenticated,
      'FORBIDDEN' => forbidden,
      'NOT_FOUND' => notFound,
      'CONFLICT' => conflict,
      'PAYLOAD_TOO_LARGE' => payloadTooLarge,
      'VALIDATION_ERROR' => validation,
      'RATE_LIMITED' => rateLimited,
      'SERVICE_UNAVAILABLE' => unavailable,
      'OTP_INVALID' => otpInvalid,
      'OTP_EXPIRED' => otpExpired,
      'OTP_LOCKED' => otpLocked,
      'UNDER_AGE' => underAge,
      _ => switch (status) {
        401 => unauthenticated,
        403 => forbidden,
        404 => notFound,
        409 => conflict,
        413 => payloadTooLarge,
        422 => validation,
        429 => rateLimited,
        _ => unavailable,
      },
    };
  }

  static ApiErrorCode fromDio(DioException error) => switch (error.type) {
    DioExceptionType.connectionTimeout ||
    DioExceptionType.sendTimeout ||
    DioExceptionType.receiveTimeout => timeout,
    DioExceptionType.connectionError => connection,
    _ => fromResponse(error.response?.data, status: error.response?.statusCode),
  };

  String message(AppLocalizations strings) => switch (this) {
    connection => strings.serverUnavailable,
    timeout => strings.apiTimeout,
    unauthenticated => strings.apiUnauthenticated,
    forbidden => strings.apiForbidden,
    notFound => strings.apiNotFound,
    conflict => strings.apiConflict,
    payloadTooLarge => strings.apiPayloadTooLarge,
    validation => strings.apiValidation,
    rateLimited => strings.apiRateLimited,
    unavailable => strings.apiUnavailable,
    otpInvalid => strings.authInvalidOtp,
    otpExpired => strings.authExpiredOtp,
    otpLocked => strings.authLockedOtp,
    underAge => strings.authUnderAge,
  };
}

class ApiFailure implements Exception {
  const ApiFailure(this.code);

  final ApiErrorCode code;
}
