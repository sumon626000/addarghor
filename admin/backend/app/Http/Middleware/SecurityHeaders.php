<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
final class SecurityHeaders {
 public function handle(Request $request, Closure $next) {
  $response=$next($request);
  $response->headers->set('X-Content-Type-Options','nosniff');
  $response->headers->set('X-Frame-Options','DENY');
  $response->headers->set('Referrer-Policy','no-referrer');
  if($request->isSecure()) $response->headers->set('Strict-Transport-Security','max-age=31536000');
  if($request->is('api/*','admin','admin/*','owner/*','livewire/*')) {
   $response->headers->set('Cache-Control','private, no-store');
   $response->headers->set('X-Robots-Tag','noindex, nofollow');
  }
  return $response;
 }
}
