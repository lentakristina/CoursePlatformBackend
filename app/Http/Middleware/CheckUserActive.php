<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckUserActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && !$request->user()->isActive()) {
            // Revoke semua token
            $request->user()->tokens()->delete();

            return response()->json([
                'status'  => false,
                'message' => 'Akun kamu telah diblokir. Hubungi admin.',
            ], 403);
        }

        return $next($request);
    }
}