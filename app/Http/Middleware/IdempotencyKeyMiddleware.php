<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $idempotencyKey = $request->header('Idempotency-Key');
        
        if ($idempotencyKey) {
            $request->merge(['idempotency_key' => $idempotencyKey]);
        }

        return $next($request);
    }
}



