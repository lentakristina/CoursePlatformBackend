<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class IsStudent
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user() || !$request->user()->isStudent()) {
            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        return $next($request);
    }
}