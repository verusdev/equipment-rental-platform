<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Jwt\JwtProvider;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class AuthApiMiddleware
{
    public function __construct(
        private JwtProvider $jwtProvider,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if ($token === null) {
            return response()->json(['error' => 'unauthorized', 'message' => 'Token not provided'], 401);
        }

        try {
            $parsed = $this->jwtProvider->parse($token);
        } catch (\InvalidArgumentException) {
            return response()->json(['error' => 'unauthorized', 'message' => 'Invalid token'], 401);
        }

        $request->attributes->set('auth_user_id', $this->jwtProvider->getSubject($parsed));
        $request->attributes->set('auth_user_role', $this->jwtProvider->getRole($parsed));

        return $next($request);
    }

    private function extractToken(Request $request): ?string
    {
        $header = $request->header('Authorization', '');

        if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
