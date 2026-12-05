<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
final class AnalyticsController {
 private function metrics(Request $r):array {
 abort_unless(config('adda.admin_enabled',false)&&$r->user()?->enabled&&$r->user()?->role==='owner',403);
 $d=$r->validate(['from'=>'sometimes|date_format:Y-m-d','to'=>'sometimes|date_format:Y-m-d']);$today=CarbonImmutable::today('Asia/Dhaka');$from=CarbonImmutable::parse($d['from']??$today->toDateString(),'Asia/Dhaka')->startOfDay();$to=CarbonImmutable::parse($d['to']??$today->toDateString(),'Asia/Dhaka')->startOfDay()->addDay();abort_if($to<=$from||$from->diffInDays($to)>366,422);$now=time();
 $active=DB::table('adda_entitlements')->where('cancelled',false)->where('starts_at','<=',$now)->where('ends_at','>',$now);
 $bookings=DB::table('adda_bookings')->where('created_at','>=',$from->timestamp)->where('created_at','<',$to->timestamp);
 return ['from'=>$from->toDateString(),'to'=>$to->subDay()->toDateString(),'metrics'=>['recent_authenticated_users_approx'=>DB::table('adda_presence as p')->join('adda_users as u','u.id','=','p.user_id')->where('p.seen_at','>=',$now-120)->whereIn('u.account_state',['registered','active','expired'])->count(),'entitlement_starts_in_window'=>DB::table('adda_entitlements')->where('starts_at','>=',$from->timestamp)->where('starts_at','<',$to->timestamp)->count(),'registered_accounts_total'=>DB::table('adda_users')->count(),'active_entitlement_users_now'=>(clone $active)->distinct()->count('user_id'),'expired_account_state_now'=>DB::table('adda_users')->where('account_state','expired')->count(),'bookings_created_in_window'=>(clone $bookings)->count(),'checked_in_among_window_bookings'=>(clone $bookings)->where('state','checked_in')->count(),'paid_book_orders_all_time'=>DB::table('library_orders')->where('state','paid')->count(),'paid_book_order_amount_minor_all_time'=>DB::table('library_orders')->where('state','paid')->sum('amount_minor'),'unique_paid_book_buyers_all_time'=>DB::table('library_orders')->where('state','paid')->distinct()->count('user_id')]];
 }
 public function index(Request $r){return response()->view('analytics',$this->metrics($r))->header('Cache-Control','no-store')->header('X-Robots-Tag','noindex');}
 public function csv(Request $r){$d=$this->metrics($r);return response()->streamDownload(function()use($d){$f=fopen('php://output','w');fputcsv($f,['metric','value']);fputcsv($f,['from',$d['from']]);fputcsv($f,['to',$d['to']]);foreach($d['metrics'] as $k=>$v)fputcsv($f,[$k,$v]);fclose($f);},'adda-metrics.csv',['Content-Type'=>'text/csv','Cache-Control'=>'no-store']);}
}
