import 'dart:async';
import 'package:http/http.dart' as http;
class AppFailure implements Exception {
  final int? status;
  final String? reference;
  const AppFailure(this.status, [this.reference]);
  factory AppFailure.response(http.Response r) {
    final id=r.headers['x-request-id'];
    return AppFailure(r.statusCode, id != null && RegExp(r'^[a-fA-F0-9-]{36}$').hasMatch(id) ? id : null);
  }
  static String message(Object? error, bool bn) {
    String t(String b,String e)=>bn?b:e;
    if(error is TimeoutException) return t('সময়সীমা শেষ। সংযোগ যাচাই করুন।','Request timed out. Check your connection.');
    if(error is http.ClientException) return t('সংযোগ পাওয়া যাচ্ছে না।','Connection unavailable.');
    if(error is AppFailure) return switch(error.status) {
      401=>t('সেশন শেষ। আবার লগইন করুন।','Session ended. Sign in again.'),
      403=>t('এই কাজের অনুমতি নেই।','Access denied.'),
      404=>t('তথ্য পাওয়া যায়নি।','Content not found.'),
      409=>t('তথ্য পরিবর্তিত হয়েছে। আবার যাচাই করুন।','State changed. Check current status.'),
      422=>t('তথ্য যাচাই করুন।','Check your input.'),
      429=>t('অনেক অনুরোধ। কিছুক্ষণ অপেক্ষা করুন।','Too many requests. Wait before retrying.'),
      503=>t('সেবা সাময়িকভাবে বন্ধ।','Service temporarily unavailable.'),
      _=>t('তথ্য পাওয়া যায়নি। পরে চেষ্টা করুন।','Unable to load. Try later.'),
    };
    return t('তথ্য লোড করা যায়নি।','Unable to load content.');
  }
}
