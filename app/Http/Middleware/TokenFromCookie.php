<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Equivalente ao filtro JWT do Spring que lia o token do cookie httpOnly:
 * se a requisição não trouxer `Authorization`, usa o token do cookie como
 * Bearer para que o guard `sanctum` autentique normalmente.
 */
class TokenFromCookie
{
    public const COOKIE = 'auth_token';

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookies->get(self::COOKIE);

        if ($token && ! $request->bearerToken()) {
            $request->headers->set('Authorization', 'Bearer '.$token);
        }

        return $next($request);
    }
}
