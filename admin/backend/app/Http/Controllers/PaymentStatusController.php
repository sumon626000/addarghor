<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class PaymentStatusController {
 public function bookOrder(Request $r,string $order){
  $o=DB::table('library_orders')->where('id',$order)->where('user_id',$r->attributes->get('adda_user_id'))->first();abort_unless($o,404);
  return response()->json(['order_id'=>$o->id,'book_id'=>$o->book_id,'amount_minor'=>(int)$o->amount_minor,'currency'=>$o->currency,'state'=>$o->state,'retry_allowed'=>false,'next_action'=>$o->state==='paid'?'refresh_library':'await_reconciliation'])->header('Cache-Control','no-store');
 }
}
