<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');
        if ($request->is('admin*', 'cuenta*', 'confirmar*', 'pedido*', 'carrito*', 'estado-pedido*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
        return $response;
    }
}
