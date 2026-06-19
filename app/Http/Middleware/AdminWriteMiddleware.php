<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminWriteMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && method_exists($user, 'isReadOnlyAdmin') && $user->isReadOnlyAdmin() && ! $request->isMethodSafe()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun admin ini hanya memiliki akses lihat saja.'], 403);
            }

            abort(403, 'Akun admin ini hanya memiliki akses lihat saja.');
        }

        return $next($request);
    }
}