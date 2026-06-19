<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\LoketbayarProduct;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\LoketbayarService;

class BankTransferController extends Controller
{
    private const ADMIN_FEE = 2500;
    private const SERVICE_FEE = 800;
    private const TOTAL_FEE = 3300;
    private const MIN_AMOUNT = 10000;
    private const MAX_AMOUNT = 1000000;
    private const DAILY_MAX_COUNT = 10;
    private const DAILY_MAX_TOTAL = 10000000;


    /**
     * Check if user can do bank transfer
     */
    public function checkStatus(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->transfer_verified) {
            return response()->json([
                "status" => "disabled",
                "message" => "Fitur ini belum aktif di akun anda, silahkan hubungi admin",
            ]);
        }

        $today = now()->startOfDay();
        $todayTransfers = BankTransfer::where("user_id", $user->id)
            ->where("status", "completed")
            ->where("created_at", ">=", $today)
            ->get();

        $dailyCount = $todayTransfers->count();
        $dailyTotal = $todayTransfers->sum("total");

        return response()->json([
            "status" => "active",
            "data" => [
                "daily_count" => $dailyCount,
                "daily_max_count" => null,
                "daily_total" => (float) $dailyTotal,
                "daily_max_total" => null,
                "max_per_transfer" => null,
                "min_per_transfer" => self::MIN_AMOUNT,
                "remaining_count" => null,
                "remaining_total" => null,
            ],
        ]);
    }

    /**
     * List of supported banks.
     *
     * Sumber data: tabel `loketbayar_products` dengan cmd='transfer' dan
     * is_active=true. Admin atur biaya & ketersediaan via panel admin.
     */
    public function banks(): JsonResponse
    {
        $products = LoketbayarProduct::where('cmd', 'transfer')
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get();

        $banks = $products->map(function (LoketbayarProduct $p) {
            return [
                'code'         => $p->operator_name ?: strtolower(str_replace('DB', '', $p->product_code)),
                'name'         => $p->custom_name ?: $p->product_name,
                'product_code' => $p->product_code,
                'admin'        => (float) ($p->admin ?? 0),
                'fee'          => (float) ($p->fee ?? 0),
                'total_fee'    => (float) (($p->admin ?? 0) + ($p->fee ?? 0)),
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $banks,
        ]);
    }

    /**
     * Create a bank transfer
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'bank_code' => 'required|string',
            'bank_name' => 'required|string',
            'account_number' => 'required|string|min:5|max:30',
            'account_name' => 'required|string|max:100',
            'amount' => 'required|numeric|min:' . self::MIN_AMOUNT,
            'notes' => 'nullable|string|max:200',
            'pin' => 'nullable|string',
            'biometric_auth' => 'nullable|boolean',
        ]);

        $user = $request->user();

        // PIN validation
        if ($user->pin_required && !$request->boolean('biometric_auth') && $user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        $amount = (float) $request->amount;
        $fee = self::TOTAL_FEE;
        $total = $amount + $fee;

        // Balance check
        if ((float) $user->balance < $total) {
            return response()->json(['message' => 'Saldo tidak mencukupi'], 422);
        }

        $refId = 'TRF-' . Str::upper(Str::random(12));

        $result = DB::transaction(function () use ($user, $request, $amount, $fee, $total, $refId) {
            $user->decrement('balance', $total);

            $bankTransfer = BankTransfer::create([
                'user_id' => $user->id,
                'bank_code' => $request->bank_code,
                'bank_name' => $request->bank_name,
                'account_number' => $request->account_number,
                'account_name' => $request->account_name,
                'amount' => $amount,
                'fee' => $fee,
                'total' => $total,
                'notes' => $request->notes,
                'status' => 'completed',
                'reference_id' => $refId,
            ]);

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'name' => 'Transfer ke ' . $request->bank_name,
                'description' => 'Transfer ke ' . $request->account_name . ' - ' . $request->account_number . ' (' . $request->bank_name . ')',
                'amount' => $total,
                'type' => 'expense',
                'category' => 'bank_transfer',
                'order_id' => $refId,
                'status' => 'completed',
                'payment_source' => 'saldo',
            ]);

            return ['bank_transfer' => $bankTransfer, 'transaction' => $transaction];
        });

        return response()->json([
            'message' => 'Transfer berhasil',
            'data' => $result['bank_transfer'],
            'transaction' => $result['transaction'],
            'balance' => (float) $user->fresh()->balance,
        ]);
    }

    /**
     * Bank transfer inquiry - check account name and fees
     */
    public function inquiry(Request $request): JsonResponse
    {
        $request->validate([
            'bank_code' => 'required|string',
            'account_number' => 'required|string|min:5|max:30',
            'amount' => 'required|numeric|min:' . self::MIN_AMOUNT,
        ]);

        $user = $request->user();

        // Check feature enabled
        if (!$user->transfer_verified) {
            return response()->json(["status" => "error", "message" => "Fitur ini belum aktif di akun anda, silahkan hubungi admin"], 403);
        }

        // Map bank code to loketbayar product code (DB + uppercase bank code)
        $bankCode = strtoupper($request->bank_code);
        $productCode = 'DB' . $bankCode;

        // Pastikan produk transfer untuk bank ini terdaftar & aktif.
        // Admin/fee yang ditampilkan ke user diambil dari produk
        // (di-set oleh admin panel), bukan dari response provider.
        $product = LoketbayarProduct::where('product_code', $productCode)
            ->where('cmd', 'transfer')
            ->first();

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bank ini tidak tersedia.',
            ], 422);
        }

        if (!$product->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bank ini sedang tidak aktif. Silakan pilih bank lain.',
            ], 422);
        }

        // Call loketbayar directly without ref_id for disbursement inquiry
        $service = app(LoketbayarService::class);

        $result = $service->disbursementInquiry(
            $productCode,
            $request->account_number,
            (int) $request->amount
        );

        // Check for error
        if (isset($result['error'])) {
            return response()->json([
                'status' => 'error',
                'message' => $result['error'],
            ], 422);
        }

        // Hitung biaya admin dari produk (admin + fee diatur lewat panel).
        // Logika billing:
        //   - `nominal`        = jumlah yang ingin user transfer (sampai ke rekening tujuan)
        //   - `admin`          = biaya admin panel (di-set admin via Loketbayar product)
        //   - `total`          = saldo yang dipotong dari user = nominal + admin panel
        //   - `provider_total` = jumlah yang harus dikirim ke Loketbayar payBill
        //                        (= nominal + admin Loketbayar — fix dari mereka)
        //
        // Provider admin (Loketbayar fee) tidak di-expose ke user; admin yang
        // user lihat adalah `admin` panel. Selisihnya jadi profit/loss merchant.
        $adminPanel = (float) ($product->admin ?? 0) + (float) ($product->fee ?? 0);
        $nominal = (float) ($result['nominal'] ?? $request->amount);
        $providerTotal = (float) ($result['total'] ?? $nominal);
        $totalBayar = $nominal + $adminPanel;

        return response()->json([
            'status' => 'success',
            'data' => [
                'nama_penerima' => $result['customer_name'] ?? '-',
                'nomor_rekening' => $request->account_number,
                'bank' => $result['raw']['bank'] ?? $request->bank_code,
                'nominal' => $nominal,
                'admin' => $adminPanel,
                'total' => $totalBayar,
                // `harga` mempertahankan struktur lama untuk client lama,
                // sekarang sama dengan `total` (nominal + biaya admin panel).
                'harga' => $totalBayar,
                // `provider_total` dikirim ke Loketbayar saat payBill.
                // Field ini wajib agar payment tidak ditolak dengan error
                // "Nominal inquiry and request tidak sesuai".
                'provider_total' => $providerTotal,
                'ref_id' => $result['ref_id'] ?? null,
                'kode_produk' => $productCode,
            ],
        ]);
    }

    /**
     * Bank transfer payment - execute after inquiry
     */
    public function payment(Request $request): JsonResponse
    {
        $request->validate([
            "kode_produk" => "required|string",
            "account_number" => "required|string",
            "ref_id" => "required|string",
            "nominal" => "required|numeric",
            "bank_name" => "required|string",
            "account_name" => "required|string",
            "amount" => "required|numeric",
            "admin" => "required|numeric",
            "provider_total" => "nullable|numeric",
            "pin" => "nullable|string",
            "biometric_auth" => "nullable|boolean",
            "notes" => "nullable|string|max:200",
        ]);

        $user = $request->user();

        if ($user->pin_required && !$request->boolean("biometric_auth") && $user->pin !== $request->pin) {
            return response()->json(["message" => "PIN salah"], 422);
        }

        // `nominal` dari client adalah total yang dipotong dari user
        // (transfer amount + admin panel). Itu yang dipakai untuk cek saldo
        // dan jadi `total` di catatan transaksi internal.
        $total = (float) $request->nominal;

        if ((float) $user->balance < $total) {
            return response()->json(["message" => "Saldo tidak mencukupi"], 422);
        }

        // Check feature enabled
        if (!$user->transfer_verified) {
            return response()->json(["status" => "error", "message" => "Fitur ini belum aktif di akun anda, silahkan hubungi admin"], 403);
        }

        $service = app(LoketbayarService::class);

        // Loketbayar payBill butuh `nominal` = total dari inquiry mereka
        // (= transfer amount + admin Loketbayar fix). Field ini dikirim
        // client lewat `provider_total`. Kalau tidak ada, fallback ke
        // re-inquiry agar tidak ditolak provider dengan error
        // "Nominal inquiry and request tidak sesuai".
        $providerNominal = (int) ($request->provider_total ?? $request->nominal);

        $result = $service->payBill(
            $request->kode_produk,
            $request->ref_id,
            $providerNominal,
            $request->account_number
        );

        if (isset($result["error"])) {
            return response()->json([
                "status" => "error",
                "message" => $result["error"],
            ], 422);
        }

        $refId = $request->ref_id;
        $amount = (float) $request->amount;
        $admin = (float) $request->admin;

        // Capture provider reference (reff/trxId) untuk display di detail
        // transaksi. Field-field ini dikirim Loketbayar di response payBill.
        $providerReff = $result['reff'] ?? $result['trxId'] ?? null;
        $providerOrderId = $result['orderId'] ?? null;

        // Bangun meta JSON untuk note. Field ini akan di-decode oleh
        // TransactionController::show jadi `data.meta` dan dipakai client
        // untuk menampilkan detail transfer (nama penerima, bank, admin, dll).
        $bankMeta = array_filter([
            'account_name'  => $request->account_name,
            'account_number' => $request->account_number,
            'bank_name'     => $request->bank_name,
            'bank_code'     => $request->kode_produk,
            'amount'        => $amount,
            'admin'         => $admin,
            'total'         => $total,
            'notes'         => $request->notes,
            'reff'          => $providerReff,
            'provider_ref'  => $providerReff,
            'provider_order_id' => $providerOrderId,
        ], fn ($v) => $v !== null && $v !== '');

        DB::transaction(function () use ($user, $request, $amount, $admin, $total, $refId, $providerReff, $bankMeta) {
            $user->decrement("balance", $total);

            BankTransfer::create([
                "user_id" => $user->id,
                "bank_code" => $request->kode_produk,
                "bank_name" => $request->bank_name,
                "account_number" => $request->account_number,
                "account_name" => $request->account_name,
                "amount" => $amount,
                "fee" => $admin,
                "total" => $total,
                "notes" => $request->notes,
                "status" => "completed",
                "reference_id" => $refId,
            ]);

            Transaction::create([
                "user_id" => $user->id,
                "name" => "Transfer ke " . $request->bank_name,
                "description" => "Transfer ke " . $request->account_name . " - " . $request->account_number . " (" . $request->bank_name . ")",
                "amount" => $total,
                "type" => "expense",
                "category" => "bank_transfer",
                "order_id" => $refId,
                "status" => "completed",
                "customer_no" => $request->account_number,
                "provider_ref" => $providerReff,
                "payment_source" => "saldo",
                "note" => json_encode($bankMeta),
            ]);
        });

        return response()->json([
            "message" => "Transfer berhasil",
            "data" => [
                "ref_id" => $refId,
                "amount" => $amount,
                "admin" => $admin,
                "total" => $total,
                "account_name" => $request->account_name,
                "account_number" => $request->account_number,
                "bank_name" => $request->bank_name,
            ],
            "balance" => (float) $user->fresh()->balance,
        ]);
    }

}
