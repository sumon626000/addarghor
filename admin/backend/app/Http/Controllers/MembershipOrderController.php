<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class MembershipOrderController {
 private const FIELDS=['id','package_id','amount_minor','currency','state','duration_days','total_bookings','monthly_limit','created_at'];
 public function index(Request $r){
  $data = $r->validate(['page'=>'sometimes|integer|min:1|max:10000', 'state'=>'sometimes|in:awaiting_checkout,pending,unknown,manual_review,paid,failed,cancelled']);
  return response()->json(DB::table('adda_membership_orders')->where('user_id',$r->attributes->get('adda_user_id'))
   ->when(isset($data['state']), fn ($query) => $query->where('state', $data['state']))
   ->orderByDesc('created_at')->orderByDesc('id')->paginate(20,self::FIELDS)->withQueryString())->header('Cache-Control','no-store');
 }
 public function show(Request $r,string $id){
  $o=DB::table('adda_membership_orders')->where('user_id',$r->attributes->get('adda_user_id'))->where('id',$id)->first(self::FIELDS);abort_unless($o,404);
  return response()->json($o)->header('Cache-Control','no-store');
 }
 public function invoice(Request $r,string $id){
  $row=DB::table('adda_membership_orders as o')->join('adda_membership_settlements as s','s.order_id','=','o.id')->where('o.user_id',$r->attributes->get('adda_user_id'))->where('o.id',$id)->where('s.state','paid')->where('o.state','paid')->first(['o.id','o.currency','s.amount_minor','s.invoice','s.transaction_id','s.created_at as paid_at','o.duration_days']);
  abort_unless($row,404);
  return response()->json($row)->header('Cache-Control','no-store');
 }
 public function create(Request $r){
  abort_unless(config('adda.membership_enabled') && config('adda.membership_checkout_enabled'),403);
  $d=$r->validate(['package_id'=>'required|integer|min:1','request_id'=>'required|uuid']);
  $uid=$r->attributes->get('adda_user_id');
  $order=DB::transaction(function()use($uid,$d){
   $u=DB::table('adda_users')->where('id',$uid)->lockForUpdate()->first();
   abort_unless($u && $u->verified && in_array($u->account_state,['registered','active','expired'],true),403);
   $existing=DB::table('adda_membership_orders')->where('user_id',$uid)->where('request_id',$d['request_id'])->first(self::FIELDS);
   if($existing){abort_unless((int)$existing->package_id===(int)$d['package_id'],409);return $existing;}
   abort_if(DB::table('adda_entitlements')->where('user_id',$uid)->where('cancelled',false)->where('ends_at','>',time())->exists(),409,'Existing membership');
   abort_if(DB::table('adda_membership_orders')->where('user_id',$uid)->whereIn('state',['awaiting_checkout','pending','unknown','manual_review'])->exists(),409,'Unresolved order');
   $p=DB::table('adda_package_versions')->where('id',$d['package_id'])->lockForUpdate()->first();abort_unless($p && $p->published && $p->price_minor>0,409);
   $id=(string)Str::uuid();
   DB::table('adda_membership_orders')->insert(['id'=>$id,'user_id'=>$uid,'package_id'=>$p->id,'request_id'=>$d['request_id'],'amount_minor'=>$p->price_minor,'currency'=>'BDT','duration_days'=>$p->duration_days,'total_bookings'=>$p->total_bookings,'monthly_limit'=>$p->monthly_limit,'state'=>'awaiting_checkout','created_at'=>now(),'updated_at'=>now()]);
   return DB::table('adda_membership_orders')->where('id',$id)->first(self::FIELDS);
  },3);
  return response()->json($order)->header('Cache-Control','no-store');
 }
}
