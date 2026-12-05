import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import 'member_api.dart';
import 'support_screen.dart' show ticketRequestId;
import '../reliability/app_failure.dart';

class PaymentScreen extends StatefulWidget {
 final bool bn;
 final int? packageId;
 const PaymentScreen({super.key,required this.bn,this.packageId});
 @override State<PaymentScreen> createState()=>_PaymentScreenState();
}
class _PaymentScreenState extends State<PaymentScreen> with WidgetsBindingObserver {
 final client=http.Client();
 late final api=MemberApi(client);
 final name=TextEditingController(), email=TextEditingController();
 final form=GlobalKey<FormState>();
 final requestId=ticketRequestId();
 late Future<dynamic> history;
 bool busy=false;
 int page=1;
 String? selected;
 String tr(String b,String e)=>widget.bn?b:e;
 String money(dynamic x){final n=int.parse('$x');return '৳${n~/100}.${(n%100).toString().padLeft(2,'0')}';}
 @override void initState(){super.initState();WidgetsBinding.instance.addObserver(this);history=load();}
 Future<dynamic> load()=>api.request('me/membership-orders',query:{'page':'$page'});
 void refresh(){if(mounted)setState(()=>history=load());}
 @override void didChangeAppLifecycleState(AppLifecycleState state){if(state==AppLifecycleState.resumed)refresh();}
 @override void dispose(){WidgetsBinding.instance.removeObserver(this);name.dispose();email.dispose();client.close();super.dispose();}
 Future<void> checkout([String? id]) async {
  if(busy||!form.currentState!.validate())return;
  setState(()=>busy=true);
  try {
   if(id==null){final o=await api.request('me/membership-orders',method:'POST',body:{'package_id':widget.packageId,'request_id':requestId});id=o['id'] as String;}
   selected=id;
   final r=await api.request('me/membership-orders/$id/checkout',method:'POST',body:{'name':name.text.trim(),'email':email.text.trim()});
   final url=Uri.tryParse('${r['checkout_url']??''}');
   if(r['state']=='pending'&&url!=null&&url.scheme=='https'&&url.host.isNotEmpty&&url.userInfo.isEmpty){if(!await launchUrl(url,mode:LaunchMode.externalApplication))throw StateError('launch');}
   else if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(tr('অর্ডারের অবস্থা যাচাই করুন। আবার টাকা দেবেন না।','Check order status. Do not pay again.'))));
  }catch(e){if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text('${AppFailure.message(e,widget.bn)} ${tr('আগে ইতিহাস যাচাই করুন।','Check history first.')}')));}
  finally{if(mounted){setState(()=>busy=false);refresh();}}
 }
 Future<void> invoice(String id) async {
  try{final r=await api.request('me/membership-orders/$id/invoice');if(!mounted)return;
   final content='${tr('পেমেন্ট রসিদ','Payment receipt')}\n${r['invoice']}\n${money(r['amount_minor'])} ${r['currency']}\n${r['paid_at']}\n${r['transaction_id']}';
   await showDialog<void>(context:context,builder:(c)=>AlertDialog(title:Text(tr('রসিদ','Receipt')),content:SelectableText(content),actions:[TextButton(onPressed:()async{await Clipboard.setData(ClipboardData(text:content));if(c.mounted)Navigator.pop(c);},child:Text(tr('কপি','Copy'))),TextButton(onPressed:()=>Navigator.pop(c),child:Text(tr('বন্ধ','Close')))]));
  }catch(e){if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(AppFailure.message(e,widget.bn))));}
 }
 @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr('পেমেন্ট','Payments')),actions:[IconButton(onPressed:refresh,icon:const Icon(Icons.refresh))]),body:ListView(padding:const EdgeInsets.all(16),children:[
 Form(key:form,child:Column(children:[TextFormField(controller:name,decoration:InputDecoration(labelText:tr('নাম','Name')),maxLength:120,validator:(v)=>v==null||v.trim().isEmpty?tr('নাম দিন','Enter name'):null),TextFormField(controller:email,keyboardType:TextInputType.emailAddress,decoration:InputDecoration(labelText:tr('ইমেইল','Email')),maxLength:254,validator:(v)=>v==null||!v.contains('@')?tr('ইমেইল দিন','Enter email'):null),if(widget.packageId!=null)FilledButton(onPressed:busy?null:()=>checkout(selected),child:Text(tr('চেকআউট','Checkout')))])),
 if(busy)const LinearProgressIndicator(),
 Text(tr('পেমেন্ট ইতিহাস','Payment history'),style:Theme.of(context).textTheme.titleLarge),
 FutureBuilder<dynamic>(future:history,builder:(c,s){if(s.connectionState!=ConnectionState.done)return const Center(child:CircularProgressIndicator());if(s.hasError)return Text(AppFailure.message(s.error,widget.bn));final result=s.data as Map;final rows=result['data'] as List;return Column(children:[if(rows.isEmpty)Text(tr('কোনো অর্ডার নেই','No orders')),for(final o in rows)Card(child:ListTile(title:Text(money(o['amount_minor'])),subtitle:Text('${o['state']} • ${o['created_at']}'),trailing:o['state']=='paid'?TextButton(onPressed:()=>invoice('${o['id']}'),child:Text(tr('রসিদ','Receipt'))):o['state']=='awaiting_checkout'?TextButton(onPressed:busy?null:()=>checkout('${o['id']}'),child:Text(tr('চালিয়ে যান','Continue'))):null)),Wrap(children:[TextButton(onPressed:page>1?(){page--;refresh();}:null,child:Text(tr('আগের','Previous'))),TextButton(onPressed:result['next_page_url']!=null?(){page++;refresh();}:null,child:Text(tr('পরের','Next')))])]);})]));
}
