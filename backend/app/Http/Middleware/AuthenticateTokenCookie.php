<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateTokenCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('token', '');
        $parts = explode('.', $token);
        if (count($parts) !== 3) return response()->json(['message' => 'Authentication required.'], 401);
        [$header, $payload, $signature] = $parts;
        $expected = rtrim(strtr(base64_encode(hash_hmac('sha256', "$header.$payload", (string) config('app.key'), true)), '+/', '-_'), '=');
        if (!hash_equals($expected, $signature)) return response()->json(['message' => 'Invalid authentication token.'], 401);
        $claims = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true);
        if (!is_array($claims) || empty($claims['sub']) || empty($claims['exp']) || $claims['exp'] < time()) {
            return response()->json(['message' => 'Authentication token has expired.'], 401);
        }
        $user = \App\Models\User::find($claims['sub']);
        if (!$user) return response()->json(['message' => 'Authentication required.'], 401);
        $request->setUserResolver(fn () => $user);
        return $next($request);
    }
}
