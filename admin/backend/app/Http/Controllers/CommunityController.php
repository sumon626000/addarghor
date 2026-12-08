<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Home\HomePolicy;
use App\Booking\BookingPolicy;
use App\Membership\Entitlement;
final class CommunityController {
 public function home(Request $r) {
  $locale=$r->validate(['locale'=>'sometimes|in:bn,en'])['locale']??'bn';
  $cards=DB::table('adda_home_cards')->where('published',true)->where('starts_at','<=',time())->where(fn($q)=>$q->whereNull('ends_at')->orWhere('ends_at','>',time()))->whereIn('audience',[$r->attributes->has('adda_user_id')?'member':'guest','both'])->orderBy('sort_order')->orderBy('id')->limit(100)->get()->map(fn($c)=>['id'=>$c->id,'title'=>['bn'=>$c->title_bn,'en'=>$c->title_en],'published'=>(bool)$c->published,'audiences'=>$c->audience==='both'?['guest','member']:[$c->audience],'start'=>(int)$c->starts_at,'end'=>$c->ends_at===null?null:(int)$c->ends_at,'order'=>(int)$c->sort_order])->all();
  return response()->json(['cards'=>HomePolicy::visible($cards,$r->attributes->has('adda_user_id')?'member':'guest',time(),$locale)]);
 }
 public function events(Request $request) {
  $input = $request->validate(['id' => 'sometimes|integer|min:1']);
  return response()->json(['events'=>DB::table('adda_events as e')->where('e.state','published')->where('e.starts_at','>',time())->when(isset($input['id']), fn ($q) => $q->where('e.id', $input['id']))->select('e.id','e.title_bn','e.title_en','e.starts_at','e.capacity')->selectSub(DB::table('adda_bookings as b')->whereColumn('b.event_id','e.id')->whereIn('b.state',['confirmed','checked_in'])->selectRaw('COUNT(*)'),'occupied')->orderBy('e.starts_at')->limit(100)->get()]);
 }
 public function history(Request $r) {return response()->json(['bookings'=>DB::table('adda_bookings')->where('user_id',$r->attributes->get('adda_user_id'))->orderByDesc('id')->paginate(30)]);}
 public function reserve(Request $r,int $event) {
  if(!config('adda.booking_enabled')) return response()->json(['code'=>'feature_disabled'],403);
  $user=(int)$r->attributes->get('adda_user_id');
  return DB::transaction(function()use($user,$event){
   $now=time(); $u=DB::table('adda_users')->where('id',$user)->lockForUpdate()->first();
   if(!$u||$u->account_state!=='active'||!$u->verified)return response()->json(['code'=>'forbidden'],403);
   $e=DB::table('adda_events')->where('id',$event)->lockForUpdate()->first();
   if(!$e)return response()->json(['code'=>'not_found'],404);
   $existing=DB::table('adda_bookings')->where('user_id',$user)->where('event_id',$event)->first();
   if($existing && $existing->state!=='cancelled')return response()->json(['booking_id'=>$existing->id,'state'=>$existing->state]);
   $m=DB::table('adda_entitlements')->where('user_id',$user)->where('cancelled',false)->where('starts_at','<=',$now)->where('ends_at','>',$now)->orderBy('ends_at')->lockForUpdate()->first();
   $month=Entitlement::monthKey((int)$e->starts_at); $eligible=false;
   if($m){$ent=new Entitlement($m->order_id,$m->package_version,(int)$m->price_minor,(int)$m->total_bookings,(int)$m->monthly_limit,(int)$m->starts_at,(int)$m->ends_at); $used=DB::table('adda_bookings')->where('entitlement_id',$m->id)->whereIn('state',['confirmed','checked_in']); $eligible=$ent->active((int)$e->starts_at,false)&&$ent->canBook($now,false,(clone $used)->count(),(clone $used)->where('month_key',$month)->count());}
   $occupied=DB::table('adda_bookings')->where('event_id',$event)->whereIn('state',['confirmed','checked_in'])->count();
   $decision=BookingPolicy::reserve(true,$eligible,$e->starts_at>$now?$e->state:'closed',(int)$e->capacity,$occupied,false);
   if($decision!=='reserve_under_lock')return response()->json(['code'=>$decision],409);
   if($existing){
    $id=$existing->id;
    DB::table('adda_booking_tickets')->where('booking_id',$id)->delete();
    DB::table('adda_bookings')->where('id',$id)->update(['entitlement_id'=>$m->id,'month_key'=>$month,'state'=>'confirmed','created_at'=>$now]);}else{$id=DB::table('adda_bookings')->insertGetId(['user_id'=>$user,'event_id'=>$event,'entitlement_id'=>$m->id,'month_key'=>$month,'state'=>'confirmed','created_at'=>$now]);}
   return response()->json(['booking_id'=>$id,'state'=>'confirmed'],201);
  },3);
 }
}
