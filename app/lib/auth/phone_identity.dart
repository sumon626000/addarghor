// Bangladesh-only candidate normalization; server remains authoritative.
String normalizeBangladeshPhone(String input) {
  const bn = '০১২৩৪৫৬৭৮৯';
  var value = input.trim();
  for (var i = 0; i < 10; i++) { value = value.replaceAll(bn[i], '$i'); }
  value = value.replaceAll(' ', '').replaceAll('-', '');
  if (RegExp(r'^01[3-9][0-9]{8}$').hasMatch(value)) value = '+88$value';
  if (RegExp(r'^8801[3-9][0-9]{8}$').hasMatch(value)) value = '+$value';
  if (value.length != 14 || !RegExp(r'^\+8801[3-9][0-9]{8}$').hasMatch(value)) {
    throw const FormatException('INVALID_PHONE');
  }
  return value;
}
