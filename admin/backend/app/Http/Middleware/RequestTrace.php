<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
final class RequestTrace {
 public function handle(Request $request, Closure $next) {
  $started=hrtime(true);
  $request->attributes->set('correlation_id',(string) Str::uuid());
  $response=\App\Reliability\ApiFailure::normalize($request,$next($request));
  $response->headers->set('X-Request-ID',$request->attributes->get('correlation_id'));
  if ($request->is('api/*') && $request->isMethod('GET')) {
   $response->headers->set('Server-Timing','app;dur='.number_format((hrtime(true)-$started)/1e6,2,'.',''));
  }
  return $response;
 }
}
