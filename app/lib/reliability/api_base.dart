import 'package:flutter/foundation.dart';

Uri configuredApiBase() {
  final base = Uri.tryParse(const String.fromEnvironment('ADDA_API_BASE'));
  if (base == null || base.host.isEmpty || base.userInfo.isNotEmpty ||
      base.hasQuery || base.hasFragment) {
    throw StateError('configuration');
  }

  final debugUsb = kDebugMode && base.scheme == 'http' &&
      base.host == '127.0.0.1';
  if (base.scheme != 'https' && !debugUsb) {
    throw StateError('configuration');
  }
  return base;
}
