import 'member/payment_screen.dart';
import 'member/package_screen.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'auth/login_screen.dart';
import 'member/member_api.dart';
import 'member/support_screen.dart';
import 'member/booking_screen.dart';
import 'member/member_screen.dart';
import 'dart:async';
import 'release/update_gate.dart';
import 'reliability/safe_read.dart';
import 'reliability/api_base.dart';
import 'reliability/app_failure.dart';
import 'reliability/crash_boundary.dart';
import 'design/motion_widgets.dart';
import 'design/adda_theme.dart';
import 'design/brand_motion.dart';
import 'music/music_screen.dart';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

void main() { WidgetsFlutterBinding.ensureInitialized(); CrashBoundary.install(); runApp(const AddaApp()); }
class AddaApp extends StatefulWidget {
  const AddaApp({super.key});
  @override State<AddaApp> createState() => _AddaAppState();
}
class _AddaAppState extends State<AddaApp> with WidgetsBindingObserver {
  int generation = 0;
  bool failedRead = false;
  @override void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed && mounted) { if(failedRead) refresh(); validateSession(); }
  }
  final storage = const FlutterSecureStorage();
  bool bn = true;
  bool preferenceFailed = false;
  bool previousFault = false;
  int tab = 0;
  ThemeMode mode = ThemeMode.system;
  late Future<dynamic> data;
  final client = http.Client();
  String tr(String b, String e) => bn ? b : e;
  @override void initState() { super.initState(); WidgetsBinding.instance.addObserver(this); data = load(); restore(); recoverFault(); validateSession(); }
  Future<void> recoverFault() async {
    try { final fault=await CrashBoundary.previousFault(); if(mounted) setState(()=>previousFault=fault); } catch (_) { if(mounted) setState(()=>preferenceFailed=true); }
  }
  Future<void> restore() async {
    try { final locale = await storage.read(key:'locale'); final theme = await storage.read(key:'theme');
      if (!mounted) return; setState(() { bn = locale != 'en'; mode = theme == 'dark' ? ThemeMode.dark : theme == 'light' ? ThemeMode.light : ThemeMode.system; data = load(); });
    } catch (_) { if(mounted) setState(()=>preferenceFailed=true); }
  }
  Future<dynamic> load() async {
    final uri = configuredApiBase();
    final request = ++generation;
    final selected = tab;
    failedRead = false;
    final endpoint = ['home','events','books'][selected];
    try {
      final response = await safeRead(client, uri.replace(path:'${uri.path.replaceFirst(RegExp(r"/$"), "")}/api/$endpoint',queryParameters: selected == 0 ? {'locale':bn?'bn':'en'} : null), cancelled:()=>!mounted || request != generation);
      if(response.statusCode != 200) throw AppFailure.response(response);
      final body = jsonDecode(response.body) as Map;
      return body[['cards','events','data'][selected]] as List;
    } catch (e) {
      if (mounted && request == generation) failedRead = e is http.ClientException || e is TimeoutException || (e is AppFailure && {502,503,504}.contains(e.status));
      rethrow;
    }
  }
  bool checkingSession = false, accountBusy = false;
  bool? sessionValid;
  Future<void> validateSession() async {
    if(checkingSession || accountBusy || !mounted)return;
    checkingSession=true;
    try {
      final token=await storage.read(key:'session_token');
      if(token==null){if(mounted)setState(()=>sessionValid=false);return;}
      try {
        await MemberApi(client).request('me');
        if(mounted && await storage.read(key:'session_token')==token && mounted)setState(()=>sessionValid=true);
      } on AppFailure catch(e){
        if(e.status!=401)rethrow;
        if(await storage.read(key:'session_token')==token){
          await storage.delete(key:'session_token');
          if(mounted)setState(()=>sessionValid=false);
        }
      }
    }catch(_){if(mounted)setState(()=>sessionValid=null);}
    finally{checkingSession=false;}
  }
  Future<bool> ensureMember(BuildContext c) async {
    if(accountBusy || checkingSession)return false;
    accountBusy=true;
    try {
      final token=await storage.read(key:'session_token');
      if(token!=null){
        try{await MemberApi(client).request('me');if(mounted)setState(()=>sessionValid=true);return c.mounted;}
        on AppFailure catch(e){if(e.status!=401)rethrow;await storage.delete(key:'session_token');}
      }
      if(!c.mounted)return false;
      final ok=await Navigator.of(c).push(addaRoute(LoginScreen(bn:bn)));
      if(mounted)setState(()=>sessionValid=ok==true);
      return ok==true && c.mounted;
    }catch(e){if(c.mounted)ScaffoldMessenger.of(c).showSnackBar(SnackBar(content:Text(AppFailure.message(e,bn))));return false;}
    finally{accountBusy=false;}
  }
  Future<void> openSection(BuildContext c,String section) async {
    if(section!='faq' && section!='packages' && !await ensureMember(c))return;
    if(!c.mounted)return;
    await Navigator.of(c).push(addaRoute(section=='payments'?PaymentScreen(bn:bn):section=='packages'?PackageScreen(bn:bn,ensureMember:()=>ensureMember(c)):section=='booking'?BookingScreen(bn:bn):section=='support'?SupportScreen(bn:bn):section=='music'?MusicScreen(bn:bn):MemberScreen(bn:bn,section:section)));
    validateSession();
  }
  Future<void> account(BuildContext c) async {
    if(accountBusy || checkingSession)return;
    try {if(await storage.read(key:'session_token')==null){if(c.mounted)await ensureMember(c);return;}} catch(e){if(c.mounted)ScaffoldMessenger.of(c).showSnackBar(SnackBar(content:Text(AppFailure.message(e,bn))));return;}
    if(!c.mounted || accountBusy || checkingSession)return;
    accountBusy=true;
    try {
      final confirmed=await showDialog<bool>(context:c,builder:(d)=>AlertDialog(title:Text(tr('লগআউট করবেন?','Sign out?')),actions:[TextButton(onPressed:()=>Navigator.pop(d,false),child:Text(tr('না','Cancel'))),FilledButton(onPressed:()=>Navigator.pop(d,true),child:Text(tr('লগআউট','Sign out')))]));
      if(confirmed!=true)return;
      try {await MemberApi(client).request('auth/logout',method:'POST');} on AppFailure catch(e){if(e.status!=401)rethrow;}
      await storage.delete(key:'session_token');
      if(mounted)setState(()=>sessionValid=false);
      if(Firebase.apps.isNotEmpty)await FirebaseAuth.instance.signOut();
      if(c.mounted)ScaffoldMessenger.of(c).showSnackBar(SnackBar(content:Text(tr('লগআউট হয়েছে','Signed out'))));
    }catch(e){if(c.mounted)ScaffoldMessenger.of(c).showSnackBar(SnackBar(content:Text(AppFailure.message(e,bn))));}
    finally{accountBusy=false;}
  }
  void refresh() => setState(() => data = load());
  Future<void> preference(String key,String value) async {
    try { await storage.write(key:key,value:value); } catch (_) { if(mounted) setState(() => preferenceFailed = true); }
  }
  @override void dispose() { generation++; WidgetsBinding.instance.removeObserver(this); client.close(); super.dispose(); }
  @override Widget build(BuildContext context) => MaterialApp(
    locale: Locale(bn ? 'bn' : 'en'), supportedLocales: const [Locale('bn'), Locale('en')],
    localizationsDelegates: GlobalMaterialLocalizations.delegates, themeMode:mode,
    theme: addaTheme(Brightness.light),
    darkTheme: addaTheme(Brightness.dark),
    home: UpdateGate(bn:bn, child:Scaffold(appBar: AppBar(title: Text(tr('আড্ডার ঘর','Adda Er Ghor')), actions: [Builder(builder:(c)=>IconButton(tooltip:tr('লগইন / লগআউট','Sign in / out'),icon:Icon(sessionValid==true?Icons.account_circle:Icons.account_circle_outlined),onPressed:()=>account(c))),Builder(builder:(c)=>PopupMenuButton<String>(onSelected:(section)=>openSection(c,section),itemBuilder:(c)=>[PopupMenuItem(value:'packages',child:Text(tr('সদস্যপদ','Membership'))),PopupMenuItem(value:'payments',child:Text(tr('পেমেন্ট','Payments'))),PopupMenuItem(value:'booking',child:Text(tr('বুকিং','Booking'))),PopupMenuItem(value:'profile',child:Text(tr('প্রোফাইল','Profile'))),PopupMenuItem(value:'support',child:Text(tr('সহায়তা','Support'))),PopupMenuItem(value:'faq',child:Text(tr('সাধারণ প্রশ্ন','FAQ'))),PopupMenuItem(value:'notifications',child:Text(tr('নোটিফিকেশন','Notifications')))])),Builder(builder:(c)=>IconButton(tooltip:tr('সংগীত','Music'),icon:const Icon(Icons.music_note),onPressed:()=>openSection(c,'music'))),TextButton(onPressed: () {setState(() {bn=!bn;data=load();}); preference('locale',bn?'bn':'en');}, child: Text(bn ? 'English' : 'বাংলা')), IconButton(tooltip:tr('থিম','Theme'),onPressed:(){setState(()=>mode=mode==ThemeMode.dark?ThemeMode.light:ThemeMode.dark);preference('theme',mode==ThemeMode.dark?'dark':'light');},icon:const Icon(Icons.contrast))]),
      body: FutureBuilder<dynamic>(future:data,builder:(context,snapshot){
        if(snapshot.connectionState!=ConnectionState.done)return Center(child:SingleChildScrollView(child:Column(mainAxisAlignment:MainAxisAlignment.center,children:[BrandLoading(label:tr('তথ্য আসছে','Loading content')),CatalogSkeleton(label:tr('তথ্য আসছে','Loading content'))])));
        if(snapshot.hasError)return Center(child:SingleChildScrollView(padding:const EdgeInsets.all(16),child:Column(mainAxisSize:MainAxisSize.min,children:[Text(AppFailure.message(snapshot.error,bn),textAlign:TextAlign.center),if(snapshot.error is AppFailure && (snapshot.error as AppFailure).reference != null) Text((snapshot.error as AppFailure).reference!),FilledButton(onPressed:refresh,child:Text(tr('আবার চেষ্টা','Retry')))])));
        final rows=snapshot.data as List;
        return RefreshIndicator(onRefresh:() async {refresh();try{await data;}catch(_){}},child:ListView(physics:const AlwaysScrollableScrollPhysics(),padding:const EdgeInsets.all(16),children:[if(previousFault) ListTile(title:Text(tr('আগের সেশনে সমস্যা হয়েছিল।','A previous session encountered an error.')),trailing:TextButton(onPressed:() async {try{await CrashBoundary.acknowledge();if(mounted)setState(()=>previousFault=false);}catch(_){if(mounted)setState(()=>preferenceFailed=true);}},child:Text(tr('বন্ধ করুন','Dismiss')))),if(preferenceFailed) Text(tr('সেটিংস সংরক্ষণ হয়নি','Preference not saved')),if(tab==0) ...[Image.asset('assets/brand/brand_logo.png',height:120),Text(tr('মানুষের কাছে ফেরার ঘর','A place to reconnect'),textAlign:TextAlign.center)],if(rows.isEmpty) Padding(padding:const EdgeInsets.all(24),child:Text(tr('এখনো কোনো তথ্য নেই','Nothing available yet'))),for(final item in rows) Card(child:ListTile(title:Text('${tab==1?item[bn?'title_bn':'title_en']:item['title']}'),subtitle:tab==1?Text('${tr('খালি আসন','Available seats')}: ${int.parse('${item['capacity']}')-int.parse('${item['occupied']}')}'):tab==2?Text('${item['format']} • ${item['page_count']} ${tr('পৃষ্ঠা','pages')} • ৳${int.parse('${item['price_minor']}')/100}'):null))]));
      }),bottomNavigationBar:NavigationBar(selectedIndex:tab,onDestinationSelected:(i)=>setState((){tab=i;data=load();}),destinations:[NavigationDestination(icon:const Icon(Icons.home_outlined),label:tr('হোম','Home')),NavigationDestination(icon:const Icon(Icons.event_outlined),label:tr('আড্ডা','Events')),NavigationDestination(icon:const Icon(Icons.menu_book_outlined),label:tr('বই','Books'))]))));
}
