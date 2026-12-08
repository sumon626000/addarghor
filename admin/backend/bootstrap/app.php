<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Configuration\Exceptions;
return Application::configure(basePath: dirname(__DIR__))
 ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
 ->withMiddleware(function(Middleware $middleware){$middleware->prepend(\App\Http\Middleware\RequestTrace::class);$middleware->prepend(\App\Http\Middleware\SecurityHeaders::class);$middleware->append(\App\Http\Middleware\MaintenanceGate::class);$middleware->redirectGuestsTo(fn()=>url("/admin/login"));$middleware->web(append:[\App\Http\Middleware\AdminLocale::class]);})
 ->withExceptions(function(Exceptions $exceptions){
   $exceptions->dontFlash(['password','password_confirmation','current_password','moderator_password','id_token']);
  $exceptions->shouldRenderJsonWhen(fn($request,$e)=>$request->is("api/*") || $request->expectsJson());
  $exceptions->respond(fn($response)=>\App\Reliability\ApiFailure::normalize(request(),$response));
 })
 ->create();
