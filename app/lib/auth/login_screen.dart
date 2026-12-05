import 'package:flutter/material.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import '../member/member_api.dart';
import '../reliability/app_failure.dart';
import 'phone_identity.dart';

class LoginScreen extends StatefulWidget {
  final bool bn;
  const LoginScreen({super.key, required this.bn});
  @override State<LoginScreen> createState() => _LoginScreenState();
}
class _LoginScreenState extends State<LoginScreen> {
  final phone = TextEditingController(), otp = TextEditingController();
  final client = http.Client();
  late final api = MemberApi(client);
  String? verification, error;
  bool busy = false, exchanging = false;
  DateTime? sentAt;
  int attempt=0;
  String tr(String b,String e)=>widget.bn?b:e;
  void fail(Object e) { if(mounted) setState(() {busy=false; error=e is FirebaseAuthException ? tr('যাচাই ব্যর্থ। নম্বর বা কোড যাচাই করে আবার চেষ্টা করুন।','Verification failed. Check your number or code and retry.') : AppFailure.message(e,widget.bn);}); }
  Future<void> send() async {
    if(busy || exchanging)return;
    if(sentAt!=null && DateTime.now().difference(sentAt!).inSeconds<60){setState(()=>error=tr('৬০ সেকেন্ড পরে আবার চেষ্টা করুন।','Try again after 60 seconds.'));return;}
    String number;
    try {number=normalizeBangladeshPhone(phone.text);}catch(_){setState(()=>error=tr('সঠিক বাংলাদেশি মোবাইল নম্বর দিন।','Enter a valid Bangladesh phone number.'));return;}
    final current=++attempt;
    setState((){busy=true;error=null;verification=null;sentAt=DateTime.now();});
    try {
      if(Firebase.apps.isEmpty) await Firebase.initializeApp();
      if(!mounted)return;
      await FirebaseAuth.instance.verifyPhoneNumber(phoneNumber:number,timeout:const Duration(seconds:60),
        verificationCompleted:(credential){if(mounted && current==attempt) complete(credential);},
        verificationFailed:(e){if(mounted && current==attempt && !exchanging)fail(e);},
        codeSent:(id,_) {if(mounted && current==attempt && !exchanging)setState((){verification=id;sentAt=DateTime.now();busy=false;});},
        codeAutoRetrievalTimeout:(id){if(mounted && current==attempt && !exchanging)setState((){verification=id;busy=false;});});
    }catch(e){fail(e);}
  }
  Future<void> complete(PhoneAuthCredential credential) async {
    if(exchanging || !mounted)return;
    setState((){exchanging=true;busy=true;error=null;});
    try {
      final result=await FirebaseAuth.instance.signInWithCredential(credential);
      final token=await result.user?.getIdToken(true);
      if(token==null)throw StateError('identity');
      final response=await api.request('auth/exchange',method:'POST',authenticated:false,body:{'id_token':token});
      final session=response['token'];
      if(session is! String || !RegExp(r'^[a-f0-9]{64}$').hasMatch(session))throw StateError('session');
      await api.storage.write(key:'session_token',value:session);
      if(mounted){attempt++;Navigator.of(context).pop(true);}
    }catch(e){fail(e);}finally{if(mounted)setState((){exchanging=false;busy=false;});}
  }
  @override void dispose(){attempt++;phone.dispose();otp.dispose();client.close();super.dispose();}
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr('লগইন','Sign in'))),body:ListView(padding:const EdgeInsets.all(24),children:[
    Image.asset('assets/brand/brand_logo.png',height:100),
    TextField(controller:phone,enabled:!busy&&verification==null,keyboardType:TextInputType.phone,decoration:InputDecoration(labelText:tr('মোবাইল নম্বর','Phone number'))),
    if(verification!=null)TextField(controller:otp,enabled:!busy,keyboardType:TextInputType.number,maxLength:6,decoration:InputDecoration(labelText:tr('যাচাই কোড','Verification code'))),
    if(error!=null)Padding(padding:const EdgeInsets.all(12),child:Text(error!,style:TextStyle(color:Theme.of(context).colorScheme.error))),
    if(busy)const LinearProgressIndicator(),
    FilledButton(onPressed:busy?null:verification==null?send:(){if(!RegExp(r'^\d{6}$').hasMatch(otp.text.trim())){setState(()=>error=tr('৬ সংখ্যার কোড দিন।','Enter the six-digit code.'));return;}complete(PhoneAuthProvider.credential(verificationId:verification!,smsCode:otp.text.trim()));},child:Text(verification==null?tr('কোড পাঠান','Send code'):tr('লগইন করুন','Sign in'))),
    if(verification!=null)TextButton(onPressed:busy?null:send,child:Text(tr('আবার কোড পাঠান','Resend code'))),
    OutlinedButton(
      onPressed: busy ? null : () => Navigator.of(context).pop(false),
      child: Text(tr('অতিথি হিসেবে চালিয়ে যান', 'Continue as guest')),
    ),
  ]));
}
