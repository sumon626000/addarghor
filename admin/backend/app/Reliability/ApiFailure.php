<?php
namespace App\Reliability;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
final class ApiFailure {
 public static function normalize(Request $request, Response $response): Response {
  if (!$request->is('api/*') || $response->getStatusCode()<400) return $response;
  $status=$response->getStatusCode();
  $id=$request->attributes->get('correlation_id') ?? (string) Str::uuid();
  $body=json_decode((string)$response->getContent(),true);
  $code=match($status){400=>'invalid_request',401=>'unauthenticated',403=>'forbidden',404=>'not_found',409=>'conflict',422=>'invalid_input',429=>'rate_limited',503=>'unavailable',default=>'request_failed'};
  if($status<500 && is_array($body) && is_string($body['code']??null) && preg_match('/^[a-z][a-z0-9_]{0,63}$/D',$body['code'])) $code=$body['code'];
  $safe=['code'=>$code,'request_id'=>$id];
  $result=response()->json($safe,$status);
  foreach(['Retry-After','WWW-Authenticate','Allow'] as $header) if($response->headers->has($header)) $result->headers->set($header,$response->headers->get($header));
  $result->headers->set('X-Request-ID',$id);
  $result->headers->set('Cache-Control','no-store');
  return $result;
 }
}
