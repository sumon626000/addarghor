import 'payment_screen.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'member_api.dart';
import '../reliability/app_failure.dart';

class PackageScreen extends StatefulWidget {
  final bool bn;
  final Future<bool> Function()? ensureMember;
  const PackageScreen({super.key, required this.bn,this.ensureMember});
  @override State<PackageScreen> createState()=>_PackageScreenState();
}
class _PackageScreenState extends State<PackageScreen> {
  final client=http.Client();
  late Future<dynamic> data;
  int page=1;
  String tr(String b,String e)=>widget.bn?b:e;
  @override void initState(){super.initState();data=load();}
  Future<dynamic> load()=>MemberApi(client).request('packages',authenticated:false,query:{'page':'$page'});
  void reload([int? next]){setState((){page=next??page;data=load();});}
  String money(dynamic value){final n=int.parse('$value');return '৳${n~/100}.${(n%100).toString().padLeft(2,'0')}';}
  @override void dispose(){client.close();super.dispose();}
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr('সদস্যপদ প্যাকেজ','Membership packages'))),body:FutureBuilder<dynamic>(future:data,builder:(context,s){
    if(s.connectionState!=ConnectionState.done)return const Center(child:CircularProgressIndicator());
    if(s.hasError)return Center(child:Column(mainAxisSize:MainAxisSize.min,children:[Text(AppFailure.message(s.error,widget.bn)),TextButton(onPressed:()=>reload(),child:Text(tr('আবার চেষ্টা','Retry')))]));
    final result=s.data as Map;final rows=result['data'] as List;
    return RefreshIndicator(onRefresh:()async{reload(1);try{await data;}catch(_){}},child:ListView(physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[
      if(rows.isEmpty) Text(tr('কোনো প্যাকেজ পাওয়া যায়নি','No packages available')),
      for(final p in rows) Card(child:Padding(padding:const EdgeInsets.all(20),child:Column(crossAxisAlignment:CrossAxisAlignment.start,children:[
        Text('${p[widget.bn?'title_bn':'title_en']}',style:Theme.of(context).textTheme.titleLarge),
        Text(money(p['price_minor']),style:Theme.of(context).textTheme.headlineMedium),
        Text('${p['duration_days']} ${tr('দিন','days')}'),
        Text('${tr('মোট বুকিং','Total bookings')}: ${p['total_bookings']}'),
        Text('${tr('মাসিক সীমা','Monthly limit')}: ${p['monthly_limit']}'),
        if(result['checkout_enabled']==true && widget.ensureMember!=null) FilledButton(onPressed:()async{if(await widget.ensureMember!() && mounted){await Navigator.of(context).push(MaterialPageRoute(builder:(_)=>PaymentScreen(bn:widget.bn,packageId:int.parse('${p['id']}'))));}},child:Text(tr('কিনুন','Buy'))),
      ]))),
      if(rows.isNotEmpty && result['checkout_enabled']!=true) Text(tr('অনলাইন কেনাকাটা এখনো চালু হয়নি।','Online purchasing is not available yet.')),
      Wrap(alignment:WrapAlignment.center,children:[TextButton(onPressed:page>1?()=>reload(page-1):null,child:Text(tr('আগের পৃষ্ঠা','Previous'))),TextButton(onPressed:result['next_page_url']!=null?()=>reload(page+1):null,child:Text(tr('পরের পৃষ্ঠা','Next')))])
    ]));
  }));
}
