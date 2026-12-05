import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

bool motionAllowed(BuildContext context) => !MediaQuery.disableAnimationsOf(context);

class MotionReveal extends StatelessWidget {
  const MotionReveal({super.key, required this.child});
  final Widget child;
  @override Widget build(BuildContext context) => TweenAnimationBuilder<double>(
    tween: Tween(begin: 0, end: 1), duration: motionAllowed(context) ? const Duration(milliseconds: 300) : Duration.zero,
    builder: (_, v, content) => Opacity(opacity: v, child: Transform.translate(offset: Offset(0, 12*(1-v)), child: content)), child: child);
}

class PulseDecoration extends StatefulWidget {
  const PulseDecoration({super.key, required this.kind, this.active = true});
  final String kind;
  final bool active;
  @override State<PulseDecoration> createState()=>_PulseDecorationState();
}
class _PulseDecorationState extends State<PulseDecoration> with SingleTickerProviderStateMixin {
  late final AnimationController controller = AnimationController(vsync:this,duration:const Duration(milliseconds:1400));
  void sync() {
    if (widget.active && motionAllowed(context) && TickerMode.valuesOf(context).enabled) {
      if (!controller.isAnimating) controller.repeat();
    } else {
      controller.stop();
      controller.value = 0;
    }
  }
  @override void didChangeDependencies(){super.didChangeDependencies();sync();}
  @override void didUpdateWidget(covariant PulseDecoration old){super.didUpdateWidget(old);sync();}
  @override void dispose(){controller.dispose();super.dispose();}
  @override Widget build(BuildContext context)=>ExcludeSemantics(child:AnimatedBuilder(animation:controller,builder:(c,_)=>CustomPaint(size:Size(widget.kind=='steam'?100:64,widget.kind=='steam'?54:24),painter:_PulsePainter(controller.value,widget.kind,Theme.of(context).colorScheme.primary))));
}
class _PulsePainter extends CustomPainter {
  _PulsePainter(this.t,this.kind,this.color);
  final double t; final String kind; final Color color;
  @override void paint(Canvas canvas,Size s){
    final p=Paint()..color=color..strokeWidth=2.5..strokeCap=StrokeCap.round;
    if(kind=='steam') {
      final path=Path()..moveTo(s.width/2,s.height*.85)..cubicTo(0,s.height*.35,s.width*.25,-s.height*.15,s.width/2,s.height*.28)..cubicTo(s.width*.75,-s.height*.15,s.width,s.height*.35,s.width/2,s.height*.85);
      p.style=PaintingStyle.stroke;p.color=color.withValues(alpha:.55+.35*math.sin(t*math.pi));canvas.drawPath(path,p);return;
    }
    for(var i=0;i<5;i++){final x=s.width*(i+1)/6;final v=.25+.75*(.5+.5*math.sin(t*2*math.pi+i));if(kind=='typing'){canvas.drawCircle(Offset(x,s.height/2),2+2*v,p);}else{canvas.drawLine(Offset(x,s.height*(1-v)/2),Offset(x,s.height*(1+v)/2),p);}}
  }
  @override bool shouldRepaint(covariant _PulsePainter old)=>old.t!=t||old.kind!=kind||old.color!=color;
}
class CatalogSkeleton extends StatelessWidget {
  const CatalogSkeleton({super.key,required this.label}); final String label;
  @override Widget build(BuildContext context)=>Semantics(label:label,liveRegion:true,child:ExcludeSemantics(child:Column(children:[for(var i=0;i<3;i++) Padding(padding:const EdgeInsets.all(8),child:Container(height:56,decoration:BoxDecoration(color:Theme.of(context).colorScheme.surfaceContainerHighest,borderRadius:BorderRadius.circular(12))))])));
}
class LiveCountdown extends StatefulWidget {
  const LiveCountdown({super.key,required this.deadline,required this.expired}); final DateTime deadline;final String expired;
  @override State<LiveCountdown> createState()=>_LiveCountdownState();
}
class _LiveCountdownState extends State<LiveCountdown>{
  Timer? timer;
  @override void initState(){super.initState();timer=Timer.periodic(const Duration(seconds:1),(_){if(mounted)setState((){});});}
  @override void dispose(){timer?.cancel();super.dispose();}
  @override Widget build(BuildContext context){final d=widget.deadline.difference(DateTime.now());final text=d.isNegative?widget.expired:'${d.inDays}d ${d.inHours%24}h ${d.inMinutes%60}m ${d.inSeconds%60}s';return AnimatedSwitcher(duration:motionAllowed(context)?const Duration(milliseconds:180):Duration.zero,child:Text(text,key:ValueKey(text)));}
}
Route<T> addaRoute<T>(Widget child)=>PageRouteBuilder<T>(pageBuilder:(_,__,___)=>child,transitionsBuilder:(context,a,_,w)=>motionAllowed(context)?FadeTransition(opacity:a,child:SlideTransition(position:Tween(begin:const Offset(.035,0),end:Offset.zero).animate(a),child:w)):w);
Future<void> clickFeedback({required bool enabled,required bool addaMode}) async {if(enabled&&!addaMode) await SystemSound.play(SystemSoundType.click);}
