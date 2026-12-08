<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
final class MaintenanceGate {
 public function handle(Request $request, Closure $next) {
  if($request->is('api/*') && \App\Health\RuntimeMaintenance::enabled() && !$request->is('api/app/version','api/auth/logout','api/payments/uddoktapay/webhook')) return response()->json(['code'=>'maintenance'],503,['Retry-After'=>'60','Cache-Control'=>'no-store']);
  return $next($request);
 }
}
