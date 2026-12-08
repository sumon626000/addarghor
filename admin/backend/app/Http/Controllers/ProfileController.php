<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Mode\ModeState;
final class ProfileController {
 private function id(Request $r): int {return (int)$r->attributes->get('adda_user_id');}
 public function show(Request $request)
 {
  $id = $this->id($request);
  $now = time();
  $profile = DB::table('adda_users')->where('id', $id)
   ->first(['id', 'nickname', 'phone', 'email', 'account_state', 'bio', 'avatar_visibility', 'avatar_path']);
  abort_unless($profile, 404);
  $profile->has_avatar = $profile->avatar_path !== null;
  unset($profile->avatar_path);

  return response()->json([
   'profile' => $profile,
   'memberships' => \App\Membership\MembershipSummary::forMember($id, $now),
   'server_time' => $now,
   'preferences' => DB::table('adda_preferences')->where('user_id', $id)
     ->first(['locale', 'theme', 'notifications', 'show_presence'])
     ?? ['locale' => 'bn', 'theme' => 'system', 'notifications' => true, 'show_presence' => false],
  ])->header('Cache-Control', 'no-store');
 }
 public function update(Request $request)
 {
  $data = $request->validate([
   'nickname' => ['required', 'string', 'min:1', 'max:80'],
   'bio' => ['sometimes', 'nullable', 'string', 'max:240'],
   'avatar_visibility' => ['sometimes', 'in:private,groups'],
  ]);
  $data['nickname'] = trim($data['nickname']);
  abort_if($data['nickname'] === '', 422);
  DB::table('adda_users')->where('id', $this->id($request))->update($data);

  return $this->show($request);
 }
 public function preferences(Request $r){$d=$r->validate(['locale'=>'required|in:bn,en','theme'=>'required|in:system,light,dark','notifications'=>'required|boolean','show_presence'=>'required|boolean']);DB::table('adda_preferences')->upsert([['user_id'=>$this->id($r)]+$d],['user_id'],array_keys($d));return $this->show($r);}
 public function mode(Request $r){$active=ModeState::active($this->id($r));return response()->json(['active'=>$active!==null,'session'=>$active,'server_time'=>time()])->header('Cache-Control','no-store');}
}
