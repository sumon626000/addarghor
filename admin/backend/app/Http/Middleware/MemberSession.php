<?php
namespace App\Http\Middleware;
use App\Security\SessionPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Closure;
final class MemberSession {
 public function handle(Request $request, Closure $next) {
  $token=$request->bearerToken();
  if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token)) return response()->json(['code'=>'unauthenticated'],401);
  $digest=SessionPolicy::tokenDigest($token);
  $row=DB::table('adda_sessions as s')->join('adda_users as u','u.id','=','s.user_id')->where('s.token_digest',$digest)->select('s.user_id','s.expires_at','s.revoked','s.last_seen_at','u.account_state','u.verified')->first();
  if(!$row||!SessionPolicy::allows($row->account_state,(bool)$row->verified,(bool)$row->revoked,(int)$row->expires_at,time())) return response()->json(['code'=>'unauthenticated'],401);
  $request->attributes->set('adda_user_id',(int)$row->user_id);
  $request->attributes->set('adda_session_digest',$digest);
  if (($row->last_seen_at ?? 0) <= time()-60) {
   $now=time();
   DB::table('adda_sessions')->where('token_digest',$digest)->where('revoked',false)
    ->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at','<=',$now-60))->update(['last_seen_at'=>$now]);
  }
  $key='adda-member-api:'.$row->user_id;
  if(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key,120)) return response()->json(['code'=>'rate_limited'],429,['Retry-After'=>(string) \Illuminate\Support\Facades\RateLimiter::availableIn($key)]);
  \Illuminate\Support\Facades\RateLimiter::hit($key,60);
  return $next($request);
 }
}
