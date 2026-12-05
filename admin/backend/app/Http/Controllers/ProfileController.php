<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Mode\ModeState;
final class ProfileController {
 private function id(Request $r): int {return (int)$r->attributes->get('adda_user_id');}
 public function show(Request $r){$id=$this->id($r);return response()->json(['profile'=>DB::table('adda_users')->where('id',$id)->first(['id','nickname','phone','account_state']),'memberships'=>DB::table('adda_entitlements')->where('user_id',$id)->orderByDesc('ends_at')->limit(50)->get(['package_version','starts_at','ends_at','cancelled','total_bookings','monthly_limit']),'preferences'=>DB::table('adda_preferences')->where('user_id',$id)->first(['locale','theme','notifications','show_presence'])??['locale'=>'bn','theme'=>'system','notifications'=>true,'show_presence'=>false]])->header('Cache-Control','no-store');}
 public function update(Request $r){$id=$this->id($r);$d=$r->validate(['nickname'=>'required|string|min:1|max:80']);$name=trim($d['nickname']);abort_if($name==='',422);DB::table('adda_users')->where('id',$id)->update(['nickname'=>$name]);return $this->show($r);}
 public function preferences(Request $r){$d=$r->validate(['locale'=>'required|in:bn,en','theme'=>'required|in:system,light,dark','notifications'=>'required|boolean','show_presence'=>'required|boolean']);DB::table('adda_preferences')->upsert([['user_id'=>$this->id($r)]+$d],['user_id'],array_keys($d));return $this->show($r);}
 public function mode(Request $r){$active=ModeState::active($this->id($r));return response()->json(['active'=>$active!==null,'session'=>$active,'server_time'=>time()])->header('Cache-Control','no-store');}
}
