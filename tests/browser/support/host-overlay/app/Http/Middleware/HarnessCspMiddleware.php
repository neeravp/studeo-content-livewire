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
        $maxBytes = $request->hasSession() ? $request->session()->get('harness_image_max_bytes') : null;

        if (is_int($maxBytes) && $maxBytes > 0) {
            config(['images.presets.image.max_bytes' => $maxBytes]);
        }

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
