<?php
namespace App\Http\Controllers;
use App\Admin\SensitiveAction;
use App\Models\AdminAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class OwnerMembershipController {
 private function owner(Request $r): void { $u=$r->user(); abort_unless(config('adda.admin_enabled') && $u instanceof AdminAccount && AdminAccount::whereKey($u->id)->where('enabled',true)->where('role','owner')->exists(),403); }
 public function index(Request $r){$this->owner($r);return view('owner-membership',['packages'=>DB::table('adda_package_versions')->where('published',true)->orderByDesc('id')->limit(100)->get(),'memberships'=>DB::table('adda_entitlements')->orderByDesc('id')->paginate(20,['*'],'memberships'),'bookings'=>DB::table('adda_bookings')->orderByDesc('id')->paginate(20,['*'],'bookings')]);}
 public function grant(Request $r){
  $this->owner($r);$d=$r->validate(['user_id'=>'required|integer|min:1','confirm_id'=>'required|integer|same:user_id','package_id'=>'required|integer|min:1','reason'=>'required|string|max:500','password'=>'required|string|max:1024']);SensitiveAction::verify($r->user(),$d['password']);
  DB::transaction(function()use($r,$d){
   $u=DB::table('adda_users')->where('id',$d['user_id'])->lockForUpdate()->first();abort_unless($u && $u->verified && in_array($u->account_state,['registered','active','expired'],true),409);
   $p=DB::table('adda_package_versions')->where('id',$d['package_id'])->lockForUpdate()->first();abort_unless($p && $p->published,409);
   $now=time();abort_if(DB::table('adda_entitlements')->where('user_id',$u->id)->where('cancelled',false)->where('ends_at','>',$now)->exists(),409,'Existing membership must be resolved first');
   $data=['user_id'=>$u->id,'order_id'=>'gift-'.(string)\Illuminate\Support\Str::uuid(),'package_version'=>(string)$p->id,'price_minor'=>0,'total_bookings'=>$p->total_bookings,'monthly_limit'=>$p->monthly_limit,'starts_at'=>$now,'ends_at'=>$now+86400*(int)$p->duration_days,'cancelled'=>false];
   $id=DB::table('adda_entitlements')->insertGetId($data);DB::table('adda_users')->where('id',$u->id)->update(['account_state'=>'active']);
   DB::table('admin_action_log')->insert(['admin_id'=>$r->user()->id,'member_id'=>$u->id,'action'=>'membership.complimentary','reason'=>$d['reason'],'before'=>json_encode(['account_state'=>$u->account_state],JSON_THROW_ON_ERROR),'after'=>json_encode(['id'=>$id,'account_state'=>'active']+$data,JSON_THROW_ON_ERROR),'created_at'=>now()]);
  },3);return back()->with('status','admin.status_complimentary');
 }
 public function change(Request $r,string $kind,int $id){
  $this->owner($r);$d=$r->validate(['reason'=>'required|string|max:500','password'=>'required|string|max:1024','confirm_id'=>'required|integer']);abort_unless((int)$d['confirm_id']===$id,422);SensitiveAction::verify($r->user(),$d['password']);
  $table=match($kind){'membership'=>'adda_entitlements','booking'=>'adda_bookings',default=>abort(404)};
  DB::transaction(function()use($r,$d,$id,$kind,$table){
   $initial=DB::table($table)->where('id',$id)->first();abort_unless($initial,404);
   DB::table('adda_users')->where('id',$initial->user_id)->lockForUpdate()->first();
   if($kind==='booking') DB::table('adda_events')->where('id',$initial->event_id)->lockForUpdate()->first();
   $old=DB::table($table)->where('id',$id)->lockForUpdate()->first();abort_unless($old,404);
   if($kind==='membership'){
    abort_if($old->cancelled,409);abort_if(DB::table('adda_bookings')->where('entitlement_id',$id)->where('state','confirmed')->exists(),409,'Cancel outstanding bookings first');$change=['cancelled'=>true];
   }else{abort_unless($old->state==='confirmed',409);$change=['state'=>'cancelled'];}
   DB::table($table)->where('id',$id)->update($change);
   if ($kind === 'booking') DB::table('adda_notifications')->where('dedup_key','booking-reminder:'.$id)->whereNull('read_at')->delete();
   DB::table('admin_action_log')->insert(['admin_id'=>$r->user()->id,'member_id'=>$old->user_id,'action'=>$kind.'.cancel','reason'=>$d['reason'],'before'=>json_encode((array)$old,JSON_THROW_ON_ERROR),'after'=>json_encode(array_replace((array)$old,$change),JSON_THROW_ON_ERROR),'created_at'=>now()]);
  },3);return back()->with('status','admin.status_cancelled');
 }
}
