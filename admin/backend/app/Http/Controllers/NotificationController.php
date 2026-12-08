<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class NotificationController {
 private function inbox(Request $r){return DB::table('adda_notifications')->where('user_id',(int)$r->attributes->get('adda_user_id'))->where('available_at','<=',now());}
 public function index(Request $r)
 {
  $locale = $r->query('locale') === 'en' ? 'en' : 'bn';
  $rows = $this->inbox($r)->orderByDesc('id')->paginate(30, [
   'id', "title_$locale as title", "body_$locale as body", 'available_at', 'read_at', 'dedup_key', 'target_type', 'target_id',
  ])->through(fn ($row) => $this->target($row));
  return response()->json($rows)->header('Cache-Control', 'no-store');
 }
 public function show(Request $request, int $id)
 {
  $row = $this->inbox($request)->where('id', $id)->first(['id','target_type','target_id','available_at','read_at','dedup_key']);
  abort_unless($row, 404);
  return response()->json($this->target($row))->header('Cache-Control', 'private, no-store');
 }
 private function target(object $row): object
 {
  if ($row->target_type === null) {
   if (preg_match('/\Asupport-reply:([1-9][0-9]*):[1-9][0-9]*\z/', $row->dedup_key, $match)) {
    $row->target_type = 'support';
    $row->target_id = (int) $match[1];
   } elseif (preg_match('/\Aboard-reading:([1-9][0-9]*)\z/', $row->dedup_key, $match)) {
    $row->target_type = 'board';
    $row->target_id = (int) $match[1];
   }
  }
  $row->support_ticket = $row->target_type === 'support' ? (int) $row->target_id : null;
  unset($row->dedup_key);
  return $row;
 }
 public function unreadCount(Request $request)
 {
  return response()->json(['unread_count' => $this->inbox($request)->whereNull('read_at')->count()])
   ->header('Cache-Control', 'no-store');
 }
 public function read(Request $r,int $id){$q=$this->inbox($r)->where('id',$id);abort_unless((clone $q)->exists(),404);$q->whereNull('read_at')->update(['read_at'=>now()]);return response()->json(['read'=>true]);}
 public function readAll(Request $r){$this->inbox($r)->whereNull('read_at')->update(['read_at'=>now()]);return response()->json(['read'=>true]);}
}
