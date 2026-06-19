<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZenzivaService
{
    private string $apiKey;
    private string $brand;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.otpid.api_key');
        $this->brand = config('services.otpid.brand', 'Modipay');
        $this->baseUrl = 'https://api.otp.id/v2';
    }

    /**
     * Send OTP via OTP.id (WhatsApp or SMS)
     */
    public function sendOtp(string $phone, string $channel = 'wa-generic'): array
    {
        // Clean phone: remove spaces, dashes, parens; ensure 62 prefix
        $phone = preg_replace('/[\s\-\(\)\+]/', '', $phone);
        if (str_starts_with($phone, '08')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        }

        $payload = [
            'number' => $phone,
            'otp_length' => 6,
            'brand' => $this->brand,
            'channel' => $channel,
        ];

        $response = Http::timeout(30)
            ->withHeaders(['x-api-key' => $this->apiKey])
            ->post("{$this->baseUrl}/send", $payload);

        $result = $response->json() ?? [];

        Log::info('OTP.id send response', [
            'phone' => $phone,
            'channel' => $channel,
            'status' => $response->status(),
            'body' => $result,
        ]);

        if ($response->failed() || empty($result['data']['otp_id'])) {
            return ['success' => false, 'message' => $result['message'] ?? 'Gagal mengirim OTP'];
        }

        return [
            'success' => true,
            'otp_id' => $result['data']['otp_id'],
            'otp_code' => $result['data']['otp'] ?? null,
        ];
    }

    /**
     * Verify OTP via OTP.id
     */
    public function verifyOtp(string $otpId, string $inputOtp): array
    {
        $response = Http::timeout(30)
            ->withHeaders(['x-api-key' => $this->apiKey])
            ->post("{$this->baseUrl}/verify", [
                'otp_id' => $otpId,
                'input_otp' => $inputOtp,
            ]);

        $result = $response->json() ?? [];

        if ($response->failed()) {
            Log::error('OTP.id verify error', [
                'otp_id' => $otpId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return ['success' => false, 'message' => $result['message'] ?? 'Verifikasi gagal'];
        }

        $verified = ($result['data']['status'] ?? '') === 'verified';

        return ['success' => $verified, 'message' => $result['message'] ?? ($verified ? 'OTP valid' : 'OTP salah')];
    }
}
