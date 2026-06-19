<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DigiflazzProduct;
use App\Models\Transaction;
use App\Services\DigiflazzService;
use App\Services\LoketbayarService;
use App\Services\PpobProductService;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DigiflazzController extends Controller
{
    private function extractRecipientNameFromSn(?string $sn): ?string
    {
        if (!$sn) return null;

        $sn = trim($sn);
        if ($sn === '') return null;

        // Common format: 0823xxxx/GOPAY FULL NAME
        if (preg_match('/^[^\/]+\/[A-Z0-9_\-]+\s+(.+)$/i', $sn, $m)) {
            $name = trim($m[1]);
            return $name !== '' ? $name : null;
        }

        // Fallback after slash
        if (str_contains($sn, '/')) {
            $parts = explode('/', $sn, 2);
            $tail = trim($parts[1] ?? '');
            if ($tail !== '') return $tail;
        }

        return null;
    }

    /**
     * Map Digiflazz brand names to API Games game codes
     */
    private const GAME_CODE_MAP = [
        'FREE FIRE' => 'freefire',
        'MOBILE LEGENDS' => 'mobilelegend',
    ];

    private function normalizeCode(?string $value): ?string
    {
        if ($value === null) return null;
        $value = trim($value);
        if ($value === '') return null;

        $value = strtolower($value);
        $value = str_replace(['&', '/', '+'], ' ', $value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        return trim($value, '_') ?: null;
    }

    private function mapLegacyCategoryToCode(?string $category, ?string $brand = null, ?string $initialBrand = null): ?string
    {
        $categoryNorm = strtoupper(trim((string) $category));
        $brandNorm = strtoupper(trim((string) $brand));
        $initialNorm = strtoupper(trim((string) $initialBrand));

        if ($categoryNorm === 'E-TOLL') { return 'etoll'; }
        if ($categoryNorm === 'SALDO OJOL') { return 'ojol'; }

        if ($categoryNorm === 'E-MONEY') {
            if (str_contains($brandNorm, 'TOLL') || str_contains($brandNorm, 'TAPCASH') || str_contains($brandNorm, 'BRIZZI') || str_contains($initialNorm, 'TOLL') || str_contains($initialNorm, 'TAPCASH') || str_contains($initialNorm, 'BRIZZI')) {
                return 'etoll';
            }
            if (str_contains($brandNorm, 'GRAB') || str_contains($brandNorm, 'GO PAY') || str_contains($brandNorm, 'GOPAY') || str_contains($initialNorm, 'GRAB') || str_contains($initialNorm, 'GO PAY') || str_contains($initialNorm, 'GOPAY')) {
                return 'ojol';
            }
            return 'emoney';
        }

        return $this->normalizeCode($category);
    }

    private function applyCategoryFilter($query, ?string $categoryCode = null, ?string $legacyCategory = null)
    {
        $code = $this->normalizeCode($categoryCode);

        if (!$code && $legacyCategory) {
            $code = $this->mapLegacyCategoryToCode($legacyCategory);
        }

        switch ($code) {
            case 'etoll':
                return $query->where('category', 'E-Money')->where('local_category', 'E-Toll');
            case 'ojol':
                return $query->where('category', 'E-Money')->where('local_category', 'Saldo Ojol');
            case 'emoney':
                return $query->where('category', 'E-Money')->whereNotIn('local_category', ['E-Toll', 'Saldo Ojol']);
            default:
                if ($legacyCategory) {
                    return $query->byCategory($legacyCategory);
                }
                return $query;
        }
    }

    private function applyHiddenCatalogRules($query, ?string $categoryCode = null, ?string $legacyCategory = null)
    {
        $code = $this->normalizeCode($categoryCode);

        if (!$code && $legacyCategory) {
            $code = $this->mapLegacyCategoryToCode($legacyCategory);
        }

        if ($code === 'emoney') {
            $query->whereRaw('LOWER(product_name) NOT LIKE ?', ['%cek nama pengguna%']);
        }

        return $query;
    }

    /**
     * Check game username via Digiflazz (order) or API Games
     */
    public function checkGameUsername(Request $request): JsonResponse
    {
        $request->validate([
            'game_code' => 'required|string',
            'user_id'   => 'required|string',
            'provider'  => 'nullable|string|in:apigames,digiflazz',
        ]);

        $provider = $request->input('provider', 'apigames');
        $gameCode = $request->input('game_code');
        $userId   = $request->input('user_id');


        if ($provider === 'digiflazz') {
            $skuMap = [
                'mobilelegend' => 'MLU',
                'freefire'     => null,
            ];
            $sku = $skuMap[$gameCode] ?? null;
            if (!$sku) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Cek username belum tersedia untuk game ini',
                ], 422);
            }

            $service = app(DigiflazzService::class);
            $refId   = 'CU-' . Str::upper(Str::random(12));
            $result  = $service->placeOrder($sku, $userId, $refId);

            if (isset($result['error'])) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $result['error'],
                ], 422);
            }

            $status = strtoupper((string) ($result['status'] ?? ''));

            if ($status === 'GAGAL') {
                return response()->json([
                    'status'  => 'error',
                    'message' => $result['message'] ?? 'ID Player tidak ditemukan',
                ], 404);
            }

            // Jika Pending, tunggu 1.5s lalu retry dengan ref_id yang sama
            if ($status === 'PENDING' || (string) ($result['rc'] ?? '') === '03') {
                usleep(1500000);
                $result = $service->placeOrder($sku, $userId, $refId);
                if (isset($result['error'])) {
                    return response()->json(['status' => 'error', 'message' => $result['error']], 422);
                }
                $status = strtoupper((string) ($result['status'] ?? ''));
            }

            $sn = $result['sn'] ?? '';

            // Parse sn field: "User ID 210063656 Zone 9069 / Username ᴋɪɴɢ•ᴅ / Region = ID"
            $username = '';
            $userId   = '';
            $zone     = '';
            $region   = '';

            if (!empty($sn)) {
                if (preg_match('/User\s+ID\s+(\d+)/i', $sn, $m))           $userId   = $m[1];
                if (preg_match('/Zone\s+(\d+)/i', $sn, $m))                 $zone     = $m[1];
                if (preg_match('/Username\s+(.+?)(?:\s*\/|$)/iu', $sn, $m)) $username = trim($m[1]);
                if (preg_match('/Region\s*=\s*(.+)/i', $sn, $m))            $region   = trim($m[1]);
            }

            // Fallback ke customer_name jika sn tidak bisa di-parse
            if (empty($username)) {
                $username = $result['customer_name'] ?? '';
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'username'      => $username,
                    'user_id'       => $userId,
                    'zone'          => $zone,
                    'region'        => $region,
                    'sn'            => $sn,
                    'is_valid'      => true,
                    'digiflazz_ref' => $refId,
                ],
            ]);
        }

        // apigames.id provider (fallback)
        if (!in_array($gameCode, ['freefire', 'mobilelegend'])) {
            return response()->json(['message' => 'Kode game tidak valid'], 422);
        }

        $merchantId = env('APIGAMES_MERCHANT_ID');
        $secretKey  = env('APIGAMES_SECRET_KEY');

        if (!$merchantId || !$secretKey) {
            return response()->json(['message' => 'Konfigurasi API Games belum diatur'], 500);
        }

        $signature = md5($merchantId . $secretKey);
        $url = "https://v1.apigames.id/merchant/{$merchantId}/cek-username/{$gameCode}";

        try {
            $response = Http::timeout(15)->get($url, [
                'user_id'   => $userId,
                'signature' => $signature,
            ]);

            $data = $response->json();

            if (!$data || ($data['data']['is_valid'] ?? false) === false) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'ID Game tidak ditemukan',
                ], 404);
            }

            $apiUsername = $data['data']['username'] ?? '';

            // Untuk Mobile Legends: userId = semua digit kecuali 4 terakhir, zone = 4 digit terakhir
            $mlUserId = '';
            $mlZone   = '';
            if ($gameCode === 'mobilelegend' && strlen($userId) > 4) {
                $mlUserId = substr($userId, 0, strlen($userId) - 4);
                $mlZone   = substr($userId, -4);
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'username' => $apiUsername,
                    'user_id'  => $mlUserId,
                    'zone'     => $mlZone,
                    'region'   => '',
                    'is_valid' => true,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('API Games check username failed', [
                'game_code' => $gameCode,
                'user_id'   => $userId,
                'error'     => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal memeriksa ID Game',
            ], 500);
        }
    }

    /**
     * Get list of product categories
     */
    public function categories(Request $request): JsonResponse
    {
        $cmd  = $request->query('cmd', 'prepaid');
        $ppob = app(PpobProductService::class);

        $categories = $ppob->getCategories($cmd);

        return response()->json([
            'status' => 'success',
            'data'   => $categories,
        ]);
    }

    /**
     * Get brands for a specific category
     */
    public function brands(Request $request): JsonResponse
    {
        $cmd               = $request->query('cmd', 'prepaid');
        $category          = $request->query('category');
        $categoryCode      = $request->query('category_code');
        $productTypeFilter = $request->query('product_type');
        $version           = (int) $request->query('version', 1);
        $ppob              = app(PpobProductService::class);

        $brandsData           = $ppob->getBrands($cmd, $categoryCode, $category, $productTypeFilter);
        $brands               = $brandsData['merged'];
        $categoryCodeResolved = $ppob->normalizeCode($categoryCode)
            ?? $ppob->mapLegacyCategoryToCode($category);

        if ($version >= 2) {
            $data = $brands->map(fn ($name) => [
                'brand_code'    => $ppob->normalizeCode($name),
                'name'          => $name,
                'category_code' => $categoryCodeResolved,
                'is_active'     => true,
            ])->values();

            return response()->json([
                'status'  => 'success',
                'version' => 2,
                'data'    => $data,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $brands,
        ]);
    }

    /**
     * Get products with optional filters
     */
    public function products(Request $request): JsonResponse
    {
        $cmd               = $request->query('cmd', 'prepaid');
        $category          = $request->query('category');
        $categoryCode      = $request->query('category_code');
        $brand             = $request->query('brand');
        $brandCode         = $request->query('brand_code');
        $search            = $request->query('search');
        $productTypeFilter = $request->query('product_type');
        $tokenListrik      = filter_var($request->query('token_listrik'), FILTER_VALIDATE_BOOLEAN);
        $version           = (int) $request->query('version', 1);
        $ppob              = app(PpobProductService::class);
        $user              = $request->user();

        $result = $ppob->getProducts($cmd, $categoryCode, $category, $brand, $brandCode, $search, $user, $productTypeFilter, $tokenListrik);

        if ($version >= 2) {
            $result = $result->map(function ($row) use ($ppob) {
                $row['category_code'] = $ppob->mapLegacyCategoryToCode($row['category'] ?? null, $row['brand'] ?? null);
                $row['brand_code']    = $ppob->normalizeCode($row['brand'] ?? null);
                $row['product_code']  = $row['buyer_sku_code'] ?? null;
                return $row;
            });

            return response()->json([
                'status'  => 'success',
                'version' => 2,
                'data'    => $result,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $result,
        ]);
    }

    /**
     * Sync products from Digiflazz API
     */
    public function sync(Request $request, DigiflazzService $service): JsonResponse
    {
        $cmd = $request->input('cmd');

        if ($cmd) {
            $result = $service->syncProducts($cmd);
        } else {
            $result = $service->syncAll();
        }

        return response()->json([
            'status' => 'success',
            'data' => $result,
        ]);
    }

    /**
     * Purchase a PPOB product
     */
    public function purchase(Request $request, DigiflazzService $service, PushNotificationService $pushNotificationService): JsonResponse
    {
        $request->validate([
            'buyer_sku_code'  => 'required|string',
            'customer_no'     => 'required|string',
            'provider'        => 'nullable|in:digiflazz,loketbayar',
            'pin'             => 'nullable|string',
            'biometric_auth'  => 'nullable|boolean',
            'payment_source'  => 'nullable|in:saldo,limit',
        ]);

        $user     = $request->user();
        $provider = $request->input('provider');
        $paymentSource = $request->input('payment_source', 'saldo');

        // PIN validation
        if ($user->pin_required && !$request->boolean('biometric_auth') && $user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        // Find product from the right table
        $ppob    = app(PpobProductService::class);
        $product = $ppob->findByCode($request->buyer_sku_code, $provider);
        if (!$product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        // Detect provider from model class if not passed
        if (!$provider) {
            $provider = ($product instanceof \App\Models\DigiflazzProduct) ? 'digiflazz' : 'loketbayar';
        }

        // Price: tier-based untuk kedua provider.
        if ($provider === 'digiflazz') {
            $price = (float) ($product->{$user->getPriceField()} ?? $product->price);
            if ($product->isPromoActive()) {
                $price = (float) $product->promo_price;
            }
        } else {
            $price = $product->priceForUser($user);
        }

        // Payment source validation
        if ($paymentSource === 'limit') {
            if (!$user->kredit_verified) {
                return response()->json(['message' => 'Fitur limit belum aktif'], 422);
            }
            // Check available limit
            $startOfMonth = now()->startOfMonth();
            $usedLimit = (float) \App\Models\BankTransfer::where('user_id', $user->id)
                ->where('status', 'completed')
                ->where('limit_paid', false)
                ->where('created_at', '>=', $startOfMonth)
                ->sum('total');
            $availableLimit = (float) ($user->kredit_limit ?? 0) - $usedLimit;
            if ($availableLimit < $price) {
                return response()->json(['message' => 'Limit tidak mencukupi. Tersisa Rp ' . number_format($availableLimit, 0, ',', '.')], 422);
            }
        } else {
            if ((float) $user->balance < $price) {
                return response()->json(['message' => 'Saldo tidak mencukupi'], 422);
            }
        }

        $refId = 'PPOB-' . Str::upper(Str::random(12));

        // Deduct balance and create pending transaction BEFORE calling provider
        $transaction = DB::transaction(function () use ($user, $product, $price, $refId, $request, $provider, $paymentSource) {
            if ($paymentSource === 'limit') {
                // Record as limit usage (like a bank transfer for limit tracking)
                \App\Models\BankTransfer::create([
                    'user_id' => $user->id,
                    'bank_code' => 'LIMIT',
                    'bank_name' => 'Limit PPOB',
                    'account_number' => $request->customer_no,
                    'account_name' => $product->product_name,
                    'amount' => $price,
                    'fee' => 0,
                    'total' => $price,
                    'notes' => 'Pembelian ' . $product->product_name,
                    'status' => 'completed',
                    'reference_id' => $refId,
                    'limit_paid' => false,
                ]);
            } else {
                $user->decrement('balance', $price);
            }

            return Transaction::create([
                'user_id'        => $user->id,
                'name'           => $product->product_name,
                'description'    => 'Pembelian ' . $product->product_name . ' untuk ' . $request->customer_no,
                'amount'         => $price,
                'type'           => 'expense',
                'category'       => $product->local_category ?? $product->category ?? 'ppob',
                'order_id'       => $refId,
                'status'         => 'pending',
                'customer_no'    => $request->customer_no,
                'payment_source' => $paymentSource,
            ]);
        });

        // ── PLN prabayar token: payment via Loket Bayar (inquiry_sku override)
        $isTokenListrik = (bool) ($product->token_listrik ?? false);
        $inquirySku      = null;
        $inquiryProvider = null;
        if ($isTokenListrik && $product->cmd === 'prepaid') {
            $catRow = DB::table('ppob_categories')
                ->whereNotNull('inquiry_sku')
                ->where(function ($q) use ($product) {
                    $q->where('name', $product->category)
                      ->orWhere('category', $product->category);
                })
                ->first();
            if ($catRow && !empty($catRow->inquiry_sku)) {
                $inquirySku      = $catRow->inquiry_sku;
                $inquiryProvider = $catRow->inquiry_provider ?: 'loketbayar';
            }
        }

        // ── E-Wallet bebas nominal: payment via Loket Bayar inquiry SKU.
        // Hanya berlaku untuk produk yang berasal dari Loket Bayar (provider
        // == 'loketbayar'). Produk Digiflazz fixed (mis. DNA30C) tidak boleh
        // di-route ke Loketbayar inquiry — itu provider mereka sendiri.
        // Brand di-detect dari nama produk / category.
        if (!$inquirySku && $provider === 'loketbayar') {
            $brandSource = strtolower(
                ($product->category ?? '') . ' ' .
                ($product->product_name ?? '') . ' ' .
                ($product->operator_name ?? '')
            );
            $brandInquiryMap = [
                'gopay'      => 'GOPAYP',
                'go pay'     => 'GOPAYP',
                'dana'       => 'DANAP',
                'ovo'        => 'OVO',
                'shopeepay'  => 'SHOPEEP',
                'shopee pay' => 'SHOPEEP',
            ];
            foreach ($brandInquiryMap as $kw => $sku) {
                if (str_contains($brandSource, $kw)) {
                    $inquirySku      = $sku;
                    $inquiryProvider = 'loketbayar';
                    break;
                }
            }
        }

        // ── MOCK MODE: skip provider, return success response ──
        if (env("PPOB_MOCK_MODE", false)) {
            $mockToken = strtoupper(substr(str_shuffle("0123456789"), 0, 20));
            $result = [
                "status" => "Sukses",
                "status_code" => "00",
                "ref_id" => $refId,
                "serial_number" => $mockToken,
                "customer_name" => "NAMA: TEST USER",
                "subscriber_id" => $request->customer_no,
                "meter_no" => "14439365785",
                "tariff_daya" => "R1M/900",
                "product_code" => $request->buyer_sku_code,
                "selling_price" => (float) $price,
                "total" => (float) $price,
                "nominal" => (float) $price,
                "admin" => 0.0,
                "token" => $mockToken,
                "kwh" => "3,4",
                "message" => "Transaksi Sukses (MOCK)",
                "raw" => [
                    "status" => "00",
                    "keterangan" => "Transaksi Sukses (MOCK)",
                    "kodeProduk" => $request->buyer_sku_code,
                    "msn" => "14439365785",
                    "subscriberID" => $request->customer_no,
                    "nama" => "NAMA: TEST USER",
                    "tarifDaya" => "R1M/900",
                    "nominal" => (int) $price,
                    "admin" => 0,
                    "total" => (int) $price,
                    "refID" => $refId,
                    "kwh" => "3,4",
                    "token" => $mockToken,
                    "reff" => $refId,
                    "harga" => (int) $price,
                ],
            ];
        } else if ($inquirySku && $inquiryProvider === 'loketbayar') {
            // Ambil ref_id dari cache inquiry kalau ada (15 menit), kalau tidak generate baru.
            $inqCacheKey = "inquiry:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
            // Juga coba lookup dengan inquirySku (karena inquiry mungkin pakai SKU override)
            $payRefId = Cache::get($inqCacheKey) ?: Cache::get("inquiry:{$user->id}:{$inquirySku}:{$request->customer_no}") ?: $refId;

            // `$price` adalah saldo yang dipotong dari user
            // (nominal + admin panel). Tapi Loketbayar payBill butuh
            // `nominal` = total dari inquiry mereka (nominal + admin
            // Loketbayar) — kalau tidak match, mereka reject dengan
            // "Nominal inquiry and request tidak sesuai".
            //
            // Cache `ewallet_lb_total` di-set saat inquiry; pakai itu
            // sebagai nominal yang dikirim ke Loketbayar.
            $lbTotalCached = Cache::get(
                "ewallet_lb_total:{$user->id}:{$inquirySku}:{$request->customer_no}:{$payRefId}"
            );
            $nominalPay = $lbTotalCached !== null
                ? (int) round((float) $lbTotalCached)
                : (int) round($price);

            $lbService = app(LoketbayarService::class);
            $rawResult = $lbService->payBill($inquirySku, $payRefId, $nominalPay, $request->customer_no);
            // Jika error dari service, ikuti format error standar
            if (isset($rawResult['error'])) {
                $result = $rawResult;
            } else {
                // Backend service sudah parse response dari /ppob/payment via parseResponse
                // (yang dirancang untuk inquiry). Re-parse pakai parsePaymentResponse agar
                // field token/kwh terpetakan.
                $result = $lbService->parsePaymentResponse($rawResult['raw'] ?? $rawResult);
            }
            Cache::forget($inqCacheKey);
            Cache::forget("inquiry:{$user->id}:{$inquirySku}:{$request->customer_no}");
            Cache::forget("ewallet_lb_total:{$user->id}:{$inquirySku}:{$request->customer_no}:{$payRefId}");
        } else if ($provider === 'loketbayar') {
            $lbService = app(LoketbayarService::class);
            $result    = $lbService->placeOrder($request->buyer_sku_code, $request->customer_no, $refId);
        } else {
            $result = $service->placeOrder($request->buyer_sku_code, $request->customer_no, $refId);
        }

        Log::info('PPOB purchase result', [
            'provider'   => $provider,
            'ref_id'     => $refId,
            'customer_no' => $request->customer_no,
            'product'    => $request->buyer_sku_code,
            'result'     => $result,
        ]);

        if (isset($result['error'])) {
            DB::transaction(function () use ($user, $transaction, $price, $paymentSource, $refId) {
                if ($paymentSource === 'limit') {
                    \App\Models\BankTransfer::where('reference_id', $refId)
                        ->where('user_id', $user->id)
                        ->where('bank_code', 'LIMIT')
                        ->delete();
                } else {
                    $user->increment('balance', $price);
                }
                $transaction->update(['status' => 'failed']);
            });

            return response()->json(['message' => $result['error']], 422);
        }

        $txStatus = $result['status'] ?? 'Pending';
        $isSuccess = in_array(strtolower($txStatus), ['sukses', 'success', 'berhasil']);

        // Kumpulkan meta untuk struk (Token PLN: token, kwh, dll).
        // Untuk e-wallet bebas nominal (inquiry_sku via Loketbayar),
        // admin yang ditampilkan ke user diambil dari produk inquiry-nya
        // (admin di-set di panel admin), bukan dari response Loketbayar.
        // Selisih dengan admin Loketbayar ditanggung sistem.
        $adminFromProduct = null;
        if ($inquirySku && $inquiryProvider === 'loketbayar') {
            $inquiryProduct = \App\Models\LoketbayarProduct::where('product_code', $inquirySku)->first();
            if ($inquiryProduct) {
                $adminFromProduct = (float) $inquiryProduct->admin;
            }
        }

        $txMeta = array_filter([
            'token'         => $result['token']         ?? null,
            'kwh'           => $result['kwh']           ?? null,
            'customer_name' => $result['customer_name'] ?? null,
            'subscriber_id' => $result['subscriber_id'] ?? null,
            'meter_no'      => $result['meter_no']      ?? null,
            'tariff_daya'   => $result['tariff_daya']   ?? null,
            'product_code'  => $result['product_code']  ?? null,
            'nominal'       => $result['nominal']       ?? null,
            'admin'         => $adminFromProduct ?? ($result['admin'] ?? null),
            'total'         => $result['total']         ?? null,
            'ppj'           => $result['ppj']           ?? null,
            'rp_token'      => $result['rp_token']      ?? null,
            'serial_number' => $result['serial_number'] ?? $result['sn'] ?? null,
            'info'          => $result['info']          ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $transaction->update([
            'status'       => $isSuccess ? 'completed' : 'pending',
            'provider_ref' => $result['serial_number'] ?? $result['sn'] ?? null,
            'note'         => !empty($txMeta) ? json_encode($txMeta) : $transaction->note,
        ]);

        // Award coins on successful Digiflazz purchase
        if ($isSuccess && $provider === 'digiflazz' && ($product->coins_reward ?? 0) > 0) {
            $user->increment('coins', $product->coins_reward);
        }

        $notifTitle = $isSuccess ? 'Pembelian berhasil' : 'Pembelian sedang diproses';
        $notifBody  = $isSuccess
            ? 'Pembelian ' . $product->product_name . ' sebesar Rp ' . number_format($price, 0, ',', '.') . ' berhasil'
            : 'Pembelian ' . $product->product_name . ' sedang diproses. Tunggu beberapa saat.';

        $pushNotificationService->sendToUser(
            $user->fresh(),
            $notifTitle,
            $notifBody,
            'ppob',
            $isSuccess ? '#43A047' : '#FF9800',
            [
                'type'           => 'ppob_purchase',
                'amount'         => (string) $price,
                'transaction_id' => (string) $transaction->id,
            ]
        );

        return response()->json([
            'message'     => $isSuccess ? 'Pembelian berhasil' : 'Pembelian sedang diproses',
            'transaction' => $transaction->fresh(),
            'balance'     => (float) $user->fresh()->balance,
            'meta'        => [
                'token'          => $result['token']         ?? null,
                'kwh'            => $result['kwh']           ?? null,
                'customer_name'  => $result['customer_name'] ?? null,
                'subscriber_id'  => $result['subscriber_id'] ?? null,
                'meter_no'       => $result['meter_no']      ?? null,
                'tariff_daya'    => $result['tariff_daya']   ?? null,
                'nominal'        => $result['nominal']       ?? null,
                'admin'          => $result['admin']         ?? null,
                'total'          => $result['total']         ?? null,
                'serial_number'  => $result['serial_number'] ?? null,
                'info'           => $result['info']          ?? null,
                'message'        => $result['message']       ?? null,
            ],
        ]);
    }

    /**
     * Inquiry PLN prepaid - validate customer before buying token
     */
    public function inquiryPln(Request $request, DigiflazzService $service): JsonResponse
    {
        $request->validate([
            'customer_no' => 'required|string',
        ]);

        $result = $service->inquiryPln($request->customer_no);

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'customer_no' => $result['customer_no'] ?? $request->customer_no,
                'meter_no' => $result['meter_no'] ?? null,
                'subscriber_id' => $result['subscriber_id'] ?? null,
                'name' => $result['name'] ?? '-',
                'segment_power' => $result['segment_power'] ?? null,
            ],
        ]);
    }

    /**
     * Inquiry for postpaid (pasca) product - check bill
     */
    public function inquiry(Request $request, DigiflazzService $service): JsonResponse
    {
        $request->validate([
            'buyer_sku_code' => 'nullable|string',
            'customer_no'    => 'required|string',
            'provider'       => 'nullable|in:digiflazz,loketbayar',
            'amount'         => 'nullable|numeric',
            'category'       => 'nullable|string',
            'brand'          => 'nullable|string',
            'selected_sku_code' => 'nullable|string',
        ]);

        // If buyer_sku_code is empty, resolve from category->inquiry_sku (and inquiry_provider).
        $rawSku = trim((string) $request->input('buyer_sku_code', ''));
        if ($rawSku === '') {
            $catName = trim((string) $request->input('category', ''));
            if ($catName !== '') {
                $catRow = DB::table('ppob_categories')
                    ->where(function ($q) use ($catName) {
                        $q->where('name', $catName)
                          ->orWhere('category', $catName);
                    })
                    ->whereNotNull('inquiry_sku')
                    ->first();
                if ($catRow && !empty($catRow->inquiry_sku)) {
                    $request->merge(['buyer_sku_code' => $catRow->inquiry_sku]);
                    if (!$request->filled('provider') && !empty($catRow->inquiry_provider)) {
                        $request->merge(['provider' => $catRow->inquiry_provider]);
                    }
                }
            }
        }
        if (trim((string) $request->input('buyer_sku_code', '')) === '') {
            return response()->json(['message' => 'Kode produk tidak ditemukan'], 422);
        }

        // Hardcoded brand -> Loketbayar inquiry SKU map.
        // Inquiry e-wallet selalu pakai Loketbayar. Brand di luar map
        // dianggap tidak mendukung inquiry penerima.
        $brandInquiryMap = [
            'gopay'     => 'GOPAYP',
            'dana'      => 'DANAP',
            'ovo'       => 'OVO',
            'shopeepay' => 'SHOPEEP',
        ];
        $brandKey = strtolower(preg_replace('/\s+/', '', (string) $request->input('brand', '')));
        if ($brandKey !== '' && isset($brandInquiryMap[$brandKey])) {
            $user      = $request->user();
            $refId     = 'INQ-' . Str::upper(Str::random(12));
            $lbSku     = $brandInquiryMap[$brandKey];
            $lbService = app(LoketbayarService::class);
            // Loketbayar e-wallet inquiry mensyaratkan nominal. Pakai amount
            // dari request kalau ada, kalau tidak fallback nominal minimum.
            $lbNominal = (int) ($request->input('amount') ?: 10000);
            $result    = $lbService->inquiry($lbSku, $request->customer_no, $refId, $lbNominal);

            if (isset($result['error'])) {
                return response()->json(['message' => $result['error']], 422);
            }

            $cacheKey = "inquiry:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
            Cache::put($cacheKey, $refId, now()->addMinutes(15));

            // admin_fee diambil pure dari field admin produk DANAP/GOPAYP/dll di admin panel.
            // Selisih fee Loketbayar (kalau ada) ditanggung sistem, bukan user.
            $inquiryProduct = \App\Models\LoketbayarProduct::where('product_code', $lbSku)->first();
            $adminFeeUi     = $inquiryProduct ? (float) $inquiryProduct->admin : 0.0;

            // Cache lb_total asli (yang dipakai untuk payment ke Loketbayar)
            // agar saat purchase, kita kirim nominal yang benar ke Loketbayar.
            $lbTotalRaw = (float) ($result['total'] ?? $lbNominal);
            Cache::put(
                "ewallet_lb_total:{$user->id}:{$lbSku}:{$request->customer_no}:{$refId}",
                $lbTotalRaw,
                now()->addMinutes(15)
            );

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'ref_id'         => $result['ref_id'] ?? $refId,
                    'customer_no'    => $result['customer_no']   ?? $request->customer_no,
                    'customer_name'  => $result['customer_name'] ?? $result['name'] ?? '-',
                    'buyer_sku_code' => $request->buyer_sku_code,
                    'inquiry_sku'    => $lbSku,
                    'admin'          => $adminFeeUi,
                    'admin_fee'      => $adminFeeUi,
                    'nominal'        => (float) $lbNominal,
                    'total'          => (float) $lbNominal + $adminFeeUi,
                    'message'        => $result['message'] ?? null,
                ],
            ]);
        }

        // Resolusi inquiry override: jika kategori punya inquiry_sku, pakai
        // SKU & provider itu untuk panggil inquiry — terlepas dari produk
        // (nominal) yang dipilih user.
        $inquirySkuOverride      = null;
        $inquiryProviderOverride = null;
        $categoryName            = trim((string) $request->input('category'));
        if ($categoryName !== '') {
            $row = DB::table('ppob_categories')
                ->where(function ($q) use ($categoryName) {
                    $q->where('name', $categoryName)
                      ->orWhere('category', $categoryName);
                })
                ->whereNotNull('inquiry_sku')
                ->first();
            if ($row && !empty($row->inquiry_sku)) {
                $inquirySkuOverride      = $row->inquiry_sku;
                $inquiryProviderOverride = $row->inquiry_provider ?: null;
            }
        }

        $user     = $request->user();
        $provider = $request->input('provider') ?: $inquiryProviderOverride;

        // Find product from the right table. Prefer override SKU bila kategori
        // memiliki inquiry_sku — supaya inquiry tetap jalan walau $request->buyer_sku_code
        // bukan SKU yang ter-sync lokal.
        $ppob       = app(PpobProductService::class);
        $lookupSku  = $inquirySkuOverride ?: $request->buyer_sku_code;
        $product    = $ppob->findByCode($lookupSku, $provider);
        if (!$product && $inquirySkuOverride && $lookupSku !== $request->buyer_sku_code) {
            $product = $ppob->findByCode($request->buyer_sku_code, $provider);
        }

        // Stub untuk kategori dgn inquiry_sku yang belum di-sync di katalog lokal
        // (mis. BPJS via Loketbayar). Tagihan riil datang dari provider response.
        if (!$product && $inquirySkuOverride) {
            $product = (object) [
                'buyer_sku_code' => $inquirySkuOverride,
                'product_name'   => $categoryName ?: $inquirySkuOverride,
                'category'       => $categoryName ?: null,
                'cmd'            => 'pasca',
                'price'          => 0,
                'admin'          => 0,
                'desc'           => null,
            ];
            if (!$provider) {
                $provider = $inquiryProviderOverride ?: 'loketbayar';
            }
        }

        if (!$product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        if (!$provider) {
            $provider = ($product instanceof \App\Models\DigiflazzProduct) ? 'digiflazz' : 'loketbayar';
        }

        // ── UNIVERSAL: category override pakai inquiry_sku & inquiry_provider
        // dari konfigurasi ppob_categories. Berlaku untuk semua kategori
        // yang mengisi kolom inquiry_sku — bukan hanya Token PLN.
        if ($inquirySkuOverride) {
            $refId = 'INQ-' . Str::upper(Str::random(12));

            $effectiveSku      = $inquirySkuOverride;
            $effectiveProvider = $inquiryProviderOverride ?: $provider;

            if ($effectiveProvider === 'loketbayar') {
                $lbService = app(LoketbayarService::class);
                $result    = $lbService->inquiry($effectiveSku, $request->customer_no, $refId);
            } elseif ($product->cmd === 'pasca') {
                $result = $service->inquiry($effectiveSku, $request->customer_no, $refId);
            } else {
                // Default fallback untuk prepaid (PLN, dll) di Digiflazz
                $result = $service->inquiryPln($request->customer_no);
            }

            if (isset($result['error'])) {
                return response()->json(['message' => $result['error']], 422);
            }

            $cacheKey = "inquiry:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
            Cache::put($cacheKey, $refId, now()->addMinutes(15));

            // Untuk display ke user, pakai nominal/total dari produk yang
            // user pilih (sesuai tier-pricing user).
            $isStubProduct = !($product instanceof \App\Models\LoketbayarProduct)
                && !($product instanceof \App\Models\DigiflazzProduct);
            if ($isStubProduct) {
                // Stub: tagihan riil akan diisi dari provider response di bawah.
                $productPrice = 0.0;
                $productAdmin = 0.0;
            } elseif ($product instanceof \App\Models\LoketbayarProduct) {
                $productPrice = $product->priceForUser($user);
                $productAdmin = (float) ($product->admin ?? 0);
            } else {
                $priceField = $user->getPriceField();
                $productPrice = (float) ($product->$priceField ?? $product->price);
                if (method_exists($product, 'isPromoActive') && $product->isPromoActive()) {
                    $productPrice = (float) $product->promo_price;
                }
                $productAdmin = (float) ($product->admin ?? 0);
            }
            $productTotal = $productPrice + $productAdmin;

            // Jika user mengirim selected_sku_code (produk yang dipilih user),
            // gunakan harga dari produk tersebut, bukan dari inquiry SKU.
            $selectedSku = trim((string) $request->input("selected_sku_code", ""));
            if ($selectedSku !== "" && $selectedSku !== $effectiveSku) {
                $selectedProduct = \App\Models\LoketbayarProduct::where("product_code", $selectedSku)->first()
                    ?? \App\Models\DigiflazzProduct::where("buyer_sku_code", $selectedSku)->first();
                if ($selectedProduct) {
                    if ($selectedProduct instanceof \App\Models\LoketbayarProduct) {
                        $productPrice = $selectedProduct->priceForUser($user);
                        $productAdmin = (float) ($selectedProduct->admin ?? 0);
                    } else {
                        $priceField = $user->getPriceField();
                        $productPrice = (float) ($selectedProduct->$priceField ?? $selectedProduct->price);
                        if (method_exists($selectedProduct, "isPromoActive") && $selectedProduct->isPromoActive()) {
                            $productPrice = (float) $selectedProduct->promo_price;
                        }
                        $productAdmin = (float) ($selectedProduct->admin ?? 0);
                    }
                    $productTotal = $productPrice + $productAdmin;
                }
            }

            // Untuk produk pasca (PLN Pasca, dll), harga sebenarnya berasal
            // dari provider (tagihan riil). Jika DB product belum di-tier-price,
            // pakai nominal/total dari provider supaya UI menampilkan amount yg benar.
            if ($product->cmd === 'pasca') {
                $providerNominal = isset($result['nominal']) ? (float) $result['nominal'] : 0.0;
                $providerAdmin   = isset($result['admin'])   ? (float) $result['admin']   : 0.0;
                $providerTotal   = isset($result['total'])   ? (float) $result['total']   : 0.0;

                // Sum dari array tagihan jika field flat tidak tersedia.
                if ($providerTotal <= 0 && isset($result['tagihan']) && is_array($result['tagihan'])) {
                    foreach ($result['tagihan'] as $bill) {
                        if (!is_array($bill)) {
                            continue;
                        }
                        $providerNominal += (float) ($bill['nominal'] ?? 0);
                        $providerAdmin   += (float) ($bill['admin']   ?? 0);
                        $providerTotal   += (float) ($bill['subtotal']
                            ?? (($bill['nominal'] ?? 0) + ($bill['admin'] ?? 0) + ($bill['denda'] ?? 0)));
                    }
                }

                if ($providerTotal > 0 && $productTotal <= 0) {
                    $productPrice = $providerNominal > 0 ? $providerNominal : ($providerTotal - $providerAdmin);
                    $productAdmin = $providerAdmin;
                    $productTotal = $providerTotal;
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'ref_id'         => $result['ref_id'] ?? $refId,
                    'customer_no'    => $result['customer_no']   ?? $request->customer_no,
                    'customer_name'  => $result['customer_name'] ?? $result['name'] ?? '-',
                    'subscriber_id'  => $result['subscriber_id'] ?? null,
                    'meter_no'       => $result['meter_no']      ?? null,
                    'tariff_daya'    => $result['tariff_daya']   ?? $result['segment_power'] ?? null,
                    'buyer_sku_code' => $request->buyer_sku_code,
                    'product_name'   => $product->product_name,
                    'product_code'   => $result['product_code']  ?? $request->buyer_sku_code,
                    'inquiry_sku'    => $effectiveSku,
                    'admin'          => $productAdmin,
                    'admin_fee'      => $productAdmin,
                    'nominal'        => $productPrice,
                    'selling_price'  => $productTotal,
                    'total'          => $productTotal,
                    // Provider raw bill amounts (untuk PLN Pasca: tagihan riil per periode).
                    'provider_admin' => isset($result['admin']) ? (float) $result['admin'] : null,
                    'provider_total' => isset($result['total']) ? (float) $result['total'] : null,
                    'provider_nominal' => isset($result['nominal']) ? (float) $result['nominal'] : null,
                    'lembar_tagihan' => $result['lembar_tagihan'] ?? null,
                    'lembar_total'   => $result['lembar_total']   ?? null,
                    'tagihan'        => $result['tagihan']        ?? null,
                    'desc'           => $result['desc']    ?? $product->desc ?? null,
                    'message'        => $result['message'] ?? null,
                ],
            ]);
        }

        // Prepaid Loket Bayar (Token Listrik, dll): inquiry langsung pakai SKU produk
        if ($product->cmd === "prepaid" && $provider === "loketbayar" && !$inquirySkuOverride) {
            $refId = "INQ-" . Str::upper(Str::random(12));
            $lbService = app(LoketbayarService::class);
            $result = $lbService->inquiry($request->buyer_sku_code, $request->customer_no, $refId);

            if (isset($result["error"])) {
                return response()->json(["message" => $result["error"]], 422);
            }

            $cacheKey = "inquiry:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
            Cache::put($cacheKey, $result["ref_id"] ?? $refId, now()->addMinutes(15));

            return response()->json([
                "status" => "success",
                "data" => [
                    "ref_id"         => $result["ref_id"] ?? $refId,
                    "customer_no"    => $result["subscriber_id"] ?? $request->customer_no,
                    "customer_name"  => $result["customer_name"] ?? "-",
                    "meter_no"       => $result["meter_no"] ?? null,
                    "tariff_daya"    => $result["tariff_daya"] ?? null,
                    "buyer_sku_code" => $request->buyer_sku_code,
                    "inquiry_sku"    => $request->buyer_sku_code,
                    "nominal"        => $result["nominal"] ?? null,
                    "admin"          => $result["admin"] ?? null,
                    "admin_fee"      => $result["admin"] ?? null,
                    "total"          => $result["total"] ?? null,
                    "provider_nominal" => $result["nominal"] ?? null,
                    "provider_total"   => $result["total"] ?? null,
                    "message"        => $result["message"] ?? null,
                ],
            ]);
        }

        // Postpaid (pasca) flow
        if ($product->cmd === 'pasca') {
            $refId  = 'INQ-' . Str::upper(Str::random(12));
            $amount = $request->input('amount') ? (float) $request->input('amount') : null;

            if ($provider === 'loketbayar') {
                $lbService = app(LoketbayarService::class);
                $result    = $lbService->inquiry($request->buyer_sku_code, $request->customer_no, $refId);
            } else {
                $result = $service->inquiry($request->buyer_sku_code, $request->customer_no, $refId, $amount);
            }

            if (isset($result['error'])) {
                return response()->json(['message' => $result['error']], 422);
            }

            // Cache the inquiry ref_id for 15 minutes so it can be used for payment
            $cacheKey = "inquiry:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
            Cache::put($cacheKey, $refId, now()->addMinutes(15));

            return response()->json([
                'status' => 'success',
                'data' => [
                    'ref_id' => $refId,
                    'customer_no' => $result['customer_no'] ?? $request->customer_no,
                    'customer_name' => $result['customer_name'] ?? '-',
                    'subscriber_id' => $result['subscriber_id'] ?? null,
                    'meter_no' => $result['meter_no'] ?? null,
                    'tariff_daya' => $result['tariff_daya'] ?? null,
                    'buyer_sku_code' => $request->buyer_sku_code,
                    'product_name' => $product->product_name,
                    'product_code' => $result['product_code'] ?? $request->buyer_sku_code,
                    'admin' => (float) ($result['admin'] ?? $product->admin ?? 0),
                    'admin_fee' => (float) ($result['admin'] ?? $product->admin ?? 0),
                    'nominal' => isset($result['nominal']) ? (float) $result['nominal'] : null,
                    'total' => isset($result['total']) ? (float) $result['total'] : null,
                    'selling_price' => (float) ($result['selling_price'] ?? $result['total'] ?? $result['price'] ?? 0),
                    'lembar_tagihan' => $result['lembar_tagihan'] ?? null,
                    'lembar_total' => $result['lembar_total'] ?? null,
                    'tagihan' => $result['tagihan'] ?? null,
                    'desc' => $result['desc'] ?? $product->desc ?? null,
                    'message' => $result['message'] ?? null,
                ],
            ]);
        }

        // PLN prepaid token inquiry (cek nama pelanggan + tarif/daya)
        $isTokenListrik = (bool) ($product->token_listrik ?? false);
        if ($product->cmd === 'prepaid' && $isTokenListrik) {
            $refId = 'INQ-' . Str::upper(Str::random(12));

            $effectiveSku      = $inquirySkuOverride      ?? $request->buyer_sku_code;
            $effectiveProvider = $inquiryProviderOverride ?? $provider;

            if ($effectiveProvider === 'loketbayar') {
                $lbService = app(LoketbayarService::class);
                $result    = $lbService->inquiry($effectiveSku, $request->customer_no, $refId);
            } else {
                $result = $service->inquiryPln($request->customer_no);
            }

            if (isset($result['error'])) {
                return response()->json(['message' => $result['error']], 422);
            }

            $cacheKey = "inquiry:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
            Cache::put($cacheKey, $refId, now()->addMinutes(15));

            return response()->json([
                'status' => 'success',
                'data' => [
                    'ref_id'         => $result['ref_id'] ?? $refId,
                    'customer_no'    => $result['customer_no']   ?? $request->customer_no,
                    'customer_name'  => $result['customer_name'] ?? $result['name'] ?? '-',
                    'subscriber_id'  => $result['subscriber_id'] ?? null,
                    'meter_no'       => $result['meter_no']      ?? null,
                    'tariff_daya'    => $result['tariff_daya']   ?? $result['segment_power'] ?? null,
                    'buyer_sku_code' => $request->buyer_sku_code,
                    'product_name'   => $product->product_name,
                    'product_code'   => $result['product_code']  ?? $request->buyer_sku_code,
                    'admin'          => (float) ($result['admin']         ?? $product->admin ?? 0),
                    'admin_fee'      => (float) ($result['admin']         ?? $product->admin ?? 0),
                    'nominal'        => (float) ($result['nominal']       ?? 0),
                    'selling_price'  => (float) ($result['selling_price'] ?? $result['total'] ?? $result['price'] ?? 0),
                    'total'          => (float) ($result['total']         ?? 0),
                    'message'        => $result['message'] ?? null,
                ],
            ]);
        }

        // Prepaid e-money name-check flow (example: Cek Nama Pengguna Gopay)
        $isEmoneyCategory = strtoupper((string) $product->category) === 'E-MONEY';
        $isNameCheckProduct = str_contains(strtolower((string) $product->product_name), 'cek nama');

        if (!($isEmoneyCategory && $isNameCheckProduct)) {
            return response()->json([
                'message' => 'Produk ini tidak mendukung inquiry penerima'
            ], 422);
        }

        $cacheKey = "prepaid_namecheck:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
        $pendingRefKey = "prepaid_namecheck_ref:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['customer_name'])) {
            return response()->json([
                'status' => 'success',
                'data' => $cached,
            ]);
        }

        $refId = Cache::get($pendingRefKey);
        if (!$refId) {
            $refId = 'INQPR-' . Str::upper(Str::random(10));
        }

        $result = $service->placeOrder($request->buyer_sku_code, $request->customer_no, $refId);

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        // If still pending, re-query same ref once to get final SN/name.
        $status = strtoupper((string) ($result['status'] ?? ''));
        if ($status === 'PENDING' || (string) ($result['rc'] ?? '') === '03') {
            usleep(1500000);
            $result = $service->placeOrder($request->buyer_sku_code, $request->customer_no, $refId);
            if (isset($result['error'])) {
                return response()->json(['message' => $result['error']], 422);
            }

            $status = strtoupper((string) ($result['status'] ?? ''));
            if ($status === 'PENDING' || (string) ($result['rc'] ?? '') === '03') {
                Cache::put($pendingRefKey, $refId, now()->addMinutes(10));
                return response()->json([
                    'message' => (string) ($result['message'] ?? 'Transaksi Pending'),
                ], 422);
            }
        }

        Cache::forget($pendingRefKey);

        $customerName = $this->extractRecipientNameFromSn($result['sn'] ?? null)
            ?? trim((string) ($result['customer_name'] ?? ''));

        if ($customerName === '' || $customerName === '-') {
            return response()->json([
                'message' => (string) ($result['message'] ?? 'Nama penerima belum tersedia, coba lagi'),
            ], 422);
        }

        $responseData = [
            'ref_id' => $refId,
            'customer_no' => $result['customer_no'] ?? $request->customer_no,
            'customer_name' => $customerName,
            'buyer_sku_code' => $request->buyer_sku_code,
            'product_name' => $product->product_name,
            'admin' => 0.0,
            'admin_fee' => 0.0,
            'selling_price' => (float) ($result['price'] ?? 0),
            'desc' => $result['sn'] ?? $product->desc ?? null,
            'message' => $result['message'] ?? null,
        ];

        Cache::put($cacheKey, $responseData, now()->addMinutes(5));

        return response()->json([
            'status' => 'success',
            'data' => $responseData,
        ]);
    }

    /**
     * Pay postpaid (pasca) bill after inquiry
     */
    public function purchasePostpaid(Request $request, DigiflazzService $service, PushNotificationService $pushNotificationService): JsonResponse
    {
        $request->validate([
            'buyer_sku_code' => 'required|string',
            'customer_no' => 'required|string',
            'pin' => 'nullable|string',
            'biometric_auth' => 'nullable|boolean',
            'payment_source' => 'nullable|in:saldo,limit',
        ]);

        $user = $request->user();
        $paymentSource = $request->input('payment_source', 'saldo');

        // PIN validation
        if ($user->pin_required && !$request->boolean('biometric_auth') && $user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        // Find product
        $product = DigiflazzProduct::where('buyer_sku_code', $request->buyer_sku_code)
            ->where('cmd', 'pasca')
            ->first();

        if (!$product) {
            return response()->json(['message' => 'Produk tidak ditemukan'], 404);
        }

        // Get cached ref_id from inquiry
        $cacheKey = "inquiry:{$user->id}:{$request->buyer_sku_code}:{$request->customer_no}";
        $refId = Cache::get($cacheKey);

        if (!$refId) {
            return response()->json(['message' => 'Silakan lakukan cek tagihan terlebih dahulu'], 422);
        }

        // Estimate price for balance check (admin fee from product)
        $estimatedPrice = (float) ($request->input('amount', $product->admin ?? 0));

        if ($paymentSource === 'limit') {
            if (!$user->kredit_verified) {
                return response()->json(['message' => 'Fitur limit belum aktif'], 422);
            }
            $startOfMonth = now()->startOfMonth();
            $usedLimit = (float) \App\Models\BankTransfer::where('user_id', $user->id)->where('status', 'completed')->where('limit_paid', false)->where('created_at', '>=', $startOfMonth)->sum('total');
            $availableLimit = (float) ($user->kredit_limit ?? 0) - $usedLimit;
            if ($availableLimit < $estimatedPrice && $estimatedPrice > 0) {
                return response()->json(['message' => 'Limit tidak mencukupi'], 422);
            }
        } else {
            if ((float) $user->balance < $estimatedPrice && $estimatedPrice > 0) {
                return response()->json(['message' => 'Saldo tidak mencukupi'], 422);
            }
        }

        // Create pending transaction BEFORE calling Digiflazz
        $transaction = DB::transaction(function () use ($user, $product, $estimatedPrice, $refId, $request, $paymentSource) {
            if ($paymentSource === 'limit') {
                \App\Models\BankTransfer::create([
                    'user_id' => $user->id, 'bank_code' => 'LIMIT', 'bank_name' => 'Limit PPOB',
                    'account_number' => $request->customer_no, 'account_name' => $product->product_name,
                    'amount' => $estimatedPrice, 'fee' => 0, 'total' => $estimatedPrice,
                    'notes' => 'Pembayaran ' . $product->product_name, 'status' => 'completed',
                    'reference_id' => $refId, 'limit_paid' => false,
                ]);
            } else {
                $user->decrement('balance', $estimatedPrice);
            }

            return Transaction::create([
                'user_id' => $user->id,
                'name' => $product->product_name,
                'description' => 'Pembayaran ' . $product->product_name . ' untuk ' . $request->customer_no,
                'amount' => $estimatedPrice,
                'type' => 'expense',
                'category' => $product->local_category ?? $product->category ?? 'ppob',
                'order_id' => $refId,
                'status' => 'pending',
                'customer_no' => $request->customer_no,
                'payment_source' => $paymentSource,
            ]);
        });

        // Pay postpaid bill
        $result = $service->payPostpaid($request->buyer_sku_code, $request->customer_no, $refId);

        Log::info('Digiflazz postpaid result', [
            'ref_id' => $refId,
            'customer_no' => $request->customer_no,
            'product' => $request->buyer_sku_code,
            'result' => $result,
        ]);

        if (isset($result['error'])) {
            // Digiflazz rejected — refund balance and mark transaction as failed
            DB::transaction(function () use ($user, $transaction, $estimatedPrice) {
                $user->increment('balance', $estimatedPrice);
                $transaction->update(['status' => 'failed']);
            });

            return response()->json(['message' => $result['error']], 422);
        }

        // Use the actual selling price from Digiflazz response
        $price = (float) ($result['selling_price'] ?? $result['price'] ?? $estimatedPrice);

        // Adjust balance if actual price differs from estimated
        if ($price !== $estimatedPrice) {
            $diff = $price - $estimatedPrice;
            if ($diff > 0) {
                $user->decrement('balance', $diff);
            } else {
                $user->increment('balance', abs($diff));
            }
        }

        // Update transaction with actual price and status
        $digiflazzStatus = $result['status'] ?? 'Pending';
        $transaction->update([
            'amount' => $price,
            'status' => $digiflazzStatus === 'Sukses' ? 'completed' : 'pending',
            'provider_ref' => $result['serial_number'] ?? $result['sn'] ?? null,
        ]);

        // Award coins on successful postpaid purchase
        if ($digiflazzStatus === 'Sukses' && $product->coins_reward > 0) {
            $user->increment('coins', $product->coins_reward);
        }

        // Remove cached inquiry
        Cache::forget($cacheKey);

        // Send push notification
        $pushNotificationService->sendToUser(
            $user->fresh(),
            'Pembayaran berhasil',
            'Pembayaran ' . $product->product_name . ' sebesar Rp ' . number_format($price, 0, ',', '.') . ' berhasil',
            'ppob',
            '#7B1FA2',
            [
                'type' => 'ppob_postpaid',
                'amount' => (string) $price,
                'transaction_id' => (string) $transaction->id,
            ]
        );

        return response()->json([
            'message' => 'Pembayaran berhasil',
            'transaction' => $transaction->fresh(),
            'balance' => (float) $user->fresh()->balance,
        ]);
    }

    /**
     * Get promo products (active promos only) - gabungan Digiflazz & Loket Bayar.
     */
    public function promoProducts(Request $request): JsonResponse
    {
        $ppob = app(PpobProductService::class);
        $user = $request->user();
        $now  = now();

        // ── Digiflazz ─────────────────────────────────────────────────
        $dfProducts = DigiflazzProduct::active()
            ->whereNotNull('promo_price')
            ->where(function ($q) { $q->whereNull('promo_start')->orWhere('promo_start', '<=', now()); })
            ->where(function ($q) { $q->whereNull('promo_end')->orWhere('promo_end', '>=', now()); })
            ->orderBy('price', 'asc')
            ->limit(20)
            ->get();

        $dfResult = $dfProducts->map(function ($p) use ($ppob, $user) {
            $row = $ppob->normalizeDigiflazz($p, $user);
            // Pastikan promo_end string (untuk countdown di Flutter).
            if (empty($row['promo_end']) && !empty($p->promo_end)) {
                $row['promo_end'] = (string) $p->promo_end;
            }
            return $row;
        })->all();

        // ── Loket Bayar ──────────────────────────────────────────────
        $lbProducts = \App\Models\LoketbayarProduct::where('is_active', true)
            ->whereNotNull('promo_price')
            ->where(function ($q) use ($now) {
                $q->whereNull('promo_start_date')
                  ->orWhereDate('promo_start_date', '<=', $now->toDateString());
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('promo_end_date')
                  ->orWhereDate('promo_end_date', '>=', $now->toDateString());
            })
            ->orderBy('price', 'asc')
            ->limit(20)
            ->get();

        $lbResult = $lbProducts->map(function ($p) use ($ppob, $user) {
            $row = $ppob->normalizeLoketbayar($p, $user);
            // Loket Bayar tidak punya skema promo di normalize default,
            // jadi enrich field promo agar konsisten dengan Digiflazz.
            $promoPrice    = (float) $p->promo_price;
            $originalPrice = (float) ($p->price_level_1 ?? $p->price ?? $promoPrice);
            $row['is_promo']            = true;
            $row['price']               = $promoPrice;
            $row['original_price']      = $originalPrice > $promoPrice ? $originalPrice : null;
            $row['promo_price']         = $promoPrice;
            $row['promo_end']           = $p->promo_end_date ? (string) $p->promo_end_date : null;
            $row['promo_end_formatted'] = $p->promo_end_date
                ? $p->promo_end_date->format('Y-m-d')
                : null;
            return $row;
        })->all();

        // Gabungkan & urutkan berdasarkan harga promo.
        $merged = collect(array_merge($dfResult, $lbResult))
            ->sortBy(fn ($r) => (float) ($r['price'] ?? 0))
            ->values()
            ->take(20)
            ->all();

        return response()->json([
            'status' => 'success',
            'data'   => $merged,
        ]);
    }

    /**
     * Check and auto-complete pending PPOB transactions in dev/testing mode.
     * In production, Digiflazz webhook handles this.
     * In dev mode, webhooks can't reach localhost, so we auto-complete pending ones.
     */

    /**
     * Check status of a single pending transaction.
     * POST /api/ppob/check-status
     */
    public function checkStatus(Request $request): JsonResponse
    {
        $request->validate(["order_id" => "required|string"]);

        $user = $request->user();
        $tx = \App\Models\Transaction::where("user_id", $user->id)
            ->where("order_id", $request->order_id)
            ->first();

        if (!$tx) {
            return response()->json(["message" => "Transaksi tidak ditemukan"], 404);
        }

        if ($tx->status !== "pending") {
            return response()->json([
                "status" => "success",
                "data" => ["transaction" => $tx, "already_final" => true],
            ]);
        }

        // Determine provider from order_id prefix
        $isLoketbayar = str_starts_with($tx->order_id, "LB-");

        if ($isLoketbayar) {
            $lbService = app(\App\Services\LoketbayarService::class);
            // Read kode_produk and nominal from transaction note
            $meta = json_decode($tx->note, true) ?? [];
            $kodeProduk = $meta["kode_produk"] ?? "";
            $nominal = (int) ($meta["nominal"] ?? $tx->amount);
            Log::info("checkStatus advice request", ["kode_produk" => $kodeProduk, "nominal" => $nominal, "ref_id" => $tx->order_id]);
            $result = $lbService->advice($kodeProduk, $nominal, $tx->order_id);
            Log::info("checkStatus advice response", ["result" => $result]);

            // Re-parse with parsePaymentResponse to get token/kwh fields
            if (!isset($result["error"]) && isset($result["raw"])) {
                $result = $lbService->parsePaymentResponse($result["raw"]);
            }

            if (!isset($result["error"]) && ($result["status"] ?? "") === "Sukses") {
                $tx->update([
                    "status" => "completed",
                    "provider_ref" => $result["serial_number"] ?? $result["ref_id"] ?? null,
                    "note" => json_encode(array_filter([
                        "token" => $result["token"] ?? null,
                        "kwh" => $result["kwh"] ?? null,
                        "customer_name" => $result["customer_name"] ?? null,
                        "serial_number" => $result["serial_number"] ?? null,
                        "subscriber_id" => $result["subscriber_id"] ?? null,
                        "meter_no" => $result["meter_no"] ?? null,
                        "tariff_daya" => $result["tariff_daya"] ?? null,
                        "nominal" => $result["nominal"] ?? null,
                        "admin" => $result["admin"] ?? null,
                        "total" => $result["total"] ?? null,
                    ], fn($v) => $v !== null && $v !== "")),
                ]);
            } elseif (isset($result["error"]) && !str_contains(strtolower($result["error"]), "proses")) {
                // Transaction gagal di provider → mark failed dan refund
                // saldo user (atau hapus penggunaan limit). Wrap dalam
                // DB transaction agar atomic.
                DB::transaction(function () use ($tx, $user) {
                    // Cegah refund double: cek note.refunded_at.
                    $existingNote = json_decode($tx->note ?? '{}', true) ?? [];
                    if (!empty($existingNote['refunded_at'])) {
                        $tx->update(['status' => 'failed']);
                        return;
                    }

                    $isLimitPayment = \App\Models\BankTransfer::where('reference_id', $tx->order_id)
                        ->where('user_id', $user->id)
                        ->where('bank_code', 'LIMIT')
                        ->exists();

                    if ($isLimitPayment) {
                        // Hapus rekam penggunaan limit agar limit kembali tersedia.
                        \App\Models\BankTransfer::where('reference_id', $tx->order_id)
                            ->where('user_id', $user->id)
                            ->where('bank_code', 'LIMIT')
                            ->delete();
                        $existingNote['refund_method'] = 'limit';
                    } else {
                        $user->increment('balance', $tx->amount);
                        $existingNote['refund_method'] = 'balance';
                    }

                    $existingNote['refunded_at'] = now()->toIso8601String();
                    $existingNote['refund_amount'] = (float) $tx->amount;

                    $tx->update([
                        'status' => 'failed',
                        'note' => json_encode($existingNote),
                    ]);
                });

                Log::info('Transaction refunded due to provider failure', [
                    'tx_id' => $tx->id,
                    'order_id' => $tx->order_id,
                    'user_id' => $user->id,
                    'amount' => (float) $tx->amount,
                ]);
            }
        } else {
            // Digiflazz: no direct check API, rely on webhook/callback
            // Just return current status
        }

        return response()->json([
            "status" => "success",
            "data" => ["transaction" => $tx->fresh()],
        ]);
    }
    public function checkPending(Request $request): JsonResponse
    {
        $user = $request->user();

        $pendingTransactions = Transaction::where('user_id', $user->id)
            ->where('status', 'pending')
            ->where('order_id', 'like', 'PPOB-%')
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        $updated = 0;

        foreach ($pendingTransactions as $transaction) {
            // In testing mode, auto-complete pending transactions
            // since Digiflazz webhook can't reach localhost
            if (config('services.digiflazz.testing')) {
                $transaction->update([
                    'status' => 'completed',
                    'provider_ref' => 'DEV-AUTO-' . time(),
                ]);
                $updated++;
            }
        }

        return response()->json([
            'status' => 'success',
            'updated' => $updated,
            'message' => $updated > 0
                ? "{$updated} transaksi berhasil diupdate"
                : 'Tidak ada transaksi pending',
        ]);
    }
}
