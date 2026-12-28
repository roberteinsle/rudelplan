<?php

use App\Http\Middleware\EnsureTripMember;
use App\Http\Middleware\RemoveNullBytes;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Also used by /admin, which has no login page of its own
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('trips.index'));

        // The web server in the image already passes on the visitor's address (TRUSTED_PROXY), so only the
        // scheme is taken from the proxy. X-Forwarded-For must stay out: visitors can write into it.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);

        $middleware->append([SecurityHeaders::class, RemoveNullBytes::class]);
        $middleware->alias(['trip.member' => EnsureTripMember::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
