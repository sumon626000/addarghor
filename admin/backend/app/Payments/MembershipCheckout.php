<?php
namespace App\Payments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
final class MembershipCheckout {
 public function __construct(private UddoktaPayGateway $gateway) {}
 public function start(int $uid,string $id,string $name,string $email): array {
  abort_unless(config('adda.membership_enabled') && config('adda.membership_checkout_enabled'),403);
  $base=rtrim((string)config('app.url'),'/');
  abort_unless(filter_var($base,FILTER_VALIDATE_URL) && parse_url($base,PHP_URL_SCHEME)==='https',503);
  $claim=DB::transaction(function()use($uid,$id){
   $u=DB::table('adda_users')->where('id',$uid)->lockForUpdate()->first();
   abort_unless($u && $u->verified && in_array($u->account_state,['registered','active','expired'],true),403);
   $o=DB::table('adda_membership_orders')->where('id',$id)->where('user_id',$uid)->lockForUpdate()->first();abort_unless($o,404);
   if($o->state!=='awaiting_checkout') return ['order'=>$o,'claimed'=>false];
   abort_if(DB::table('adda_entitlements')->where('user_id',$uid)->where('cancelled',false)->where('ends_at','>',time())->exists(),409);
   // Persist uncertainty BEFORE external I/O; never automatically create another checkout.
   DB::table('adda_membership_orders')->where('id',$id)->update(['state'=>'unknown','checkout_started_at'=>now(),'updated_at'=>now()]);
   return ['order'=>$o,'claimed'=>true];
  },3);
  if(!$claim['claimed']) return $this->status($uid,$id);
  try {
   $url=$this->gateway->checkout($id,(int)$claim['order']->amount_minor,$name,$email,$base.'/payment/return',$base.'/payment/return',$base.'/api/payments/uddoktapay/webhook');
   DB::table('adda_membership_orders')->where('id',$id)->where('state','unknown')->update(['state'=>'pending','checkout_url_encrypted'=>Crypt::encryptString($url),'updated_at'=>now()]);
  } catch (\Throwable $e) { return $this->status($uid,$id); }
  return $this->status($uid,$id);
 }
 private function status(int $uid,string $id): array {
  $o=DB::table('adda_membership_orders')->where('id',$id)->where('user_id',$uid)->first();abort_unless($o,404);
  return ['id'=>$id,'state'=>$o->state,'checkout_url'=>$o->state==='pending' && $o->checkout_url_encrypted ? Crypt::decryptString($o->checkout_url_encrypted):null];
 }
}
