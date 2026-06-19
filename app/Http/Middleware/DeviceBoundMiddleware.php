<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Enforces single-device login.
 *
 * If a user has a device id bound to their account, every request must come
 * from a client that presents the same X-Device-Id (or device_id body field).
 * On mismatch we revoke the current token and return 401 with an error code
 * the mobile client can detect to show a friendly "logged in elsewhere" UI.
 */
class DeviceBoundMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $boundDeviceId = trim((string) ($user->device_id ?? ''));
        if ($boundDeviceId === '') {
            return $next($request);
        }

        $providedDeviceId = trim((string) (
            $request->header('X-Device-Id')
            ?? $request->input('device_id')
            ?? ''
        ));

        if ($providedDeviceId === '' || !hash_equals($boundDeviceId, $providedDeviceId)) {
            if ($request->user()->currentAccessToken()) {
                $request->user()->currentAccessToken()->delete();
            }

            return response()->json([
                'message' => 'Akun ini sedang login di perangkat lain.',
                'error_code' => 'device_mismatch',
            ], 401);
        }

        return $next($request);
    }
}
