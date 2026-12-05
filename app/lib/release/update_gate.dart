import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';
import '../reliability/api_base.dart';

class UpdateGate extends StatefulWidget {
  final Widget child;
  final bool bn;
  const UpdateGate({super.key, required this.child, required this.bn});
  @override State<UpdateGate> createState() => _UpdateGateState();
}
class _UpdateGateState extends State<UpdateGate> with WidgetsBindingObserver {
  Map<String,dynamic>? release;
  bool busy = false, failed = false, dismissed = false;
  String? launchError;
  String tr(String b,String e)=>widget.bn?b:e;
  @override void initState(){super.initState();WidgetsBinding.instance.addObserver(this);check();}
  @override void dispose(){WidgetsBinding.instance.removeObserver(this);super.dispose();}
  @override void didChangeAppLifecycleState(AppLifecycleState state){if(state==AppLifecycleState.resumed)check();}
  Future<void> check() async {
    if(busy)return;
    setState(()=>busy=true);
    try {
      final info=await PackageInfo.fromPlatform();
      final build=int.parse(info.buildNumber);
      final base = configuredApiBase();
      final uri=base.replace(path:'${base.path.replaceFirst(RegExp(r"/$"), "")}/api/app/version',queryParameters:{'build':'$build','locale':widget.bn?'bn':'en'});
      final response=await http.get(uri,headers:{'Accept':'application/json'}).timeout(const Duration(seconds:8));
      if(response.statusCode!=200)throw StateError('version_check');
      final result=jsonDecode(response.body) as Map<String,dynamic>;
      if(!{'none','optional','required'}.contains(result['status']))throw StateError('version_status');
      if(!mounted)return;
      setState((){if(release?['version']!=result['version'])dismissed=false;release=result;failed=false;});
    } catch (_) {if(mounted)setState(()=>failed=true);} finally {if(mounted)setState(()=>busy=false);}
  }
  Future<void> openStore() async {
    try {final ok=await launchUrl(Uri.parse('https://play.google.com/store/apps/details?id=com.uddarghor.net'),mode:LaunchMode.externalApplication);if(!ok)throw StateError('store');}
    catch(_){if(mounted)setState(()=>launchError=tr('স্টোর খোলা যায়নি। আবার চেষ্টা করুন।','Could not open the store. Try again.'));}
  }
  @override Widget build(BuildContext context){
    final requiredUpdate=release?['status']=='required';
    final optional=release?['status']=='optional'&&!dismissed;
    if(requiredUpdate||optional)return Scaffold(body:SafeArea(child:Center(child:SingleChildScrollView(padding:const EdgeInsets.all(24),child:Column(mainAxisSize:MainAxisSize.min,children:[const Icon(Icons.system_update,size:56),Text(tr('নতুন সংস্করণ','New version'),style:Theme.of(context).textTheme.headlineSmall),Text('${release?['version']??''}'),Text('${release?['notes']??''}'),FilledButton(onPressed:openStore,child:Text(tr('আপডেট করুন','Update'))),if(!requiredUpdate)TextButton(onPressed:()=>setState(()=>dismissed=true),child:Text(tr('পরে','Later'))),TextButton(onPressed:busy?null:check,child:Text(tr('আবার যাচাই','Check again'))),if(failed)Text(tr('সংযোগ পাওয়া যায়নি','Connection unavailable')),if(launchError!=null)Text(launchError!)])))));
    return widget.child;
  }
}
