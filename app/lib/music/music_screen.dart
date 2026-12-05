import '../design/motion_widgets.dart';
import '../reliability/api_base.dart';
import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:just_audio/just_audio.dart';
import 'package:audio_session/audio_session.dart';

class MusicScreen extends StatefulWidget {
  final bool bn;
  const MusicScreen({super.key, required this.bn});
  @override State<MusicScreen> createState()=>_MusicScreenState();
}
class _MusicScreenState extends State<MusicScreen> {
  final player=AudioPlayer();
  final client=http.Client();
  final storage=const FlutterSecureStorage();
  List<dynamic> tracks=[];
  int index=0;
  bool busy=false, shuffle=false, repeat=false;
  String? error;
  Timer? expiry,sleep;
  StreamSubscription? completion;
  String tr(String b,String e)=>widget.bn?b:e;
  Future<dynamic> request(String path,{bool post=false}) async {
    final base = configuredApiBase();
    final token=await storage.read(key:'session_token');
    if(token==null) throw StateError('login_required');
    final uri=base.replace(path:'${base.path.replaceFirst(RegExp(r"/$"),"")}/api/$path');
    final headers={'Accept':'application/json','Authorization':'Bearer $token'};
    final res=await (post?client.post(uri,headers:headers):client.get(uri,headers:headers)).timeout(const Duration(seconds:15));
    if(res.statusCode!=200) throw StateError('access_denied');
    return jsonDecode(res.body);
  }
  @override void initState(){super.initState();load();completion=player.processingStateStream.listen((s){if(s==ProcessingState.completed&&!busy&&mounted){if(repeat){start(index);}else if(index+1<tracks.length||shuffle){next();}}});}
  Future<void> load() async {if(busy)return;setState((){busy=true;error=null;});try{final data=await request('tracks');if(mounted)setState(()=>tracks=data['data'] as List);}catch(_){if(mounted)setState(()=>error=tr('লগইন, সদস্যপদ ও সংযোগ যাচাই করুন','Check login, membership and connection'));}finally{if(mounted)setState(()=>busy=false);}}
  Future<void> start(int i) async {if(busy||i<0||i>=tracks.length)return;setState((){busy=true;error=null;});try{expiry?.cancel();await player.stop();final session=await AudioSession.instance;await session.configure(AudioSessionConfiguration.music());final grant=await request('tracks/${tracks[i]['id']}/grant',post:true);final uri=Uri.parse(grant['url'] as String);if(uri.scheme!='https')throw StateError('invalid_stream');final remaining=DateTime.fromMillisecondsSinceEpoch((grant['expires_at'] as int)*1000).difference(DateTime.now());if(remaining<=Duration.zero)throw StateError('expired');expiry=Timer(remaining,(){player.stop();if(mounted)setState(()=>error=tr('অনুমতি পুনরায় যাচাই করুন','Renew playback access'));});await player.setUrl(uri.toString());if(!mounted)return;setState(()=>index=i);unawaited(player.play().catchError((Object e){if(mounted)setState(()=>error=tr('অডিও চালানো যায়নি','Playback failed'));}));}catch(_){await player.stop();if(mounted)setState(()=>error=tr('গান চালানো যায়নি','Unable to play track'));}finally{if(mounted)setState(()=>busy=false);}}
  void next(){if(tracks.isEmpty)return;final candidates=List.generate(tracks.length,(i)=>i)..remove(index);candidates.shuffle();start(shuffle&&candidates.isNotEmpty?candidates.first:(index+1)%tracks.length);}
  @override void dispose(){expiry?.cancel();sleep?.cancel();completion?.cancel();client.close();player.dispose();super.dispose();}
  @override Widget build(BuildContext context)=>Scaffold(appBar:AppBar(title:Text(tr('সংগীত','Music')),actions:[IconButton(onPressed:busy?null:load,icon:const Icon(Icons.refresh))]),body:Column(children:[if(busy)const LinearProgressIndicator(),if(error!=null)Padding(padding:const EdgeInsets.all(12),child:Text(error!)),Expanded(child:ListView.builder(itemCount:tracks.length,itemBuilder:(c,i)=>ListTile(leading:const Icon(Icons.music_note),title:Text('${tracks[i]['title']}'),subtitle:Text('${tracks[i]['artist']}'),onTap:busy?null:()=>start(i)))),if(tracks.isNotEmpty)StreamBuilder<bool>(stream:player.playingStream,builder:(c,s)=>PulseDecoration(kind:'wave',active:s.data==true)),if(tracks.isNotEmpty)Card(child:Padding(padding:const EdgeInsets.all(12),child:Column(children:[Text('${tracks[index.clamp(0,tracks.length-1).toInt()]['title']}'),StreamBuilder<Duration>(stream:player.positionStream,builder:(c,s){final max=(player.duration?.inMilliseconds??0).toDouble();return Slider(max:max>0?max:1,value:(s.data?.inMilliseconds??0).toDouble().clamp(0,max>0?max:1).toDouble(),onChanged:max>0?(v)=>player.seek(Duration(milliseconds:v.toInt())):null);}),Wrap(alignment:WrapAlignment.center,children:[IconButton(tooltip:tr('আগের গান','Previous'),onPressed:busy?null:()=>start((index-1+tracks.length)%tracks.length),icon:const Icon(Icons.skip_previous)),StreamBuilder<bool>(stream:player.playingStream,builder:(c,s)=>IconButton(onPressed:busy?null:()=>s.data==true?player.pause():start(index),icon:Icon(s.data==true?Icons.pause:Icons.play_arrow))),IconButton(onPressed:busy?null:next,icon:const Icon(Icons.skip_next)),IconButton(isSelected:shuffle,onPressed:()=>setState(()=>shuffle=!shuffle),icon:const Icon(Icons.shuffle)),IconButton(isSelected:repeat,onPressed:()=>setState(()=>repeat=!repeat),icon:const Icon(Icons.repeat)),PopupMenuButton<int>(icon:const Icon(Icons.timer),onSelected:(m){sleep?.cancel();if(m>0)sleep=Timer(Duration(minutes:m),()=>player.stop());},itemBuilder:(c)=>[for(final m in [0,15,30,60])PopupMenuItem(value:m,child:Text(m==0?tr('বন্ধ','Off'):'$m min'))])])])))]));
}
