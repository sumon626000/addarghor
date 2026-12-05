<?php
namespace App\Http\Controllers;
use App\Payments\PaymentRecovery;
use Illuminate\Http\Request;
final class MembershipWebhookController {
 public function receive(Request $request, PaymentRecovery $recovery) {
  $key=(string)config('services.uddoktapay.key');
  $provided=$request->header('RT-UDDOKTAPAY-API-KEY');
  abort_unless($key!=='' && is_string($provided) && hash_equals($key,$provided),403);
  $data=$request->validate(['invoice_id'=>'required|string|regex:/\A[A-Za-z0-9_-]{1,128}\z/']);
  // Never trust status, amount or metadata from the incoming webhook.
  try { $recovery->enqueue($data['invoice_id']); $state=$recovery->process($data['invoice_id']); }
  catch (\Throwable $e) { return response()->json(['code'=>'payment_verification_unresolved'],503,['Retry-After'=>'60']); }
  return response()->json(['state'=>$state],in_array($state,['paid','manual_review'],true)?200:202);
 }
}
