<?php

namespace App\Services;

use App\Models\DigiflazzProduct;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DigiflazzService
{
    private string $username;
    private string $apiKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->username = config('services.digiflazz.username');
        $this->apiKey = config('services.digiflazz.api_key');
        $this->baseUrl = config('services.digiflazz.base_url');
    }

    private function generateSign(string $suffix = 'pricelist'): string
    {
        return md5($this->username . $this->apiKey . $suffix);
    }

    /**
     * Place an order (transaction) on Digiflazz
     */
    public function placeOrder(string $buyerSkuCode, string $customerNo, string $refId): array
    {
        $payload = [
            'username' => $this->username,
            'buyer_sku_code' => $buyerSkuCode,
            'customer_no' => $customerNo,
            'ref_id' => $refId,
            'sign' => $this->generateSign($refId),
        ];

        // Enable testing mode when DIGIFLAZZ_TESTING=true in .env
        if (config('services.digiflazz.testing')) {
            $payload['testing'] = true;
            $payload['commands'] = 'sukses';
        }

        $response = Http::timeout(30)->post("{$this->baseUrl}/transaction", $payload);

        if ($response->failed()) {
            Log::error('Digiflazz transaction error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return ['error' => 'Gagal menghubungi provider'];
        }

        $data = $response->json('data', []);

        $status = $data['status'] ?? null;

        // Only treat 'Gagal' as error. 'Pending' and 'Sukses' should be returned as data.
        if ($status === 'Gagal') {
            return ['error' => $data['message'] ?? 'Transaksi gagal'];
        }

        return $data;
    }

    /**
     * Check transaction status by ref_id (untuk polling Pending → Sukses)
     */
    public function checkStatus(string $refId): array
    {
        $payload = [
            'commands'  => 'transaction-status',
            'username'  => $this->username,
            'buyer_sku_code' => '',
            'customer_no'    => '',
            'ref_id'    => $refId,
            'sign'      => $this->generateSign($refId),
        ];

        $response = Http::timeout(15)->post("{$this->baseUrl}/transaction", $payload);

        if ($response->failed()) {
            return ['error' => 'Gagal cek status transaksi'];
        }

        return $response->json('data', []);
    }


    /**
     * Fetch price list from Digiflazz API
     */
    public function fetchPriceList(string $cmd = 'prepaid', ?string $category = null, ?string $brand = null): array
    {
        $payload = [
            'cmd' => $cmd,
            'username' => $this->username,
            'sign' => $this->generateSign(),
        ];

        if ($category) {
            $payload['category'] = $category;
        }
        if ($brand) {
            $payload['brand'] = $brand;
        }

        $response = Http::timeout(30)->post("{$this->baseUrl}/price-list", $payload);

        if ($response->failed()) {
            Log::error('Digiflazz API error', [
                'status' => $response->status(),
                'body' => $response->body(),
                'payload' => $payload,
            ]);
            return [
                'ok' => false,
                'message' => 'Gagal menghubungi Digiflazz',
                'data' => [],
            ];
        }

        $json = $response->json();
        $data = $json['data'] ?? [];

        // Error object: {"data":{"rc":"83","message":"..."}}
        if (is_array($data) && isset($data['rc'])) {
            $msg = $data['message'] ?? 'Error rc=' . $data['rc'];
            Log::warning('Digiflazz price-list API error', [
                'rc'      => $data['rc'],
                'message' => $msg,
                'payload' => $payload,
            ]);
            return ['ok' => false, 'message' => $msg, 'data' => []];
        }

        if (is_string($data)) {
            Log::warning('Digiflazz price-list returned string data', [
                'payload' => $payload,
                'response' => $json,
            ]);
            return ['ok' => false, 'message' => $data, 'data' => []];
        }

        if (!is_array($data)) {
            Log::warning('Digiflazz price-list returned unexpected data shape', [
                'payload' => $payload,
                'response' => $json,
            ]);
            return ['ok' => false, 'message' => 'Format data Digiflazz tidak valid', 'data' => []];
        }

        return [
            'ok' => true,
            'message' => null,
            'data' => $data,
        ];
    }

    /**
     * Sync products from Digiflazz to local database
     */
    public function syncProducts(string $cmd = 'prepaid', ?string $category = null, ?string $brand = null): array
    {
        $result = $this->fetchPriceList($cmd, $cmd === 'prepaid' ? $category : null, $brand);
        $products = $result['data'] ?? [];

        if (!($result['ok'] ?? false)) {
            return [
                'synced' => 0,
                'errors' => $result['message'] ?? 'Gagal mengambil data produk dari API',
            ];
        }

        if (empty($products)) {
            return ['synced' => 0, 'errors' => 'No products returned from API'];
        }

        $synced = 0;

        foreach ($products as $product) {
            if (!is_array($product)) {
                Log::warning('Digiflazz sync skipped invalid product entry', [
                    'cmd' => $cmd,
                    'category' => $category,
                    'brand' => $brand,
                    'product' => $product,
                ]);
                continue;
            }

            if (empty($product['buyer_sku_code']) || empty($product['product_name']) || empty($product['category']) || empty($product['brand'])) {
                Log::warning('Digiflazz sync skipped incomplete product entry', [
                    'cmd' => $cmd,
                    'category' => $category,
                    'brand' => $brand,
                    'product' => $product,
                ]);
                continue;
            }

            $classification = $this->classifyLocalCategory($product, $cmd);

            $data = [
                'product_name' => $product['product_name'],
                'category' => $product['category'],
                'local_category' => $classification['local_category'],
                'local_subcategory' => $classification['local_subcategory'],
                'brand' => $product['brand'],
                'seller_name' => $product['seller_name'],
                'buyer_product_status' => $product['buyer_product_status'] ?? true,
                'seller_product_status' => $product['seller_product_status'] ?? true,
                'desc' => $product['desc'] ?? null,
                'cmd' => $cmd,
            ];

            if ($cmd === 'prepaid') {
                $data['type'] = $product['type'] ?? null;
                $data['price'] = $product['price'] ?? 0;
                $basePrice = (float) ($product['price'] ?? 0);
                $data['price_bronze'] = round($basePrice * 1.05, 2);
                $data['price_gold'] = round($basePrice * 1.03, 2);
                $data['price_platinum'] = $basePrice;
                $data['price_specia'] = $basePrice;
                $data['coins_reward'] = max(1, (int) floor($basePrice / 10000));
                $data['unlimited_stock'] = $product['unlimited_stock'] ?? false;
                $data['stock'] = $product['stock'] ?? 0;
                $data['multi'] = $product['multi'] ?? false;
                $data['start_cut_off'] = $product['start_cut_off'] ?? null;
                $data['end_cut_off'] = $product['end_cut_off'] ?? null;
            } else {
                $data['admin'] = $product['admin'] ?? 0;
                $data['commission'] = $product['commission'] ?? 0;
                $basePrice = (float) ($product['admin'] ?? 0);
                $data['price_bronze'] = round($basePrice * 1.05, 2);
                $data['price_gold'] = round($basePrice * 1.03, 2);
                $data['price_platinum'] = $basePrice;
                $data['price_specia'] = $basePrice;
                $data['coins_reward'] = max(1, (int) floor($basePrice / 10000));
            }

            DigiflazzProduct::updateOrCreate(
                ['buyer_sku_code' => $product['buyer_sku_code']],
                $data
            );

            $synced++;
        }

        return ['synced' => $synced, 'errors' => null];
    }

    private function classifyLocalCategory(array $product, string $cmd): array
    {
        $providerCategory = strtolower(trim((string) ($product['category'] ?? '')));
        $providerType = strtolower(trim((string) ($product['type'] ?? '')));
        $name = strtolower(trim((string) ($product['product_name'] ?? '')));
        $brand = strtoupper(trim((string) ($product['brand'] ?? '')));

        if ($cmd === 'pasca') {
            if (str_contains($providerCategory, 'listrik') || str_contains($providerCategory, 'pln')) {
                return ['local_category' => 'Tagihan Listrik', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($providerCategory, 'bpjs')) {
                return ['local_category' => 'BPJS', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($providerCategory, 'pdam')) {
                return ['local_category' => 'PDAM', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($providerCategory, 'internet') || str_contains($providerCategory, 'wifi')) {
                return ['local_category' => 'Tagihan Internet', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($providerCategory, 'telepon')) {
                return ['local_category' => 'Telepon Pascabayar', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($providerCategory, 'tv')) {
                return ['local_category' => 'TV Kabel', 'local_subcategory' => $brand ?: null];
            }

            return ['local_category' => 'Lainnya', 'local_subcategory' => $brand ?: null];
        }

        if ($providerCategory === 'pulsa') {
            if (str_contains($providerType, 'transfer') || str_contains($name, 'transfer')) {
                return ['local_category' => 'Pulsa Transfer', 'local_subcategory' => $brand ?: null];
            }

            return ['local_category' => 'Pulsa', 'local_subcategory' => $brand ?: null];
        }

        if ($providerCategory === 'data') {
            return ['local_category' => 'Paket Data', 'local_subcategory' => $brand ?: null];
        }

        if ($providerCategory === 'pln') {
            if (str_contains($providerType, 'token') || str_contains($name, 'token')) {
                return ['local_category' => 'Token Listrik', 'local_subcategory' => $brand ?: null];
            }

            return ['local_category' => 'Tagihan Listrik', 'local_subcategory' => $brand ?: null];
        }

        if (str_contains($providerCategory, 'sms') || str_contains($providerCategory, 'telpon') || str_contains($providerCategory, 'telepon')) {
            return ['local_category' => 'Paket Telpon', 'local_subcategory' => $brand ?: null];
        }

        if ($providerCategory === 'games') {
            return ['local_category' => 'Voucher Game', 'local_subcategory' => $brand ?: null];
        }

        if ($providerCategory === 'tv') {
            return ['local_category' => 'Voucher TV', 'local_subcategory' => $brand ?: null];
        }

        if ($providerCategory === 'e-money') {
            if (str_contains($name, 'grab') || str_contains($name, 'gojek') || str_contains($name, 'driver')) {
                return ['local_category' => 'Saldo Ojol', 'local_subcategory' => $brand ?: null];
            }

            if (str_contains($name, 'toll') || str_contains($name, 'e-toll') || str_contains($name, 'etoll')) {
                return ['local_category' => 'E-Toll', 'local_subcategory' => $brand ?: null];
            }

            return ['local_category' => 'E-Money', 'local_subcategory' => $brand ?: null];
        }

        if ($providerCategory === 'voucher') {
            if (str_contains($name, 'google play')) {
                return ['local_category' => 'Google Play', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($name, 'spotify')) {
                return ['local_category' => 'Spotify', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($name, 'netflix')) {
                return ['local_category' => 'Netflix', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($name, 'telegram')) {
                return ['local_category' => 'Telegram', 'local_subcategory' => $brand ?: null];
            }
            if (str_contains($name, 'tiktok')) {
                return ['local_category' => 'TikTok', 'local_subcategory' => $brand ?: null];
            }

            return ['local_category' => 'Voucher Lainnya', 'local_subcategory' => $brand ?: null];
        }

        return ['local_category' => 'Lainnya', 'local_subcategory' => $brand ?: null];
    }

    /**
     * Inquiry PLN prepaid - validate customer before buying token
     * Uses separate endpoint /v1/inquiry-pln with different sign formula
     */
    public function inquiryPln(string $customerNo): array
    {
        $sign = md5($this->username . $this->apiKey . $customerNo);

        $payload = [
            'username' => $this->username,
            'customer_no' => $customerNo,
            'sign' => $sign,
        ];

        $response = Http::timeout(30)->post("{$this->baseUrl}/inquiry-pln", $payload);

        if ($response->failed()) {
            Log::error('Digiflazz inquiry-pln error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return ['error' => 'Gagal menghubungi provider'];
        }

        $data = $response->json('data', []);

        if (isset($data['rc']) && !in_array($data['rc'], ['00', '01', '02'])) {
            return ['error' => $data['message'] ?? 'Cek pelanggan gagal'];
        }

        return $data;
    }

    /**
     * Inquiry for postpaid (pasca) product - check bill before payment
     */
    public function inquiry(string $buyerSkuCode, string $customerNo, string $refId, ?float $amount = null): array
    {
        $payload = [
            'commands' => 'inq-pasca',
            'username' => $this->username,
            'buyer_sku_code' => $buyerSkuCode,
            'customer_no' => $customerNo,
            'ref_id' => $refId,
            'sign' => $this->generateSign($refId),
        ];

        if ($amount !== null) {
            $payload['amount'] = $amount;
        }

        $response = Http::timeout(30)->post("{$this->baseUrl}/transaction", $payload);

        if ($response->failed()) {
            Log::error('Digiflazz inquiry error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return ['error' => 'Gagal menghubungi provider'];
        }

        $data = $response->json('data', []);

        if (isset($data['rc']) && !in_array($data['rc'], ['00', '01', '02'])) {
            return ['error' => $data['message'] ?? 'Cek tagihan gagal'];
        }

        return $data;
    }

    /**
     * Pay postpaid (pasca) bill after inquiry
     */
    public function payPostpaid(string $buyerSkuCode, string $customerNo, string $refId): array
    {
        $payload = [
            'commands' => 'pay-pasca',
            'username' => $this->username,
            'buyer_sku_code' => $buyerSkuCode,
            'customer_no' => $customerNo,
            'ref_id' => $refId,
            'sign' => $this->generateSign($refId),
        ];

        $response = Http::timeout(30)->post("{$this->baseUrl}/transaction", $payload);

        if ($response->failed()) {
            Log::error('Digiflazz pay-pasca error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return ['error' => 'Gagal menghubungi provider'];
        }

        $data = $response->json('data', []);

        if (isset($data['rc']) && !in_array($data['rc'], ['00', '01', '02'])) {
            return ['error' => $data['message'] ?? 'Pembayaran gagal'];
        }

        return $data;
    }

    public function getBalance(): array
    {
        $payload = [
            'cmd'      => 'deposit',
            'username' => $this->username,
            'sign'     => md5($this->username . $this->apiKey . 'depo'),
        ];

        $response = Http::timeout(10)->post("{$this->baseUrl}/cek-saldo", $payload);

        if ($response->failed()) {
            return ['error' => 'Gagal cek saldo Digiflazz'];
        }

        return $response->json('data', []);
    }

    /**
     * Sync both prepaid and pasca products
     */
    public function syncAll(): array
    {
        $prepaid = $this->syncProducts('prepaid');
        $pasca = $this->syncProducts('pasca');

        return [
            'prepaid' => $prepaid,
            'pasca' => $pasca,
        ];
    }
}
