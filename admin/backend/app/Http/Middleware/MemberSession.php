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
  $row=DB::table('adda_sessions as s')->join('adda_users as u','u.id','=','s.user_id')->where('s.token_digest',SessionPolicy::tokenDigest($token))->select('s.user_id','s.expires_at','s.revoked','u.account_state','u.verified')->first();
  if(!$row||!SessionPolicy::allows($row->account_state,(bool)$row->verified,(bool)$row->revoked,(int)$row->expires_at,time())) return response()->json(['code'=>'unauthenticated'],401);
  $request->attributes->set('adda_user_id',(int)$row->user_id);
  $key='adda-member-api:'.$row->user_id;
  if(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key,120)) return response()->json(['code'=>'rate_limited'],429,['Retry-After'=>(string) \Illuminate\Support\Facades\RateLimiter::availableIn($key)]);
  \Illuminate\Support\Facades\RateLimiter::hit($key,60);
  return $next($request);
 }
}
