<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin client for the OnixPayz REST API (https://onixpayz.com/docs).
 *
 * The mobile app only needs QRIS payments, so this service exposes the
 * minimum surface required: create a QRIS payment, fetch its detail and
 * verify webhook signatures.
 */
class OnixPayzService
{
    private string $apiKey;
    private string $baseUrl;
    private string $webhookSecret;

    public function __construct()
    {
        $this->apiKey = (string) config('services.onixpayz.api_key');
        $this->baseUrl = rtrim((string) config('services.onixpayz.base_url'), '/');
        $this->webhookSecret = (string) config('services.onixpayz.webhook_secret');
    }

    private function headers(): array
    {
        return [
            'X-API-Key' => $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    private function callbackUrl(): string
    {
        return rtrim((string) config('app.url'), '/') . '/api/webhooks/onixpayz';
    }

    /**
     * Create a QRIS payment.
     *
     * Note: we use the general `/pay` endpoint (not `/pay/qris`) because
     * `/pay/qris` requires a static QRIS to be uploaded under the merchant
     * dashboard. The general endpoint generates a dynamic QRIS string
     * automatically (currently routed to Shopee Pay channel).
     *
     * Required:
     *   amount        — IDR (>= 1000)
     *
     * Optional (passed through to the OnixPayz API):
     *   external_id, description, customer_name, customer_email, customer_phone,
     *   callback_url (defaults to our /api/webhooks/onixpayz), success_url,
     *   expires_in (minutes), metadata.
     *
     * Returns the normalized payment payload from OnixPayz.
     */
    public function createQrisPayment(array $payload): array
    {
        $payload['callback_url'] = $payload['callback_url'] ?? $this->callbackUrl();

        $response = Http::timeout(30)
            ->withHeaders($this->headers())
            ->post("{$this->baseUrl}/pay", $payload);

        $data = $response->json() ?? [];

        Log::info('OnixPayz payment create response', [
            'status' => $response->status(),
            'external_id' => $payload['external_id'] ?? null,
            'success' => $data['success'] ?? null,
        ]);

        if (!$response->successful() || ($data['success'] ?? false) === false) {
            throw new \RuntimeException(
                $data['message'] ?? 'Gagal membuat pembayaran QRIS OnixPayz.'
            );
        }

        return $data['payment'] ?? $data['data'] ?? $data;
    }

    /**
     * Fetch a payment by id, reference id (NX...) or external id.
     */
    public function getPayment(string $id): array
    {
        $response = Http::timeout(15)
            ->withHeaders($this->headers())
            ->get("{$this->baseUrl}/pay/{$id}");

        $data = $response->json() ?? [];

        if (!$response->successful()) {
            throw new \RuntimeException(
                $data['message'] ?? 'Gagal memuat detail pembayaran OnixPayz.'
            );
        }

        return $data['data'] ?? $data;
    }

    /**
     * Verify webhook signature (HMAC-SHA256 of raw body using the webhook secret).
     */
    public function verifySignature(string $rawBody, string $signature): bool
    {
        if ($signature === '' || $this->webhookSecret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret);
        return hash_equals($expected, $signature);
    }
}
