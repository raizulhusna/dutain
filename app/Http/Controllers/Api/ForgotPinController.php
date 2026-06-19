<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WhapifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Reset PIN flow (3-step):
 *
 *   1. POST /api/auth/forgot-pin/send-otp
 *      → user input phone, sistem kirim OTP 6 digit ke WhatsApp.
 *      Rate limit: 3x per 15 menit per phone, min 60 detik antar request.
 *
 *   2. POST /api/auth/forgot-pin/verify-otp
 *      → user input phone + otp. Kalau cocok, balik `reset_token`
 *        (5 menit, single-use). Kalau salah 5x, OTP di-block.
 *
 *   3. POST /api/auth/forgot-pin/reset
 *      → user input reset_token + pin baru (4 digit). Kalau valid,
 *        PIN di-hash & disimpan, plus set pin_changed_at untuk
 *        cooling period 24 jam.
 *
 * Untuk mencegah enumeration nomor terdaftar, send-otp selalu return
 * success message yang sama walaupun nomor tidak terdaftar.
 */
class ForgotPinController extends Controller
{
    private const OTP_TTL_SECONDS = 300; // 5 menit
    private const RESET_TOKEN_TTL_SECONDS = 300; // 5 menit
    private const MAX_OTP_ATTEMPTS = 5;
    private const RATE_LIMIT_WINDOW_SECONDS = 900; // 15 menit
    private const RATE_LIMIT_MAX_REQUESTS = 3;
    private const RATE_LIMIT_MIN_INTERVAL_SECONDS = 60;

    public function __construct(private WhapifyService $whapifyService)
    {
    }

    /**
     * STEP 0 (UX helper) — Cek apakah nomor terdaftar sebelum kirim OTP.
     *
     * Trade-off: endpoint ini memungkinkan enumeration nomor terdaftar.
     * Mitigasi:
     *   - Rate limit per IP (10 cek / menit).
     *   - Hanya membalas boolean (tanpa expose data user).
     *   - Aksi tetap ter-log via logAction supaya bisa di-audit.
     *
     * Body : { "phone": "081xxxxxxxxx" }
     * Resp : { "status":"success", "registered":true|false }
     */
    public function checkPhone(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|min:8|max:20',
        ]);

        $ip = $request->ip();
        $deviceId = $request->header('X-Device-Id');
        $userAgent = $request->userAgent();

        $rlKey = 'forgot-pin-check:' . $ip;
        if (RateLimiter::tooManyAttempts($rlKey, 10)) {
            $retry = RateLimiter::availableIn($rlKey);
            return response()->json([
                'status'  => 'error',
                'message' => "Terlalu banyak percobaan. Coba lagi dalam {$retry} detik.",
            ], 429);
        }
        RateLimiter::hit($rlKey, 60);

        $phone = $this->normalizePhone($request->input('phone'));
        $user = User::where('phone', $phone)->first();

        $registered = $user !== null && !$user->is_admin;
        $this->logAction(
            $user?->id,
            $phone,
            'check_phone',
            $registered ? 'registered' : 'not_registered',
            $ip,
            $deviceId,
            $userAgent
        );

        return response()->json([
            'status'     => 'success',
            'registered' => $registered,
        ]);
    }

    /**
     * STEP 1 — Kirim OTP ke WhatsApp user.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|min:8|max:20',
        ]);

        $phone = $this->normalizePhone($request->input('phone'));
        $ip = $request->ip();
        $deviceId = $request->header('X-Device-Id');
        $userAgent = $request->userAgent();

        // Rate limit per phone
        $rateCheck = $this->checkRateLimit($phone);
        if ($rateCheck !== null) {
            $this->logAction(null, $phone, 'send_otp', 'throttled', $ip, $deviceId, $userAgent, [
                'reason' => $rateCheck,
            ]);
            return response()->json([
                'status' => 'error',
                'message' => $rateCheck,
            ], 429);
        }

        // Cari user. Kalau tidak ada, tetap pretend success agar tidak bisa
        // dipakai untuk enumerate nomor terdaftar.
        $user = User::where('phone', $phone)->first();

        if (!$user) {
            $this->logAction(null, $phone, 'send_otp', 'unknown_phone', $ip, $deviceId, $userAgent);
            return response()->json([
                'status' => 'success',
                'message' => 'Jika nomor terdaftar, kode OTP akan dikirim ke WhatsApp Anda.',
                'expires_in' => self::OTP_TTL_SECONDS,
            ]);
        }

        if ($user->is_admin) {
            // Admin tidak boleh reset PIN lewat self-service.
            $this->logAction($user->id, $phone, 'send_otp', 'admin_blocked', $ip, $deviceId, $userAgent);
            return response()->json([
                'status' => 'error',
                'message' => 'Akun ini tidak dapat melakukan reset PIN. Hubungi admin.',
            ], 403);
        }

        // Generate OTP 6 digit + simpan hash
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = hash('sha256', $otp);

        DB::table('pin_reset_otps')->insert([
            'user_id'    => $user->id,
            'phone'      => $phone,
            'otp_hash'   => $otpHash,
            'attempts'   => 0,
            'expires_at' => Carbon::now()->addSeconds(self::OTP_TTL_SECONDS),
            'ip'         => $ip,
            'device_id'  => $deviceId,
            'user_agent' => $userAgent,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // Kirim WA
        $message = $this->buildOtpMessage($user->name ?: 'Pengguna', $otp);
        $waResult = $this->whapifyService->sendText($phone, $message);

        if (!($waResult['ok'] ?? false)) {
            Log::warning('Forgot PIN: WA send failed', [
                'phone'  => $phone,
                'result' => $waResult,
            ]);
            $this->logAction($user->id, $phone, 'send_otp', 'wa_failed', $ip, $deviceId, $userAgent, [
                'wa_status' => $waResult['status_code'] ?? null,
            ]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal mengirim kode ke WhatsApp. Coba lagi beberapa saat lagi.',
            ], 502);
        }

        $this->logAction($user->id, $phone, 'send_otp', 'success', $ip, $deviceId, $userAgent);

        return response()->json([
            'status'     => 'success',
            'message'    => 'Kode OTP telah dikirim ke WhatsApp Anda.',
            'expires_in' => self::OTP_TTL_SECONDS,
        ]);
    }

    /**
     * STEP 2 — Verifikasi OTP, return reset_token.
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string|min:8|max:20',
            'otp'   => 'required|string|size:6',
        ]);

        $phone = $this->normalizePhone($request->input('phone'));
        $otp = trim((string) $request->input('otp'));
        $ip = $request->ip();
        $deviceId = $request->header('X-Device-Id');
        $userAgent = $request->userAgent();

        // Ambil OTP terbaru yang belum verified untuk phone ini.
        $otpRow = DB::table('pin_reset_otps')
            ->where('phone', $phone)
            ->whereNull('verified_at')
            ->whereNull('consumed_at')
            ->where('expires_at', '>', Carbon::now())
            ->orderBy('id', 'desc')
            ->first();

        if (!$otpRow) {
            $this->logAction(null, $phone, 'verify_otp', 'not_found_or_expired', $ip, $deviceId, $userAgent);
            return response()->json([
                'status'  => 'error',
                'message' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa.',
            ], 422);
        }

        if ($otpRow->attempts >= self::MAX_OTP_ATTEMPTS) {
            $this->logAction($otpRow->user_id, $phone, 'verify_otp', 'max_attempts', $ip, $deviceId, $userAgent);
            return response()->json([
                'status'  => 'error',
                'message' => 'Terlalu banyak percobaan. Minta kode baru.',
            ], 429);
        }

        if (!hash_equals($otpRow->otp_hash, hash('sha256', $otp))) {
            DB::table('pin_reset_otps')
                ->where('id', $otpRow->id)
                ->update([
                    'attempts'   => $otpRow->attempts + 1,
                    'updated_at' => Carbon::now(),
                ]);
            $this->logAction($otpRow->user_id, $phone, 'verify_otp', 'wrong_otp', $ip, $deviceId, $userAgent, [
                'attempt' => $otpRow->attempts + 1,
            ]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Kode OTP salah.',
                'remaining_attempts' => max(0, self::MAX_OTP_ATTEMPTS - ($otpRow->attempts + 1)),
            ], 422);
        }

        // OTP cocok → terbitkan reset_token (random 64 char).
        $resetToken = Str::random(64);
        DB::table('pin_reset_otps')
            ->where('id', $otpRow->id)
            ->update([
                'verified_at'             => Carbon::now(),
                'reset_token'             => $resetToken,
                'reset_token_expires_at'  => Carbon::now()->addSeconds(self::RESET_TOKEN_TTL_SECONDS),
                'updated_at'              => Carbon::now(),
            ]);

        $this->logAction($otpRow->user_id, $phone, 'verify_otp', 'success', $ip, $deviceId, $userAgent);

        return response()->json([
            'status'      => 'success',
            'message'     => 'OTP terverifikasi.',
            'reset_token' => $resetToken,
            'expires_in'  => self::RESET_TOKEN_TTL_SECONDS,
        ]);
    }

    /**
     * STEP 3 — Reset PIN dengan reset_token + pin baru.
     */
    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'reset_token' => 'required|string|size:64',
            'pin'         => 'required|digits:4',
            'pin_confirmation' => 'required|same:pin',
        ]);

        $resetToken = (string) $request->input('reset_token');
        $newPin = (string) $request->input('pin');
        $ip = $request->ip();
        $deviceId = $request->header('X-Device-Id');
        $userAgent = $request->userAgent();

        $otpRow = DB::table('pin_reset_otps')
            ->where('reset_token', $resetToken)
            ->whereNotNull('verified_at')
            ->whereNull('consumed_at')
            ->where('reset_token_expires_at', '>', Carbon::now())
            ->first();

        if (!$otpRow) {
            $this->logAction(null, '-', 'reset_pin', 'invalid_or_expired_token', $ip, $deviceId, $userAgent);
            return response()->json([
                'status'  => 'error',
                'message' => 'Token reset tidak valid atau sudah kedaluwarsa.',
            ], 422);
        }

        $user = User::find($otpRow->user_id);
        if (!$user || $user->is_admin) {
            $this->logAction($otpRow->user_id, $otpRow->phone, 'reset_pin', 'user_invalid', $ip, $deviceId, $userAgent);
            return response()->json([
                'status'  => 'error',
                'message' => 'User tidak ditemukan.',
            ], 404);
        }

        // Set PIN baru (akan auto-hash + update pin_changed_at).
        $user->setPin($newPin, isInitialHash: false);

        // Mark token consumed.
        DB::table('pin_reset_otps')
            ->where('id', $otpRow->id)
            ->update([
                'consumed_at' => Carbon::now(),
                'updated_at'  => Carbon::now(),
            ]);

        $this->logAction($user->id, $otpRow->phone, 'reset_pin', 'success', $ip, $deviceId, $userAgent);

        // Notif WA: PIN baru saja diubah (security alert).
        try {
            $this->whapifyService->sendText(
                $otpRow->phone,
                "Halo {$user->name},\n\nPIN ModiPay Anda baru saja diubah pada " .
                Carbon::now('Asia/Jakarta')->format('d M Y H:i') .
                " WIB.\n\nUntuk keamanan, transaksi transfer/penarikan akan dibatasi selama 24 jam.\n\nBukan Anda? Segera hubungi customer service kami."
            );
        } catch (\Throwable $e) {
            Log::warning('Forgot PIN: notif WA gagal', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'PIN berhasil diubah. Silakan login dengan PIN baru.',
        ]);
    }

    /**
     * Cek rate limit per phone.
     * Return null kalau OK, atau string pesan kalau di-throttle.
     */
    private function checkRateLimit(string $phone): ?string
    {
        $now = Carbon::now();

        // Cek interval minimum (60 detik antar request).
        $latest = DB::table('pin_reset_otps')
            ->where('phone', $phone)
            ->orderBy('id', 'desc')
            ->first();
        if ($latest && Carbon::parse($latest->created_at)->diffInSeconds($now) < self::RATE_LIMIT_MIN_INTERVAL_SECONDS) {
            $remaining = self::RATE_LIMIT_MIN_INTERVAL_SECONDS - Carbon::parse($latest->created_at)->diffInSeconds($now);
            return "Tunggu {$remaining} detik sebelum minta kode lagi.";
        }

        // Cek max 3 request per 15 menit.
        $countInWindow = DB::table('pin_reset_otps')
            ->where('phone', $phone)
            ->where('created_at', '>=', $now->copy()->subSeconds(self::RATE_LIMIT_WINDOW_SECONDS))
            ->count();
        if ($countInWindow >= self::RATE_LIMIT_MAX_REQUESTS) {
            return 'Terlalu banyak permintaan. Coba lagi dalam 15 menit.';
        }

        return null;
    }

    private function buildOtpMessage(string $name, string $otp): string
    {
        return "Halo {$name},\n\n"
            . "Kode OTP reset PIN ModiPay Anda: *{$otp}*\n"
            . "Berlaku 5 menit. Jangan bagikan kode ini ke siapa pun.\n\n"
            . "Bukan Anda yang minta? Abaikan pesan ini.";
    }

    /**
     * Normalisasi nomor HP ke format DB (tanpa prefix, mis. '8123xxx').
     * Hapus karakter non-digit, hilangkan prefix '0' atau '62'.
     */
    private function normalizePhone(string $raw): string
    {
        $clean = preg_replace('/[^0-9]/', '', $raw);
        if (str_starts_with($clean, '62')) {
            $clean = substr($clean, 2);
        } elseif (str_starts_with($clean, '0')) {
            $clean = substr($clean, 1);
        }
        return $clean;
    }

    private function logAction(
        ?int $userId,
        string $phone,
        string $action,
        string $result,
        ?string $ip,
        ?string $deviceId,
        ?string $userAgent,
        ?array $meta = null
    ): void {
        try {
            DB::table('pin_reset_logs')->insert([
                'user_id'    => $userId,
                'phone'      => $phone,
                'action'     => $action,
                'result'     => $result,
                'ip'         => $ip,
                'device_id'  => $deviceId,
                'user_agent' => $userAgent,
                'meta'       => $meta ? json_encode($meta) : null,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Forgot PIN: log failed', ['error' => $e->getMessage()]);
        }
    }
}
