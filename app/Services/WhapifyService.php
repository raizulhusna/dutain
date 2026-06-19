<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhapifyService
{
    public function sendText(string $recipient, string $message): array
    {
        $baseUrl = rtrim((string) config('services.whapify.base_url', 'https://whapify.id/api'), '/');
        $secret = (string) config('services.whapify.secret', '');
        $account = (string) config('services.whapify.account', '');
        $timeout = (int) config('services.whapify.timeout', 15);

        if ($secret === '' || $account === '') {
            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Konfigurasi Whapify belum lengkap',
                'response' => null,
            ];
        }

        $payload = [
            'secret' => $secret,
            'account' => $account,
            'recipient' => $this->normalizeRecipient($recipient),
            'type' => 'text',
            'message' => $message,
        ];

        try {
            $response = Http::asForm()
                ->timeout($timeout)
                ->post($baseUrl . '/send/whatsapp', $payload);

            $json = null;
            try {
                $json = $response->json();
            } catch (\Throwable $_) {
                $json = ['raw' => $response->body()];
            }

            $providerStatus = null;
            if (is_array($json) && array_key_exists('status', $json)) {
                $providerStatus = is_numeric($json['status']) ? (int) $json['status'] : null;
            }

            $ok = $response->successful() && ($providerStatus === null || ($providerStatus >= 200 && $providerStatus < 300));
            if (!$ok) {
                Log::warning('Whapify send failed', [
                    'http_status' => $response->status(),
                    'provider_status' => $providerStatus,
                    'recipient' => $payload['recipient'],
                    'body' => $json,
                ]);
            }

            $message = 'Gagal mengirim WhatsApp';
            if ($ok) {
                $message = 'WhatsApp terkirim';
            } elseif (is_array($json) && !empty($json['message']) && is_string($json['message'])) {
                $message = (string) $json['message'];
            }

            return [
                'ok' => $ok,
                'status_code' => $response->status(),
                'message' => $message,
                'response' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('Whapify request exception', [
                'recipient' => $payload['recipient'],
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'status_code' => 500,
                'message' => 'Gagal menghubungi Whapify',
                'response' => ['error' => $e->getMessage()],
            ];
        }
    }

    public function normalizeRecipient(string $recipient): string
    {
        $digits = preg_replace('/\D+/', '', $recipient) ?? '';
        if ($digits === '') return '';

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }
}
