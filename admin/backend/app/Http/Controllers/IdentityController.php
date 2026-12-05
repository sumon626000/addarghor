<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Security\PhoneIdentity;
use App\Security\SessionPolicy;
final class IdentityController {
 public function exchange(Request $r) {
  $data=$r->validate(['id_token'=>'required|string|max:8192']);
  $key=config('adda.firebase_api_key');
  if(!$key)return response()->json(['code'=>'service_unavailable'],503);
  try {$res=Http::timeout(10)->post('https://identitytoolkit.googleapis.com/v1/accounts:lookup?key='.rawurlencode($key),['idToken'=>$data['id_token']]);}catch(\Illuminate\Http\Client\ConnectionException $e){return response()->json(['code'=>'service_unavailable'],503);}
  $identity=$res->json('users.0');
  if(!$res->successful()||!is_array($identity)||empty($identity['localId'])||empty($identity['phoneNumber'])||!empty($identity['disabled']))return response()->json(['code'=>'unauthenticated'],401);
  try {$phone=PhoneIdentity::normalize($identity['phoneNumber']);}catch(\InvalidArgumentException $e){return response()->json(['code'=>'invalid_phone'],422);}
  return DB::transaction(function()use($identity,$phone){
   $u=DB::table('adda_users')->where('firebase_uid',$identity['localId'])->lockForUpdate()->first();
   if(!$u){if(DB::table('adda_users')->where('phone',$phone)->exists())return response()->json(['code'=>'identity_conflict'],409);$id=DB::table('adda_users')->insertGetId(['firebase_uid'=>$identity['localId'],'phone'=>$phone,'account_state'=>'registered','verified'=>true]);}
   else {if($u->phone!==$phone||!SessionPolicy::allows($u->account_state,(bool)$u->verified,false,time()+1,time()))return response()->json(['code'=>'forbidden'],403);$id=$u->id;}
   DB::table('adda_sessions')->where('user_id',$id)->update(['revoked'=>true]);
   $token=SessionPolicy::issueToken();DB::table('adda_sessions')->insert(['token_digest'=>SessionPolicy::tokenDigest($token),'user_id'=>$id,'expires_at'=>time()+2592000,'revoked'=>false]);
   return response()->json(['token'=>$token,'expires_in'=>2592000]);
  },3);
 }
 public function me(Request $r){return response()->json(DB::table('adda_users')->where('id',$r->attributes->get('adda_user_id'))->first(['id','phone','account_state']));}
 public function logout(Request $r){DB::table('adda_sessions')->where('token_digest',SessionPolicy::tokenDigest($r->bearerToken()))->update(['revoked'=>true]);return response()->json(['saved'=>true]);}
}
