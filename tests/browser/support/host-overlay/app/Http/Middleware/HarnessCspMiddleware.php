<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class HarnessCspMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $csp = $request->hasSession() && $request->session()->get('harness_csp') === true;
        $nonce = $csp ? Vite::useCspNonce() : null;
        $response = $next($request);

        if ($csp && $nonce !== null) {
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'self'; script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:;",
            );
        }

        return $response;
    }
}
