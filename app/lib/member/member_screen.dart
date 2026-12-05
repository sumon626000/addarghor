import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'member_api.dart';
import '../reliability/app_failure.dart';

class MemberScreen extends StatefulWidget {
  final bool bn;
  final String section;
  const MemberScreen({super.key,required this.bn,required this.section});
  @override State<MemberScreen> createState()=>_MemberScreenState();
}
class _MemberScreenState extends State<MemberScreen>{
  final client=http.Client();
  late final api=MemberApi(client);
  late Future<dynamic> data;
  int page=1;
  bool busy=false;
  String t(String b,String e)=>widget.bn?b:e;
  String get endpoint=>switch(widget.section){'profile'=>'me/profile','faq'=>'faq',_=>'notifications'};
  Future<dynamic> load()=>api.request(endpoint,authenticated:widget.section!='faq',query:{'locale':widget.bn?'bn':'en','page':'$page'});
  @override void initState(){super.initState();data=load();}
  void refresh()=>setState(()=>data=load());
  Future<void> mutate(String path,String method,[Map<String,dynamic>? body]) async {
    if(busy)return;
    setState(()=>busy=true);
    try{await api.request(path,method:method,body:body);if(mounted)refresh();}
    catch(e){if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(AppFailure.message(e,widget.bn))));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  Future<void> edit(String current) async {
    var value=current;
    final result=await showDialog<String>(context:context,builder:(c)=>AlertDialog(title:Text(t('ডাকনাম পরিবর্তন','Edit nickname')),content:TextFormField(initialValue:current,maxLength:80,onChanged:(v)=>value=v),actions:[TextButton(onPressed:()=>Navigator.pop(c),child:Text(t('বাতিল','Cancel'))),FilledButton(onPressed:()=>Navigator.pop(c,value.trim()),child:Text(t('সংরক্ষণ','Save')))]));
    if(!mounted||result==null||result.isEmpty)return;
    await mutate('me/profile','PATCH',{'nickname':result});
  }
  @override void dispose(){client.close();super.dispose();}
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(switch(widget.section){'profile'=>t('প্রোফাইল','Profile'),'faq'=>t('সাধারণ প্রশ্ন','FAQ'),_=>t('নোটিফিকেশন','Notifications')}),actions:[IconButton(onPressed:busy?null:refresh,icon:const Icon(Icons.refresh))]),body:FutureBuilder<dynamic>(future:data,builder:(c,s){
    if(s.connectionState!=ConnectionState.done)return const Center(child:CircularProgressIndicator());
    if(s.hasError)return Center(child:Padding(padding:const EdgeInsets.all(16),child:Column(mainAxisSize:MainAxisSize.min,children:[Text(AppFailure.message(s.error,widget.bn)),TextButton(onPressed:refresh,child:Text(t('আবার চেষ্টা','Retry')))])));
    final d=s.data as Map;
    if(widget.section=='profile'){
      final p=d['profile'] as Map;
      return ListView(padding:const EdgeInsets.all(16),children:[ListTile(title:Text('${p['nickname']??''}'),subtitle:Text('${p['phone']}'),trailing:IconButton(onPressed:busy?null:()=>edit('${p['nickname']??''}'),icon:const Icon(Icons.edit))),Text('${p['account_state']}'),for(final m in d['memberships'] as List) Card(child:ListTile(title:Text('${m['package_version']}'),subtitle:Text('${m['starts_at']} — ${m['ends_at']}')))]);
    }
    final rows=d['data'] as List;
    return ListView(padding:const EdgeInsets.all(16),children:[if(widget.section=='notifications')TextButton(onPressed:busy?null:()=>mutate('notifications/read-all','PUT'),child:Text(t('সব পড়া হয়েছে','Mark all read'))),if(rows.isEmpty)Text(t('কোনো তথ্য নেই','Nothing available')),for(final r in rows) Card(child:widget.section=='faq'?ExpansionTile(title:Text('${r['question']}'),children:[Padding(padding:const EdgeInsets.all(16),child:Text('${r['answer']}'))]):ListTile(title:Text('${r['title']}'),subtitle:Text('${r['body']}'),trailing:r['read_at']==null?IconButton(tooltip:t('পড়া হয়েছে','Mark read'),onPressed:busy?null:()=>mutate('notifications/${r['id']}/read','PUT'),icon:const Icon(Icons.mark_email_read)):null)),Row(mainAxisAlignment:MainAxisAlignment.spaceBetween,children:[TextButton(onPressed:page>1&&!busy?(){page--;refresh();}:null,child:Text(t('আগের','Previous'))),Text('$page'),TextButton(onPressed:d['next_page_url']!=null&&!busy?(){page++;refresh();}:null,child:Text(t('পরের','Next')))])]);
  }));
}
