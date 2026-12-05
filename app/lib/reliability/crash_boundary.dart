import 'dart:ui';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
class CrashBoundary {
  static int sessionErrors=0;
  static const _storage=FlutterSecureStorage();
  static void _record() {
    sessionErrors++;
    // Fixed category only; no exception text, stack, identity or payload.
    _storage.write(key:'last_app_fault',value:'framework_or_async').catchError((Object _) {});
  }
  static void install() {
    FlutterError.onError=(details){_record();};
    PlatformDispatcher.instance.onError=(error,stack){_record();return true;};
    ErrorWidget.builder=(details)=>const Material(color:Color(0xfffdf4dc),child:Center(child:Padding(padding:EdgeInsets.all(16),child:Text('এই অংশটি লোড হয়নি। আবার খুলুন।\nUnable to display this section. Reopen it.',textDirection:TextDirection.ltr,style:TextStyle(color:Color(0xff5a1a0a))))));
  }
  static Future<bool> previousFault() async => await _storage.read(key:'last_app_fault') != null;
  static Future<void> acknowledge() => _storage.delete(key:'last_app_fault');
}
