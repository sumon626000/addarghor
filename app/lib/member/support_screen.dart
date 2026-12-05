import 'dart:math';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'member_api.dart';
import '../reliability/app_failure.dart';

String ticketRequestId() {
  final r = Random.secure();
  final b = List.generate(16, (_) => r.nextInt(256));
  b[6] = (b[6] & 15) | 64;
  b[8] = (b[8] & 63) | 128;
  final h = b.map((v) => v.toRadixString(16).padLeft(2, '0')).join();
  return '${h.substring(0,8)}-${h.substring(8,12)}-${h.substring(12,16)}-${h.substring(16,20)}-${h.substring(20)}';
}

class SupportScreen extends StatefulWidget {
  final bool bn;
  final int? ticketId;
  const SupportScreen({super.key, required this.bn, this.ticketId});
  @override State<SupportScreen> createState() => _SupportScreenState();
}
class _SupportScreenState extends State<SupportScreen> {
  final client = http.Client();
  late final api = MemberApi(client);
  final subject = TextEditingController();
  final body = TextEditingController();
  late Future<dynamic> data;
  int page = 1;
  bool busy = false;
  String? pendingId;
  Map<String,dynamic>? pendingPayload;
  String t(String b,String e) => widget.bn ? b : e;
  String get path => widget.ticketId == null ? 'tickets' : 'tickets/${widget.ticketId}';
  Future<dynamic> load() => api.request(path,query:{'page':'$page'});
  @override void initState(){super.initState();data=load();}
  void refresh(){setState(()=>data=load());}
  Future<void> send({bool reopen=false}) async {
    if(busy)return;
    if(!reopen && pendingPayload==null){
      final text=body.text.trim(), title=subject.text.trim();
      if(text.isEmpty || text.length>4000 || (widget.ticketId==null && (title.isEmpty || title.length>160)))return;
      pendingId=ticketRequestId();
      pendingPayload={'request_id':pendingId,'body':text,if(widget.ticketId==null)'subject':title};
    }
    setState(()=>busy=true);
    try {
      await api.request(reopen?'$path/reopen':widget.ticketId==null?path:'$path/reply',method:'POST',body:reopen?null:pendingPayload);
      if(!mounted)return;
      if(!reopen){pendingId=null;pendingPayload=null;subject.clear();body.clear();}
      page=1;refresh();
    } catch(e){
      if(mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text('${AppFailure.message(e,widget.bn)} ${t('আবার পাঠালে একই অনুরোধ ব্যবহার হবে।','Retry uses the same request.')}')));
    } finally {if(mounted)setState(()=>busy=false);}
  }
  @override void dispose(){client.close();subject.dispose();body.dispose();super.dispose();}
  @override Widget build(BuildContext context)=>Scaffold(
    appBar:AppBar(title:Text(t('সহায়তা','Support')),actions:[IconButton(onPressed:busy?null:refresh,icon:const Icon(Icons.refresh))]),
    body:FutureBuilder<dynamic>(future:data,builder:(c,s){
      if(s.connectionState!=ConnectionState.done)return const Center(child:CircularProgressIndicator());
      if(s.hasError)return Center(child:TextButton(onPressed:refresh,child:Text('${AppFailure.message(s.error,widget.bn)} — ${t('আবার চেষ্টা','Retry')}')));
      final d=s.data as Map;
      final detail=widget.ticketId!=null;
      final ticket=detail?d['ticket'] as Map:null;
      final pag=detail?d['messages'] as Map:d;
      final rows=pag['data'] as List;
      final state=ticket?['state'];
      final writable=!detail||!['resolved','closed'].contains(state);
      return ListView(padding:const EdgeInsets.all(16),children:[
        if(detail) ListTile(title:Text('${ticket!['subject']}'),subtitle:Text('$state')),
        if(rows.isEmpty)Text(t('কোনো তথ্য নেই','Nothing available')),
        for(final row in rows) Card(child:ListTile(title:Text('${row[detail?'body':'subject']}'),subtitle:Text('${row[detail?'actor':'state']} · ${row['created_at']}'),onTap:detail||busy?null:() async {await Navigator.push(context,MaterialPageRoute(builder:(_)=>SupportScreen(bn:widget.bn,ticketId:int.parse('${row['id']}'))));if(mounted)refresh();})),
        Row(mainAxisAlignment:MainAxisAlignment.spaceBetween,children:[TextButton(onPressed:page>1&&!busy?(){page--;refresh();}:null,child:Text(t('আগের','Previous'))),Text('$page'),TextButton(onPressed:pag['next_page_url']!=null&&!busy?(){page++;refresh();}:null,child:Text(t('পরের','Next')))]),
        if(state=='resolved') FilledButton(onPressed:busy||pendingPayload!=null?null:()=>send(reopen:true),child:Text(t('আবার খুলুন','Reopen'))),
        if(writable||pendingPayload!=null)...[
          if(!detail)TextField(controller:subject,enabled:!busy&&pendingPayload==null,maxLength:160,decoration:InputDecoration(labelText:t('বিষয়','Subject'))),
          TextField(controller:body,enabled:!busy&&pendingPayload==null,maxLength:4000,minLines:3,maxLines:6,decoration:InputDecoration(labelText:t('বার্তা','Message'))),
          FilledButton(onPressed:busy?null:()=>send(),child:Text(pendingPayload!=null?t('একই অনুরোধ আবার পাঠান','Retry same request'):t('পাঠান','Send'))),
          if(pendingPayload!=null)Text(t('অনুরোধের ফল নিশ্চিত না হওয়া পর্যন্ত লেখা পরিবর্তন করবেন না।','Do not change the message until the request outcome is known.')),
        ],
      ]);
    }));
}
