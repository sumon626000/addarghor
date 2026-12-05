import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../reliability/app_failure.dart';
import '../reliability/api_base.dart';

class MemberApi {
  final http.Client client;
  final storage = const FlutterSecureStorage();
  MemberApi(this.client);
  Future<dynamic> request(String path, {String method='GET', Map<String,dynamic>? body, bool authenticated=true, Map<String,String>? query}) async {
    final base = configuredApiBase();
    final token=authenticated?await storage.read(key:'session_token'):null;
    if(authenticated && token==null) throw const AppFailure(401);
    final uri=base.replace(path:'${base.path.replaceFirst(RegExp(r"/$"), "")}/api/$path',queryParameters:query);
    final req=http.Request(method,uri)..headers.addAll({'Accept':'application/json',if(token!=null)'Authorization':'Bearer $token'});
    req.followRedirects=false;
    if(body!=null){req.headers['Content-Type']='application/json';req.body=jsonEncode(body);}
    final res=await client.send(req).then(http.Response.fromStream).timeout(const Duration(seconds:20));
    if(res.statusCode<200||res.statusCode>=300) throw AppFailure.response(res);
    return jsonDecode(res.body);
  }
}
