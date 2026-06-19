<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BankTransferController;
use App\Http\Controllers\Api\MerchantKycController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DigiflazzController;
use App\Http\Controllers\Api\LoketbayarController;
use App\Http\Controllers\Api\DigiflazzWebhookController;
use App\Http\Controllers\Api\LoketbayarWebhookController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OnixPayzWebhookController;
use App\Http\Controllers\Api\PaymentRequestController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReceiptSettingsController;
use App\Http\Controllers\Api\QrisMerchantController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\TopupController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\WithdrawalController;
use App\Http\Controllers\Api\WhatsappController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/login-pin', [AuthController::class, 'loginPin']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Forgot PIN (3-step OTP flow). No auth — user belum login.
Route::post('/auth/forgot-pin/check-phone', [\App\Http\Controllers\Api\ForgotPinController::class, 'checkPhone']);
Route::post('/auth/forgot-pin/send-otp', [\App\Http\Controllers\Api\ForgotPinController::class, 'sendOtp']);
Route::post('/auth/forgot-pin/verify-otp', [\App\Http\Controllers\Api\ForgotPinController::class, 'verifyOtp']);
Route::post('/auth/forgot-pin/reset', [\App\Http\Controllers\Api\ForgotPinController::class, 'reset']);

// Public services
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/banners', function () {
    return response()->json([
        'status' => 'success',
        'data' => \App\Models\Banner::active()
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'description' => $b->description,
                'image_url' => $b->image_url,
                'url' => $b->url,
                'color_start' => $b->color_start,
                'color_end' => $b->color_end,
            ]),
    ]);
});

// OnixPayz Webhook (no auth - verified by signature)
Route::post('/webhooks/onixpayz', [OnixPayzWebhookController::class, 'handle']);
Route::post('/callbacks/onixpayz', [OnixPayzWebhookController::class, 'handle']);
// GET handler untuk validasi URL dari dashboard OnixPayz (cegah 405).
Route::get('/webhooks/onixpayz', [OnixPayzWebhookController::class, 'verify']);
Route::get('/callbacks/onixpayz', [OnixPayzWebhookController::class, 'verify']);

// Digiflazz Webhook (no auth - callback from Digiflazz)
Route::post('/webhooks/digiflazz', [DigiflazzWebhookController::class, 'handle']);

// Loket Bayar Webhook (no auth - callback from Loket Bayar)
// Dipanggil oleh provider saat status final tx async (sukses/gagal).
Route::post('/webhooks/loketbayar', [LoketbayarWebhookController::class, 'handle']);
Route::post('/callbacks/loketbayar', [LoketbayarWebhookController::class, 'handle']);

// PPOB Menu (categories ordered from admin)
Route::get('/ppob/menu', function () {
    $categories = \App\Models\PpobCategory::active()->ordered()->get();

    $normalizeCode = function (?string $value) {
        if ($value === null) return null;
        $value = trim($value);
        if ($value === '') return null;

        $value = strtolower($value);
        $value = str_replace(['&', '/', '+'], ' ', $value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        return trim($value, '_') ?: null;
    };

    $mapCategoryCode = function ($c) use ($normalizeCode) {
        $category = strtoupper(trim((string) ($c->category ?? '')));
        $name = strtoupper(trim((string) ($c->name ?? '')));
        $brand = strtoupper(trim((string) ($c->brand ?? '')));
        $initial = strtoupper(trim((string) ($c->initial_brand ?? '')));

        if ($category === 'E-TOLL') return 'etoll';
        if ($category === 'SALDO OJOL') return 'ojol';

        if ($category === 'E-MONEY') {
            $joined = $name . ' ' . $brand . ' ' . $initial;
            if (str_contains($joined, 'TOLL') || str_contains($joined, 'TAPCASH') || str_contains($joined, 'BRIZZI')) return 'etoll';
            if (str_contains($joined, 'GO PAY') || str_contains($joined, 'GOPAY') || str_contains($joined, 'GRAB')) return 'ojol';
            return 'emoney';
        }

        return $normalizeCode($c->category);
    };

    $mapRouteType = function ($c) {
        // Honor explicit screen_type dari kolom DB jika ada (set lewat admin panel).
        $screen = strtolower(trim((string) ($c->screen_type ?? '')));
        if (in_array($screen, ['inquiry','emoney_picker','topup_game_list','bank_transfer','qris','nfc_toll'], true)) {
            return $screen;
        }

        $name = strtoupper(trim((string) ($c->name ?? '')));
        $category = strtoupper(trim((string) ($c->category ?? '')));
        $brand = strtoupper(trim((string) ($c->brand ?? '')));
        $initial = strtoupper(trim((string) ($c->initial_brand ?? '')));
        $cmd = strtolower(trim((string) ($c->cmd ?? 'prepaid')));

        if ($category === 'ALL') return 'all_services';
        if ($category === 'TRANSFER_BANK' || $cmd === 'transfer') return 'bank_transfer';
        if (($c->is_postpaid ?? false) || (!empty($c->brand) && empty($c->category))) return 'postpaid';

        $joined = $name . ' ' . $category . ' ' . $brand . ' ' . $initial;
        if (str_contains($joined, 'E-TOLL') || str_contains($joined, 'ETOLL') || str_contains($joined, 'TAPCASH') || str_contains($joined, 'BRIZZI')) {
            return 'nfc_toll';
        }

        return 'product';
    };

    $mapFn = fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
        'icon' => $c->icon,
        'icon_url' => $c->icon_url ? rtrim(env('APP_URL', ''), '/') . $c->icon_url : null,
        'color' => $c->color,
        'category' => $c->category,
        'product_type_filter' => $c->product_type_filter,
        'category_code' => $mapCategoryCode($c),
        'brand' => $c->brand,
        'brand_code' => $normalizeCode($c->brand),
        'cmd' => $c->cmd,
        'route_type' => $mapRouteType($c),
        'inquiry_type'     => $c->inquiry_type,
        'inquiry_sku'      => $c->inquiry_sku,
        'inquiry_provider' => $c->inquiry_provider,
        'initial_brand' => $c->initial_brand,
        'initial_brand_code' => $normalizeCode($c->initial_brand),
        'is_postpaid' => $c->is_postpaid,
        // ─── UI config (untuk PpobGenericScreen di mobile) ───
        'screen_type'       => $c->screen_type ?: 'generic',
        'input_label'       => $c->input_label,
        'input_hint'        => $c->input_hint,
        'input_keyboard'    => $c->input_keyboard ?: 'number',
        'input_min_length'  => $c->input_min_length,
        'input_max_length'  => $c->input_max_length,
        'product_layout'    => $c->product_layout ?: 'grid',
        'product_columns'   => (int) ($c->product_columns ?? 2),
        'show_brand_tabs'   => (bool) ($c->show_brand_tabs ?? true),
        'auto_detect_brand' => (bool) ($c->auto_detect_brand ?? false),
    ];

    return response()->json([
        'status' => 'success',
        'version' => 2,
        'updated_at' => now()->toIso8601String(),
        'data' => [
            'pembelian' => $categories->where('type', 'pembelian')->values()->map($mapFn),
            'pembayaran' => $categories->where('type', 'pembayaran')->values()->map($mapFn),
            'keuangan' => $categories->where('type', 'keuangan')->values()->map($mapFn),
            'topup_game' => $categories->where('type', 'topup_game')->values()->map($mapFn),
            'lainnya' => $categories->where('type', 'lainnya')->values()->map($mapFn),
        ],
    ]);
});

// PPOB Products (public - cached from local DB, optional auth for tier pricing)
Route::get('/ppob/categories', [DigiflazzController::class, 'categories']);
Route::get('/ppob/brands', [DigiflazzController::class, 'brands']);
Route::get('/ppob/products', [DigiflazzController::class, 'products'])->middleware(['auth:sanctum']);
Route::get('/ppob/promo-products', [DigiflazzController::class, 'promoProducts'])->middleware(['auth:sanctum']);
Route::post('/ppob/sync', [DigiflazzController::class, 'sync']);

// Protected routes
Route::middleware(['auth:sanctum', 'device.bound'])->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/set-pin', [AuthController::class, 'setPin']);
    Route::post('/change-pin', [AuthController::class, 'changePin']);
    Route::post('/toggle-pin-required', [AuthController::class, 'togglePinRequired']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::get('/profile/level', [ProfileController::class, 'levelDetail']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);
    Route::post('/profile/kyc', [ProfileController::class, 'uploadKyc']);
    Route::get('/profile/kyc-status', [ProfileController::class, 'kycStatus']);
    Route::post('/profile/approve-kyc', [ProfileController::class, 'approveKyc']);
    Route::get('/profile/receipt-settings', [ReceiptSettingsController::class, 'show']);
    Route::put('/profile/receipt-settings', [ReceiptSettingsController::class, 'update']);

    // Transactions
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show']);
    Route::put('/transactions/{id}/note', [TransactionController::class, 'updateNote']);

    // Contacts
    Route::get('/contacts', [ContactController::class, 'index']);
    Route::post('/contacts', [ContactController::class, 'store']);
    Route::patch('/contacts/{id}/favorite', [ContactController::class, 'toggleFavorite']);

    // Transfers
    Route::get('/transfers', [TransferController::class, 'index']);
    Route::post('/transfers', [TransferController::class, 'store']);

    // Bank Transfers
    // Merchant KYC
    Route::get("/merchant-kyc/status", [MerchantKycController::class, "status"]);
    Route::get("/merchant-kyc/limit-detail", [MerchantKycController::class, "limitDetail"]);
    Route::get("/merchant-kyc/limit-history", [MerchantKycController::class, "limitHistory"]);
    Route::post("/merchant-kyc/pay-bill", [MerchantKycController::class, "payBill"]);
    Route::post("/merchant-kyc", [MerchantKycController::class, "store"]);
    Route::post("/merchant-kyc/{id}/approve", [MerchantKycController::class, "approve"]);
    Route::post("/merchant-kyc/{id}/reject", [MerchantKycController::class, "reject"]);

    Route::get('/bank-transfers/status', [BankTransferController::class, 'checkStatus']);
    Route::get('/bank-transfers/banks', [BankTransferController::class, 'banks']);
    Route::post('/bank-transfers/inquiry', [BankTransferController::class, 'inquiry']);
    Route::post('/bank-transfers/payment', [BankTransferController::class, 'payment']);
    Route::post('/bank-transfers', [BankTransferController::class, 'store']);

    // Withdrawal
    Route::post('/withdrawals', [WithdrawalController::class, 'store']);

    // Top Up
    Route::get('/topups', [TopupController::class, 'index']);
    Route::post('/topups', [TopupController::class, 'store']);
    Route::post('/topups/check-pending', [TopupController::class, 'checkPending']);
    Route::get('/topups/{id}/status', [TopupController::class, 'status']);
    Route::get('/topups/{id}', [TopupController::class, 'show']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/fcm-token', [NotificationController::class, 'updateFcmToken']);
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    // WhatsApp
    Route::post('/whatsapp/send', [WhatsappController::class, 'send']);

    // Payment Requests
    Route::get('/payment-requests', [PaymentRequestController::class, 'index']);
    Route::post('/payment-requests', [PaymentRequestController::class, 'store']);

    // PPOB Purchase
    Route::post('/ppob/check-game-username', [DigiflazzController::class, 'checkGameUsername']);
    Route::post('/ppob/purchase', [DigiflazzController::class, 'purchase']);
    Route::post('/ppob/check-pending', [DigiflazzController::class, 'checkPending']);
    Route::post("/ppob/check-status", [DigiflazzController::class, "checkStatus"]);
    Route::post('/ppob/inquiry', [DigiflazzController::class, 'inquiry']);
    Route::post('/ppob/inquiry-pln', [DigiflazzController::class, 'inquiryPln']);
    Route::post('/ppob/purchase-postpaid', [DigiflazzController::class, 'purchasePostpaid']);

    // Loket Bayar (dedicated controller)
    Route::post("/loketbayar/inquiry", [LoketbayarController::class, "inquiry"]);
    Route::post("/loketbayar/pdam/inquiry", [LoketbayarController::class, "inquiryPdam"]);
    Route::post("/loketbayar/bpjs/inquiry", [LoketbayarController::class, "inquiryBpjs"]);
    Route::post("/loketbayar/purchase", [LoketbayarController::class, "purchase"]);

    // QRIS Merchant
    Route::get('/qris-merchant/status', [QrisMerchantController::class, 'status']);
    Route::post('/qris-merchant/register', [QrisMerchantController::class, 'register']);
    Route::post('/qris-merchant/approve', [QrisMerchantController::class, 'approve']);
    Route::post('/qris-merchant/create-payment', [QrisMerchantController::class, 'createPayment']);
    Route::get('/qris-merchant/transactions', [QrisMerchantController::class, 'transactions']);
    Route::post('/qris-merchant/withdraw', [QrisMerchantController::class, 'withdraw']);
    Route::put('/qris-merchant/transactions/{id}/note', [QrisMerchantController::class, 'updateNote']);

    // Analytics
    Route::get('/analytics', [AnalyticsController::class, 'index']);
});
