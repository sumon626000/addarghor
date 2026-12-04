import 'dart:convert';

import 'package:flutter/services.dart';

import '../l10n/app_formats.dart';
import '../l10n/generated/app_localizations.dart';

Future<void> printMembershipReceipt(
  Map<String, dynamic> data,
  AppLocalizations strings,
  AppFormats format,
) {
  const escape = HtmlEscape();
  final locale = format.locale.languageCode;
  final company = data['company'];
  final title = company is Map ? company['name']?.toString() : null;
  final verified = DateTime.tryParse(
    data['verified_at']?.toString() ?? '',
  )?.toLocal();
  final items = (data['items'] as List).whereType<Map>();
  final status = data['status'] == 'refunded'
      ? strings.payRefunded
      : strings.payPaid;
  final html =
      StringBuffer(
          '<!doctype html><meta charset="utf-8"><main style="font-family:sans-serif;margin:24px">',
        )
        ..write('<h1>${escape.convert(strings.payReceipt)}</h1>')
        ..write('<h2>${escape.convert(title ?? strings.appTitle)}</h2>')
        ..write('<p>${escape.convert(data['order_id'].toString())}</p>')
        ..write(
          '<p>${escape.convert(status)} · ${escape.convert(data['method'].toString())}</p>',
        );
  if (verified != null) {
    html.write(
      '<p>${escape.convert(format.date(verified))} · ${escape.convert(format.time(verified))}</p>',
    );
  }
  html.write('<ul>');
  for (final item in items) {
    html.write(
      '<li>${escape.convert(item['name'][locale].toString())} — ${escape.convert(format.bdt((item['price_bdt'] as int) * 100))}</li>',
    );
  }
  html
    ..write(
      '</ul><strong>${escape.convert(format.bdt(data['amount_minor'] as int))}</strong>',
    )
    ..write('</main>');
  return const MethodChannel('addar/receipts').invokeMethod<void>(
    'printReceipt',
    {'name': strings.payReceipt, 'html': html.toString()},
  );
}
