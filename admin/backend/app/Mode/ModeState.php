<?php
namespace App\Mode;
use Illuminate\Support\Facades\DB;
final class ModeState {
 public static function active(int $user): ?object {
 return DB::table('adda_mode_sessions as m')->join('adda_bookings as b','b.event_id','=','m.event_id')->where('b.user_id',$user)->whereIn('b.state',['confirmed','checked_in'])->where('m.cancelled',false)->where('m.starts_at','<=',time())->where('m.ends_at','>',time())->orderByDesc('m.ends_at')->first(['m.id','m.event_id','m.starts_at','m.ends_at','m.coordinator_phone']);
 }
}
