<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class NotificationController {
 private function inbox(Request $r){return DB::table('adda_notifications')->where('user_id',(int)$r->attributes->get('adda_user_id'))->where('available_at','<=',now());}
 public function index(Request $r){$l=$r->query('locale')==='en'?'en':'bn';return $this->inbox($r)->orderByDesc('id')->paginate(30,['id',"title_$l as title","body_$l as body",'available_at','read_at']);}
 public function unreadCount(Request $request)
 {
  return response()->json(['unread_count' => $this->inbox($request)->whereNull('read_at')->count()])
   ->header('Cache-Control', 'no-store');
 }
 public function read(Request $r,int $id){$q=$this->inbox($r)->where('id',$id);abort_unless((clone $q)->exists(),404);$q->whereNull('read_at')->update(['read_at'=>now()]);return response()->json(['read'=>true]);}
 public function readAll(Request $r){$this->inbox($r)->whereNull('read_at')->update(['read_at'=>now()]);return response()->json(['read'=>true]);}
}
