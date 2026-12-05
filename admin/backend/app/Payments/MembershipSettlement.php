<?php
namespace App\Payments;
use Illuminate\Support\Facades\DB;
use RuntimeException;
final class MembershipSettlement {
 public function __construct(private UddoktaPayGateway $gateway) {}
 public function verifyAndSettle(string $invoice): string {
  $data=$this->gateway->verify($invoice);
  $order=$data['metadata']['order_id']??null;
  if(!is_string($order)||!preg_match('/\A[0-9a-f-]{36}\z/i',$order)) throw new RuntimeException('Invalid order reference');
  $candidate=DB::table('adda_membership_orders')->where('id',$order)->first();
  if(!$candidate || !UddoktaPayContract::matches($data,$invoice,$order,(int)$candidate->amount_minor)) throw new RuntimeException('Payment not verified');
  $txn=$data['transaction_id'];
  if(strlen($txn)>191 || trim($txn)!==$txn) throw new RuntimeException('Invalid transaction reference');
  return DB::transaction(function()use($candidate,$order,$invoice,$txn,$data){
   $user=DB::table('adda_users')->where('id',$candidate->user_id)->lockForUpdate()->first();
   $o=DB::table('adda_membership_orders')->where('id',$order)->lockForUpdate()->first();
   if(!$user || !$o || $o->currency!=='BDT' || !UddoktaPayContract::matches($data,$invoice,$order,(int)$o->amount_minor)) throw new RuntimeException('Order mismatch');
   $prior=DB::table('adda_membership_settlements')->where('order_id',$order)->first();
   if($prior){if($prior->invoice!==$invoice || $prior->transaction_id!==$txn) throw new RuntimeException('Conflicting settlement'); return $prior->state;}
   if(!in_array($o->state,['pending','unknown'],true) || ($o->provider_invoice!==null && $o->provider_invoice!==$invoice)) throw new RuntimeException('Order not eligible for settlement');
   $now=time();
   $reason=null;
   if(!$user->verified || !in_array($user->account_state,['registered','active','expired'],true)) $reason='account_restricted';
   elseif(DB::table('adda_entitlements')->where('user_id',$user->id)->where('cancelled',false)->where('ends_at','>',$now)->exists()) $reason='membership_overlap';
   elseif((int)$o->duration_days<1 || (int)$o->duration_days>3660 || (int)$o->monthly_limit<1 || (int)$o->total_bookings<(int)$o->monthly_limit) $reason='invalid_snapshot';
   $state=$reason?'manual_review':'paid';
   DB::table('adda_membership_settlements')->insert(['order_id'=>$order,'invoice'=>$invoice,'transaction_id'=>$txn,'amount_minor'=>$o->amount_minor,'state'=>$state,'review_reason'=>$reason,'created_at'=>now(),'updated_at'=>now()]);
   if(!$reason){
    DB::table('adda_entitlements')->insert(['user_id'=>$user->id,'order_id'=>$order,'package_version'=>(string)$o->package_id,'price_minor'=>$o->amount_minor,'total_bookings'=>$o->total_bookings,'monthly_limit'=>$o->monthly_limit,'starts_at'=>$now,'ends_at'=>$now+(int)$o->duration_days*86400,'cancelled'=>false]);
    DB::table('adda_users')->where('id',$user->id)->update(['account_state'=>'active']);
   }
   DB::table('adda_membership_orders')->where('id',$order)->update(['state'=>$state,'provider_invoice'=>$invoice,'updated_at'=>now()]);
   return $state;
  },3);
 }
}
