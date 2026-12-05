<?php
namespace App\Payments;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class PaymentRecovery {
 public function __construct(private MembershipSettlement $settlement) {}
 public function enqueue(string $invoice): void {
  if(!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/',$invoice)) throw new \InvalidArgumentException('Invalid invoice');
  DB::table('adda_payment_recovery')->insertOrIgnore(['invoice'=>$invoice,'state'=>'queued','attempts'=>0,'next_attempt_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
 }
 public function process(string $invoice): string {
  $claim=(string)Str::uuid();
  $attempt=DB::transaction(function()use($invoice,$claim){
   $row=DB::table('adda_payment_recovery')->where('invoice',$invoice)->lockForUpdate()->first();
   if(!$row || !in_array($row->state,['queued','running'],true) || strtotime($row->next_attempt_at)>time() || ($row->lease_until && strtotime($row->lease_until)>time())) return null;
   if((int)$row->attempts>=8){DB::table('adda_payment_recovery')->where('invoice',$invoice)->update(['state'=>'needs_review','claim'=>null,'lease_until'=>null,'updated_at'=>now()]);return null;}
   $attempt=(int)$row->attempts+1;
   DB::table('adda_payment_recovery')->where('invoice',$invoice)->update(['state'=>'running','attempts'=>$attempt,'claim'=>$claim,'lease_until'=>now()->addMinutes(2),'updated_at'=>now()]);
   return $attempt;
  },3);
  if($attempt===null) return (string)(DB::table('adda_payment_recovery')->where('invoice',$invoice)->value('state')??'missing');
  try {$state=$this->settlement->verifyAndSettle($invoice);}
  catch(\Throwable $e){$state=$attempt>=8?'needs_review':'queued';}
  DB::table('adda_payment_recovery')->where('invoice',$invoice)->where('claim',$claim)->update(['state'=>$state,'claim'=>null,'lease_until'=>null,'next_attempt_at'=>now()->addSeconds(min(21600,60*2**($attempt-1))),'updated_at'=>now()]);
  return $state;
 }
 public function runBatch(): int {
  $ids=DB::table('adda_payment_recovery')->whereIn('state',['queued','running'])->where('next_attempt_at','<=',now())->where(fn($q)=>$q->whereNull('lease_until')->orWhere('lease_until','<=',now()))->orderBy('next_attempt_at')->limit(2)->pluck('invoice');
  foreach($ids as $id) $this->process($id);
  return count($ids);
 }
}
