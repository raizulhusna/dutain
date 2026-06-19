<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Otp;
use App\Models\User;
use App\Services\ZenzivaService;
use App\Services\WhapifyService;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Extract device id (optional). Returns empty string if not provided so
     * older app versions still work. Once the Flutter app starts sending it
     * we will be able to enforce single-device login.
     */
    private function deviceId(Request $request): string
    {
        return trim((string) (
            $request->input('device_id')
            ?? $request->header('X-Device-Id')
            ?? ''
        ));
    }

    /**
     * Capture device metadata sent by the client and persist it to the user.
     * Also updates last login timestamp / IP and (when a device id is present)
     * revokes any tokens issued to previous devices so only one device can
     * stay logged in at a time.
     */
    private function recordDeviceInfo(User $user, Request $request): void
    {
        $deviceId = $this->deviceId($request);
        $deviceName = trim((string) (
            $request->input('device_name')
            ?? $request->header('X-Device-Name')
            ?? ''
        ));
        $platform = trim((string) (
            $request->input('device_platform')
            ?? $request->header('X-Device-Platform')
            ?? ''
        ));
        $appVersion = trim((string) (
            $request->input('app_version')
            ?? $request->header('X-App-Version')
            ?? ''
        ));

        // When the client supplies a device id and it differs from the one
        // currently bound to this account, kick all previous sessions.
        if ($deviceId !== '' && $user->device_id && $user->device_id !== $deviceId) {
            $user->tokens()->delete();
        }

        $user->forceFill([
            'device_id'          => $deviceId !== '' ? $deviceId : $user->device_id,
            'device_name'        => $deviceName !== '' ? $deviceName : $user->device_name,
            'device_platform'    => $platform !== '' ? $platform : $user->device_platform,
            'device_app_version' => $appVersion !== '' ? $appVersion : $user->device_app_version,
            'last_login_ip'      => $request->ip(),
            'last_login_at'      => now(),
        ])->save();
    }

    public function sendOtp(Request $request, ZenzivaService $otpService, WhapifyService $whapifyService)
    {
        $request->validate([
            'phone' => 'required|string',
            'channel' => 'sometimes|string|in:wa-generic,sms-generic',
            'type' => 'sometimes|string|in:register,login',
        ]);

        $phone = $request->phone;
        $channel = $request->input('channel', 'wa-generic');
        $type = $request->input('type', 'register');

        // For login OTP, check user exists
        if ($type === 'login') {
            $user = User::where('phone', $phone)->first();
            if (!$user) {
                return response()->json(['message' => 'Nomor HP tidak terdaftar'], 404);
            }
        }

        // Rate limit: max 1 OTP per phone per type per 60 seconds
        $recent = Otp::where('phone', $phone)
            ->where('type', $type)
            ->where('created_at', '>', now()->subMinute())
            ->exists();

        if ($recent) {
            return response()->json(['message' => 'Tunggu 60 detik sebelum mengirim ulang OTP'], 429);
        }

        if ($type === 'register' || $type === 'login') {
            // Sama-sama pakai Whapify (WhatsApp). Pesan dibedakan agar
            // konteks-nya jelas ke user.
            $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $message = $type === 'login'
                ? "Kode OTP login ModiPay Anda: *{$otpCode}*\nBerlaku 5 menit. Jangan bagikan kode ini ke siapa pun."
                : "OTP kamu: {$otpCode}\nBerlaku 5 menit\nJangan kasih siapa pun, bahkan yang ngaku tim kami.";

            $wa = $whapifyService->sendText($phone, $message);
            if (!($wa['ok'] ?? false)) {
                return response()->json([
                    'message' => $wa['message'] ?? 'Gagal mengirim OTP WhatsApp',
                ], 500);
            }

            Otp::create([
                'phone' => $phone,
                'otp' => $otpCode,
                'otp_id' => data_get($wa, 'response.data.id') ?? data_get($wa, 'response.id'),
                'type' => $type,
                'expires_at' => now()->addMinutes(5),
            ]);

            return response()->json(['message' => 'OTP berhasil dikirim ke WhatsApp']);
        }

        // Fallback (channel SMS lewat Zenziva, atau type lain).
        $result = $otpService->sendOtp($phone, $channel);

        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 500);
        }

        Otp::create([
            'phone' => $phone,
            'otp' => $result['otp_code'] ?? '',
            'otp_id' => $result['otp_id'],
            'type' => $type,
            'expires_at' => now()->addMinutes(5),
        ]);

        $via = $channel === 'sms-generic' ? 'SMS' : 'WhatsApp';
        return response()->json(['message' => "OTP berhasil dikirim ke $via"]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'otp' => 'required|string|size:6',
            'type' => 'sometimes|string|in:register,login',
        ]);

        $type = $request->input('type', 'register');

        $otp = Otp::where('phone', $request->phone)
            ->where('type', $type)
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (!$otp) {
            return response()->json(['message' => 'OTP tidak ditemukan, kirim ulang OTP'], 422);
        }

        if ($otp->otp !== $request->otp) {
            return response()->json(['message' => 'Kode OTP salah'], 422);
        }

        $otp->update(['is_used' => true]);

        // If login type, return token directly
        if ($type === 'login') {
            $user = User::where('phone', $request->phone)->first();
            if (!$user) {
                return response()->json(['message' => 'Pengguna tidak ditemukan'], 404);
            }

            $this->recordDeviceInfo($user, $request);

            $token = $user->createToken('auth_token')->plainTextToken;
            return response()->json([
                'message' => 'Login berhasil',
                'verified' => true,
                'user' => $user->fresh(),
                'token' => $token,
            ]);
        }

        return response()->json(['message' => 'OTP berhasil diverifikasi', 'verified' => true]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'password' => ['nullable', 'confirmed', Password::min(6)],
            'email' => 'nullable|email|unique:users,email',
        ]);

        // Check phone was verified via OTP
        $verified = Otp::where('phone', $request->phone)
            ->where('type', 'register')
            ->where('is_used', true)
            ->where('expires_at', '>', now()->subMinutes(10))
            ->exists();

        if (!$verified) {
            return response()->json(['message' => 'Nomor HP belum diverifikasi'], 422);
        }

        $userData = [
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->filled('email') ? $request->email : null,
            'email_verified_at' => now(),
        ];

        if ($request->filled('password')) {
            $userData['password'] = $request->password;
        }

        $user = User::create($userData);

        $this->recordDeviceInfo($user, $request);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Pendaftaran berhasil',
            'user' => $user->fresh(),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required',
        ]);

        $loginField = filter_var($request->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user = User::where($loginField, $request->login)->first();

        if (!$user) {
            return response()->json(['message' => 'Email/nomor HP tidak ditemukan'], 401);
        }

        if (!$user->password) {
            return response()->json(['message' => 'Akun ini tidak memiliki kata sandi. Gunakan login OTP.'], 401);
        }

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Kata sandi salah'], 401);
        }

        $this->recordDeviceInfo($user, $request);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user->fresh(),
            'token' => $token,
        ]);
    }

    public function loginPin(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'pin' => 'required|string',
        ]);

        $loginValue = trim((string) $request->login);
        $loginValue = preg_replace('/[\s\-\(\)\+]/', '', $loginValue);
        $loginField = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user = User::where($loginField, $loginValue)->first();

        if (!$user) {
            return response()->json(['message' => 'Email/nomor HP tidak ditemukan'], 401);
        }

        if (!$user->pin) {
            return response()->json(['message' => 'Akun ini belum memiliki PIN. Silakan atur PIN terlebih dahulu.'], 401);
        }

        if ($user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 401);
        }

        $this->recordDeviceInfo($user, $request);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'user' => $user->fresh(),
            'token' => $token,
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $user = User::where('email', $request->email)->first();
        $otp = str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        Otp::create([
            'user_id' => $user->id,
            'otp' => $otp,
            'type' => 'reset_password',
            'expires_at' => now()->addMinutes(5),
        ]);

        return response()->json([
            'message' => 'OTP sent for password reset',
            'otp' => $otp, // In production, send via SMS/email
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|string|size:4',
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $user = User::where('email', $request->email)->first();
        $otp = Otp::where('user_id', $user->id)
            ->where('otp', $request->otp)
            ->where('type', 'reset_password')
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (!$otp) {
            return response()->json(['message' => 'Invalid or expired OTP'], 422);
        }

        $otp->update(['is_used' => true]);
        $user->update(['password' => $request->password]);

        return response()->json(['message' => 'Password reset successful']);
    }

    public function setPin(Request $request)
    {
        $request->validate(['pin' => 'required|string|size:4']);

        $request->user()->update(['pin' => $request->pin]);

        return response()->json(['message' => 'PIN set successfully']);
    }

    public function changePin(Request $request)
    {
        $request->validate([
            'old_pin' => 'required|string|size:4',
            'new_pin' => 'required|string|size:4',
        ]);

        $user = $request->user();

        if (empty($user->pin)) {
            return response()->json(['message' => 'PIN belum diatur'], 422);
        }

        if ($user->pin !== $request->old_pin) {
            return response()->json(['message' => 'PIN lama salah'], 422);
        }

        $user->update(['pin' => $request->new_pin]);

        return response()->json(['message' => 'PIN berhasil diubah']);
    }

    public function togglePinRequired(Request $request)
    {
        $request->validate([
            'pin' => 'required|string|size:4',
            'pin_required' => 'required|boolean',
        ]);

        $user = $request->user();

        if (empty($user->pin)) {
            return response()->json(['message' => 'PIN belum diatur'], 422);
        }

        if ($user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        $user->update(['pin_required' => $request->pin_required]);

        return response()->json([
            'message' => $request->pin_required ? 'PIN untuk transaksi diaktifkan' : 'PIN untuk transaksi dinonaktifkan',
            'pin_required' => $request->pin_required,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }
}
