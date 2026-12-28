<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('Content-Security-Policy', $this->policy($request));
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        // Keeps the invite token in the address from leaking to other sites
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->is('verwaltung', 'verwaltung/*')) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function policy(Request $request): string
    {
        // Filament and Livewire need inline scripts and styles
        $admin = $request->is('verwaltung', 'verwaltung/*', 'livewire*');
        $vite = app()->isLocal() && Vite::isRunningHot() ? ' http://localhost:5173 http://127.0.0.1:5173 ws://localhost:5173 ws://127.0.0.1:5173' : '';

        return implode('; ', [
            "default-src 'self'".$vite,
            "script-src 'self'".($admin ? " 'unsafe-inline' 'unsafe-eval'" : '').$vite,
            "style-src 'self'".($admin || $vite !== '' ? " 'unsafe-inline'" : '').$vite,
            "img-src 'self' data:".($admin ? ' blob:' : ''),
            "font-src 'self' data:".$vite,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
