<?php
namespace App\Http\Controllers;
use App\Admin\SensitiveAction;
use App\Models\AdminAccount;
use App\Payments\PaymentRecovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class OwnerPaymentController {
 private function owner(Request $r): void {
  $u=$r->user(); abort_unless(config('adda.admin_enabled') && $u instanceof AdminAccount && AdminAccount::whereKey($u->id)->where('enabled',true)->where('role','owner')->exists(),403);
 }
 public function index(Request $r){
  $this->owner($r);
  $filters = $r->validate([
   'state' => ['nullable', 'in:awaiting_checkout,pending,unknown,manual_review,paid,failed,cancelled'],
   'reference' => ['nullable', 'string', 'max:128'],
  ]);
  $orders = DB::table('adda_membership_orders')->select('id', 'user_id', 'amount_minor', 'state', 'provider_invoice', 'created_at')
   ->when($filters['state'] ?? null, fn ($query, $state) => $query->where('state', $state))
   ->when($filters['reference'] ?? null, fn ($query, $ref) => $query->where(fn ($match) =>
    $match->where('id', $ref)->orWhere('provider_invoice', $ref)))
   ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
  $recovery = DB::table('adda_payment_recovery')->orderByDesc('updated_at')->limit(50)->get();
  return response()->view('owner-payments', compact('orders', 'recovery', 'filters'))->header('Cache-Control', 'no-store');
 }
 public function requeue(Request $r,PaymentRecovery $recovery){
  $this->owner($r);
  $d=$r->validate(['invoice'=>'required|string|regex:/\\A[A-Za-z0-9_-]{1,128}\\z/','reason'=>'required|string|max:500','password'=>'required|string|max:1024']);
  SensitiveAction::verify($r->user(),$d['password']);
  DB::transaction(function()use($r,$d,$recovery){
   $recovery->enqueue($d['invoice']);
   $row=DB::table('adda_payment_recovery')->where('invoice',$d['invoice'])->lockForUpdate()->first();
   abort_unless($row && in_array($row->state,['queued','needs_review'],true) && (!$row->lease_until || strtotime($row->lease_until)<=time()),409);
   $change=['state'=>'queued','attempts'=>0,'claim'=>null,'lease_until'=>null,'next_attempt_at'=>now(),'updated_at'=>now()];
   DB::table('adda_payment_recovery')->where('invoice',$d['invoice'])->update($change);
   DB::table('admin_action_log')->insert(['admin_id'=>$r->user()->id,'member_id'=>0,'action'=>'payment.requeue','reason'=>$d['reason'],'before'=>json_encode((array)$row,JSON_THROW_ON_ERROR),'after'=>json_encode(array_replace((array)$row,$change),JSON_THROW_ON_ERROR),'created_at'=>now()]);
  },3);
  return back()->with('status','admin.status_verification_queued');
 }
}
