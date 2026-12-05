import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'member_api.dart';
import '../reliability/app_failure.dart';

class BookingScreen extends StatefulWidget {
  final bool bn;
  const BookingScreen({super.key, required this.bn});
  @override State<BookingScreen> createState()=>_BookingScreenState();
}
class _BookingScreenState extends State<BookingScreen> {
  final client=http.Client();
  late final api=MemberApi(client);
  late Future<dynamic> data;
  bool history=false, busy=false;
  int page=1;
  String t(String b,String e)=>widget.bn?b:e;
  Future<dynamic> load()=>api.request(history?'me/bookings':'events',authenticated:history,query:history?{'page':'$page'}:null);
  @override void initState(){super.initState();data=load();}
  void refresh()=>setState(()=>data=load());
  @override void dispose(){client.close();super.dispose();}
  Future<void> reserve(Map event) async {
    if(busy)return;
    setState(()=>busy=true);
    try {
      final yes=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(title:Text(t('বুকিং নিশ্চিত করুন','Confirm booking')),content:Text('${event[widget.bn?'title_bn':'title_en']}'),actions:[TextButton(onPressed:()=>Navigator.pop(c,false),child:Text(t('ফিরুন','Back'))),FilledButton(onPressed:()=>Navigator.pop(c,true),child:Text(t('নিশ্চিত','Confirm')))]));
      if(yes!=true||!mounted)return;
      final result=await api.request('events/${event['id']}/bookings',method:'POST') as Map;
      if(!mounted)return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text('${t('বুকিং অবস্থা','Booking status')}: ${result['state']} #${result['booking_id']}')));
      setState((){history=true;page=1;data=load();});
    } catch(e){if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text('${AppFailure.message(e,widget.bn)} ${t('আবার বুকিংয়ের আগে ইতিহাস দেখুন।','Check history before booking again.')}')));}
    finally{if(mounted)setState(()=>busy=false);}
  }
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(t('আড্ডা বুকিং','Event booking')),actions:[IconButton(onPressed:busy?null:refresh,icon:const Icon(Icons.refresh))]),body:Column(children:[Wrap(children:[ChoiceChip(label:Text(t('আসন্ন','Upcoming')),selected:!history,onSelected:busy?null:(_)=>setState((){history=false;page=1;data=load();})),ChoiceChip(label:Text(t('আমার বুকিং','My bookings')),selected:history,onSelected:busy?null:(_)=>setState((){history=true;page=1;data=load();}))]),Expanded(child:FutureBuilder<dynamic>(future:data,builder:(c,s){if(s.connectionState!=ConnectionState.done)return const Center(child:CircularProgressIndicator());if(s.hasError)return Center(child:TextButton(onPressed:refresh,child:Text('${AppFailure.message(s.error,widget.bn)} ${t('আবার চেষ্টা','Retry')}')));final d=s.data as Map;final rows=(history?d['bookings']['data']:d['events']) as List;return RefreshIndicator(onRefresh:() async {refresh();await data;},child:ListView(physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[if(rows.isEmpty)Text(t('কোনো বুকিং বা অনুষ্ঠান নেই','No bookings or events')),for(final r in rows)Card(child:ListTile(title:Text(history?'#${r['id']} — ${r['state']}':'${r[widget.bn?'title_bn':'title_en']}'),subtitle:Text(history?'${t('অনুষ্ঠান','Event')} #${r['event_id']}':'${t('খালি আসন','Seats available')}: ${(int.parse('${r['capacity']}')-int.parse('${r['occupied']}')).clamp(0,1000000)}'),trailing:history?null:FilledButton(onPressed:busy||int.parse('${r['occupied']}')>=int.parse('${r['capacity']}')?null:()=>reserve(r as Map),child:Text(t('বুকিং','Book'))))),if(history)Wrap(children:[TextButton(onPressed:page>1&&!busy?(){page--;refresh();}:null,child:Text(t('আগের','Previous'))),TextButton(onPressed:d['bookings']['next_page_url']!=null&&!busy?(){page++;refresh();}:null,child:Text(t('পরের','Next')))])]));}))]));
}
