import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

// Local-only candidate. No network, analytics, or admin access.
class PrivateNotes extends StatefulWidget {
 final bool bn;
 final String accountId;
 const PrivateNotes({super.key,required this.bn,required this.accountId});
 @override State<PrivateNotes> createState()=>_PrivateNotesState();
}
class _PrivateNotesState extends State<PrivateNotes>{
 final storage=const FlutterSecureStorage();
 List<Map<String,dynamic>> entries=[];
 bool busy=true, failed=false, archived=false;
 String get key=>'private_notes_v1_${widget.accountId}';
 String tr(String b,String e)=>widget.bn?b:e;
 @override void initState(){super.initState();load();}
 Future<void> load()async{try{final raw=await storage.read(key:key);final rows=raw==null?<Map<String,dynamic>>[]:(jsonDecode(raw) as List).map((e)=>Map<String,dynamic>.from(e as Map)).toList();if(mounted)setState((){entries=rows;busy=false;failed=false;});}catch(_){if(mounted)setState((){busy=false;failed=true;});}}
 Future<void> save(List<Map<String,dynamic>> rows)async{if(busy||failed)return;setState(()=>busy=true);try{await storage.write(key:key,value:jsonEncode(rows));if(mounted)setState(()=>entries=rows);}catch(_){if(mounted)ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(tr('সংরক্ষণ হয়নি','Save failed'))));}finally{if(mounted)setState(()=>busy=false);}}
 Future<void> edit([int? index])async{final controller=TextEditingController(text:index==null?'':entries[index]['text'] as String);final result=await showDialog<String>(context:context,builder:(c)=>AlertDialog(title:Text(tr('ব্যক্তিগত নোট','Private note')),content:TextField(controller:controller,maxLength:4000,maxLines:6),actions:[TextButton(onPressed:()=>Navigator.pop(c),child:Text(tr('বাতিল','Cancel'))),FilledButton(onPressed:()=>Navigator.pop(c,controller.text.trim()),child:Text(tr('সংরক্ষণ','Save')))]));controller.dispose();if(!mounted||result==null||result.isEmpty)return;final rows=entries.map((e)=>Map<String,dynamic>.from(e)).toList();if(index==null){if(rows.length>=100){ScaffoldMessenger.of(context).showSnackBar(SnackBar(content:Text(tr('নোটের সীমা পূর্ণ','Note limit reached'))));return;}rows.add({'text':result,'archived':false,'updated':DateTime.now().toUtc().toIso8601String()});}else{rows[index]['text']=result;rows[index]['updated']=DateTime.now().toUtc().toIso8601String();}await save(rows);}
 Future<void> remove(int i)async{final ok=await showDialog<bool>(context:context,builder:(c)=>AlertDialog(title:Text(tr('নোট মুছে ফেলবেন?','Delete note?')),actions:[TextButton(onPressed:()=>Navigator.pop(c,false),child:Text(tr('বাতিল','Cancel'))),FilledButton(onPressed:()=>Navigator.pop(c,true),child:Text(tr('মুছুন','Delete')))]));if(ok==true&&mounted)await save([...entries]..removeAt(i));}
 @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr('আমার নোট','My notes')),actions:[IconButton(onPressed:busy?null:()=>setState(()=>archived=!archived),tooltip:tr('আর্কাইভ','Archive'),icon:Icon(archived?Icons.inbox:Icons.archive_outlined))]),floatingActionButton:busy||failed?null:FloatingActionButton(onPressed:()=>edit(),child:const Icon(Icons.add)),body:busy?const Center(child:CircularProgressIndicator()):failed?Center(child:FilledButton(onPressed:load,child:Text(tr('আবার চেষ্টা','Retry')))):ListView(children:[for(int i=0;i<entries.length;i++)if(entries[i]['archived']==archived)Card(child:ListTile(title:Text(entries[i]['text'] as String),onTap:()=>edit(i),trailing:PopupMenuButton<String>(onSelected:(v){if(v=='delete'){remove(i);}else{final rows=entries.map((e)=>Map<String,dynamic>.from(e)).toList();rows[i]['archived']=!archived;save(rows);}},itemBuilder:(c)=>[PopupMenuItem(value:'archive',child:Text(archived?tr('ফেরত আনুন','Restore'):tr('আর্কাইভ','Archive'))),PopupMenuItem(value:'delete',child:Text(tr('মুছুন','Delete')))])))]));
}
