<?php
namespace App\Http\Controllers;
use App\Payments\MembershipCheckout;
use Illuminate\Http\Request;
final class MembershipCheckoutController {
 public function start(Request $r,string $id,MembershipCheckout $checkout){
  $d=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:254']);
  return response()->json($checkout->start((int)$r->attributes->get('adda_user_id'),$id,$d['name'],$d['email']))->header('Cache-Control','no-store');
 }
}
