<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\LoketbayarService;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoketbayarController extends Controller
{
    /**
     * Inquiry e-wallet via Loket Bayar.
     * POST /api/loketbayar/inquiry
     */
    public function inquiry(Request $request, LoketbayarService $lbService): JsonResponse
    {
        $request->validate([
            'kode_produk' => 'required|string',
            'customer_no' => 'required|string',
            'nominal'     => 'nullable|numeric|min:1',
        ]);

        $user       = $request->user();
        $kodeProduk = $request->input('kode_produk');
        $customerNo = $request->input('customer_no');
        $nominal    = (int) ($request->input('nominal') ?: 10000);
        $refId      = 'INQ-' . Str::upper(Str::random(12));

        $result = $lbService->inquiry($kodeProduk, $customerNo, $refId, $nominal);

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        // refID dari response Loket Bayar
        $lbRefId = $result['ref_id'] ?? $refId;

        // Admin yang ditampilkan ke user diambil dari produk inquiry-nya
        // di panel admin (bukan dari response Loketbayar). Selisih dengan
        // admin Loketbayar ditanggung sistem.
        $inquiryProduct = \App\Models\LoketbayarProduct::where('product_code', $kodeProduk)->first();
        $adminPanel = $inquiryProduct
            ? (float) ($inquiryProduct->admin ?? 0) + (float) ($inquiryProduct->fee ?? 0)
            : 0.0;

        // Total yang ditampilkan ke user = nominal yang user input + admin panel.
        // Saldo dipotong saat purchase juga = nilai ini.
        $totalUser = (float) $nominal + $adminPanel;

        // Total dari Loketbayar (= nominal + admin Loketbayar) — itu yang
        // wajib dikirim saat payBill agar provider tidak reject dengan
        // "Nominal inquiry and request tidak sesuai". Cache untuk dipakai
        // ulang di purchase. Key harus match dengan yang dipakai di method
        // purchase: ewallet_lb_total:{user}:{sku}:{customer}:{lbRefId}.
        $lbTotalRaw = (float) ($result['total'] ?? $nominal);
        Cache::put(
            "ewallet_lb_total:{$user->id}:{$kodeProduk}:{$customerNo}:{$lbRefId}",
            $lbTotalRaw,
            now()->addMinutes(15)
        );

        return response()->json([
            'status' => 'success',
            'data'   => [
                'ref_id'        => $lbRefId,
                'customer_no'   => $result['subscriber_id'] ?? $customerNo,
                'customer_name' => $result['customer_name'] ?? '-',
                'kode_produk'   => $kodeProduk,
                'nominal'       => $nominal,
                'admin'         => $adminPanel,
                'total'         => $totalUser,
                'harga'         => $totalUser,
                'message'       => $result['message'] ?? null,
            ],
        ]);
    }

    /**
     * Purchase / payment e-wallet via Loket Bayar.
     * Requires ref_id from prior inquiry.
     * POST /api/loketbayar/purchase
     */
    public function purchase(Request $request, LoketbayarService $lbService, PushNotificationService $pushNotificationService): JsonResponse
    {

        $request->validate([
            'kode_produk'    => 'required|string',
            'customer_no'    => 'required|string',
            'nominal'        => 'required|numeric|min:1',
            'ref_id'         => 'nullable|string',
            'pin'            => 'nullable|string',
            'biometric_auth' => 'nullable|boolean',
            'payment_source' => 'nullable|in:saldo,limit',
            'product_name'   => 'nullable|string',
        ]);

        $user          = $request->user();
        $paymentSource = $request->input('payment_source', 'saldo');

        // PIN validation
        if ($user->pin_required && !$request->boolean('biometric_auth') && $user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        $kodeProduk  = $request->input('kode_produk');
        $customerNo  = $request->input('customer_no');
        $nominal     = (int) $request->input('nominal');
        $refId       = $request->input('ref_id');

        // PDAM safety check: cross-check refId & nominal against cached
        // inquiry data so that the client cannot pay a different amount or
        // ref_id than what the user just inquired. Cache is set by
        // inquiryPdam() with TTL 15 menit.
        if (stripos($kodeProduk, 'PDAM') === 0) {
            $cacheKey = "pdam_inquiry:{$user->id}:{$kodeProduk}:{$customerNo}";
            $cached   = Cache::get($cacheKey);
            if (!is_array($cached)) {
                return response()->json([
                    'message' => 'Sesi pembayaran kedaluwarsa, silakan cek tagihan ulang.',
                ], 422);
            }
            $cachedRefId = (string) ($cached['ref_id'] ?? '');
            $cachedTotal = (int) round((float) ($cached['total'] ?? 0));
            if ($refId === null || $refId === '' || (string) $refId !== $cachedRefId) {
                return response()->json([
                    'message' => 'Ref ID tidak sesuai dengan inquiry. Silakan cek tagihan ulang.',
                ], 422);
            }
            if ((int) $request->input('nominal') !== $cachedTotal) {
                return response()->json([
                    'message' => 'Nominal pembayaran tidak sesuai dengan tagihan. Silakan cek tagihan ulang.',
                ], 422);
            }
        }

        // BPJS safety check: same pattern as PDAM above.
        if (stripos($kodeProduk, 'BPJS') === 0) {
            $cacheKey = "bpjs_inquiry:{$user->id}:{$kodeProduk}:{$customerNo}";
            $cached   = Cache::get($cacheKey);
            if (!is_array($cached)) {
                return response()->json([
                    'message' => 'Sesi pembayaran kedaluwarsa, silakan cek tagihan ulang.',
                ], 422);
            }
            $cachedRefId = (string) ($cached['ref_id'] ?? '');
            $cachedTotal = (int) round((float) ($cached['total'] ?? 0));
            if ($refId === null || $refId === '' || (string) $refId !== $cachedRefId) {
                return response()->json([
                    'message' => 'Ref ID tidak sesuai dengan inquiry. Silakan cek tagihan ulang.',
                ], 422);
            }
            if ((int) $request->input('nominal') !== $cachedTotal) {
                return response()->json([
                    'message' => 'Nominal pembayaran tidak sesuai dengan tagihan. Silakan cek tagihan ulang.',
                ], 422);
            }
        }
        $productName = $request->input('product_name', $kodeProduk . ' Rp ' . number_format($nominal, 0, ',', '.'));

        $price = (float) $nominal;

        // Untuk e-wallet nominal bebas, $nominal yang dikirim Flutter
        // adalah jumlah yang user ingin sampai ke tujuan (BUKAN sudah
        // termasuk admin). Saldo dipotong = $nominal + admin_panel
        // (di-set di bawah, $price akan di-update).
        // Yang dikirim ke Loketbayar payBill harus = total Loketbayar
        // dari inquiry mereka (= nominal + admin_loketbayar). Itu di-cache
        // saat inquiry; kalau cache miss, re-inquiry ringan sebagai fallback.
        $ewalletDynamicSkus = ['DANAP', 'GOPAYP', 'OVO', 'OVOP', 'SHOPEEP'];
        $isEwalletDynamic = in_array(strtoupper($kodeProduk), $ewalletDynamicSkus);
        $lbPaymentNominal = $nominal;

        // Hitung admin panel & adjust price = nominal + admin panel
        $adminPanelEarly = 0.0;
        if ($isEwalletDynamic) {
            $earlyProduct = \App\Models\LoketbayarProduct::where('product_code', $kodeProduk)->first();
            if ($earlyProduct) {
                $adminPanelEarly = (float) ($earlyProduct->admin ?? 0) + (float) ($earlyProduct->fee ?? 0);
            }
            $price = (float) $nominal + $adminPanelEarly;
        }

        if ($isEwalletDynamic && $refId) {
            $cacheKey = "ewallet_lb_total:{$user->id}:{$kodeProduk}:{$customerNo}:{$refId}";
            $cachedLbTotal = Cache::get($cacheKey);
            if ($cachedLbTotal !== null) {
                $lbPaymentNominal = (int) round((float) $cachedLbTotal);
            } else {
                // Cache miss → inquiry ulang ke Loketbayar untuk dapat total mereka.
                // Tidak ideal (extra hop), tapi mencegah error 97.
                $reInq = $lbService->inquiry($kodeProduk, $customerNo, $refId, $nominal);
                if (!isset($reInq['error']) && isset($reInq['total'])) {
                    $lbPaymentNominal = (int) round((float) $reInq['total']);
                    Cache::put($cacheKey, (float) $reInq['total'], now()->addMinutes(15));
                }
            }
        }

        // Payment source validation
        if ($paymentSource === 'limit') {
            if (!$user->kredit_verified) {
                return response()->json(['message' => 'Fitur limit belum aktif'], 422);
            }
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

        $orderId = 'LB-' . Str::upper(Str::random(12));

        // Deduct balance and create pending transaction
        $transaction = DB::transaction(function () use ($user, $price, $orderId, $customerNo, $productName, $paymentSource, $kodeProduk, $nominal) {
            if ($paymentSource === 'limit') {
                \App\Models\BankTransfer::create([
                    'user_id'          => $user->id,
                    'bank_code'        => 'LIMIT',
                    'bank_name'        => 'Limit PPOB',
                    'account_number'   => $customerNo,
                    'account_name'     => $productName,
                    'amount'           => $price,
                    'fee'              => 0,
                    'total'            => $price,
                    'notes'            => 'Pembelian ' . $productName,
                    'status'           => 'completed',
                    'reference_id'     => $orderId,
                    'limit_paid'       => false,
                ]);
            } else {
                $user->decrement('balance', $price);
            }

            return Transaction::create([
                'user_id'        => $user->id,
                'name'           => $productName,
                'description'    => 'Pembelian ' . $productName . ' untuk ' . $customerNo,
                'amount'         => $price,
                'type'           => 'expense',
                'category'       => 'E-Wallet',
                'order_id'       => $orderId,
                'status'         => 'pending',
                'customer_no'    => $customerNo,
                'payment_source' => $paymentSource,
                'note'           => json_encode(['kode_produk' => $kodeProduk, 'nominal' => $nominal]),
            ]);
        });

        // ── MOCK MODE: skip provider, return success response ──
        if (env("PPOB_MOCK_MODE", false)) {
            $mockToken = strtoupper(substr(str_shuffle("0123456789"), 0, 20));
            $rawResult = [
                "status" => "Sukses",
                "status_code" => "00",
                "ref_id" => $orderId,
                "serial_number" => $mockToken,
                "customer_name" => "NAMA: TEST USER",
                "subscriber_id" => $customerNo,
                "meter_no" => "14439365785",
                "tariff_daya" => "R1M/900",
                "product_code" => $kodeProduk,
                "selling_price" => (float) $price,
                "total" => (float) $price,
                "nominal" => (float) $nominal,
                "admin" => 0.0,
                "token" => $mockToken,
                "kwh" => "3,4",
                "message" => "Transaksi Sukses (MOCK)",
                "raw" => [
                    "status" => "00",
                    "keterangan" => "Transaksi Sukses (MOCK)",
                    "kodeProduk" => $kodeProduk,
                    "msn" => "14439365785",
                    "subscriberID" => $customerNo,
                    "nama" => "NAMA: TEST USER",
                    "tarifDaya" => "R1M/900",
                    "nominal" => (int) $nominal,
                    "admin" => 0,
                    "total" => (int) $price,
                    "refID" => $orderId,
                    "kwh" => "3,4",
                    "token" => $mockToken,
                    "reff" => $orderId,
                    "harga" => (int) $price,
                ],
            ];
        } else if ($refId !== null && $refId !== "") {
            // Flow A: inquiry sudah dilakukan, pakai refID untuk payment
            $rawResult = $lbService->payBill($kodeProduk, $refId, $lbPaymentNominal, $customerNo);
        } else {
            // Flow B: skip inquiry, langsung topup
            $rawResult = $lbService->placeOrder($kodeProduk, $customerNo, $orderId, $nominal);

            // Jika masih pending, tunggu lalu cek via advice
            if (!isset($rawResult["error"]) && in_array($rawResult["status"] ?? "", ["Sukses", "Pending"])) {
                $trxId = $rawResult["ref_id"] ?? $rawResult["serial_number"] ?? $orderId;
                $trxNominal = (int) ($rawResult["total"] ?? $rawResult["selling_price"] ?? $nominal);
                if (($rawResult["status"] ?? "") === "Pending") {
                    usleep(2500000); // tunggu 2.5 detik
                    $adviceResult = $lbService->advice($kodeProduk, $trxNominal, $trxId);
                    if (!isset($adviceResult["error"])) {
                        $rawResult = $adviceResult;
                    }
                }
            }
        }

        Log::info('Loketbayar purchase result', [
            'ref_id'      => $refId,
            'order_id'    => $orderId,
            'customer_no' => $customerNo,
                'note'        => json_encode(['kode_produk' => $kodeProduk, 'nominal' => $nominal]),
            'kode_produk' => $kodeProduk,
            'nominal'     => $nominal,
            'result'      => $rawResult,
        ]);

        // Handle error
        if (isset($rawResult['error'])) {
            DB::transaction(function () use ($user, $transaction, $price, $paymentSource, $orderId) {
                if ($paymentSource === 'limit') {
                    \App\Models\BankTransfer::where('reference_id', $orderId)
                        ->where('user_id', $user->id)
                        ->where('bank_code', 'LIMIT')
                        ->delete();
                } else {
                    $user->increment('balance', $price);
                }
                $transaction->update(['status' => 'failed']);
            });

            return response()->json(['message' => $rawResult['error']], 422);
        }

        // Parse payment response
        $result = $lbService->parsePaymentResponse($rawResult['raw'] ?? $rawResult);

        if (isset($result['error'])) {
            DB::transaction(function () use ($user, $transaction, $price, $paymentSource, $orderId) {
                if ($paymentSource === 'limit') {
                    \App\Models\BankTransfer::where('reference_id', $orderId)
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

        $txStatus  = $result['status'] ?? 'Pending';
        $isSuccess = in_array(strtolower($txStatus), ['sukses', 'success', 'berhasil']);

        // NOTE: jangan adjust saldo user berdasarkan response provider.
        // Saldo dipotong saat awal (= nominal_user + admin_panel) sudah final.
        // Selisih dengan admin Loketbayar ditanggung sistem.

        // Admin panel diambil dari produk inquiry (bukan response Loketbayar).
        $inquiryProductRow = \App\Models\LoketbayarProduct::where('product_code', $kodeProduk)->first();
        $adminPanel = $inquiryProductRow
            ? (float) ($inquiryProductRow->admin ?? 0) + (float) ($inquiryProductRow->fee ?? 0)
            : 0.0;

        // `note.nominal` = nominal yang user input (sampai ke tujuan).
        // `note.admin`   = admin panel (yg user lihat, jadi basis Total = nominal + admin).
        // `note.total`   = saldo dipotong = nominal + admin.
        $userNominal = (float) $nominal;
        $userTotal   = $userNominal + $adminPanel;

        // Build note with PLN/provider data for receipt rendering
        $existingNote = json_decode($transaction->note ?? '{}', true) ?? [];
        $providerNote = array_filter([
            'token'         => $result['token'] ?? null,
            'kwh'           => $result['kwh'] ?? null,
            'customer_name' => $result['customer_name'] ?? null,
            'subscriber_id' => $result['subscriber_id'] ?? null,
            'meter_no'      => $result['meter_no'] ?? null,
            'tariff_daya'   => $result['tariff_daya'] ?? null,
            'serial_number' => $result['serial_number'] ?? null,
            'nominal'       => $userNominal,
            'admin'         => $adminPanel,
            'total'         => $userTotal,
        ], fn($v) => $v !== null && $v !== '');
        $mergedNote = array_merge($existingNote, $providerNote);

        $transaction->update([
            'status'       => $isSuccess ? 'completed' : 'pending',
            'provider_ref' => $result['serial_number'] ?? $result['ref_id'] ?? null,
            'note'         => json_encode($mergedNote),
        ]);

        // Push notification
        $notifTitle = $isSuccess ? 'Pembelian berhasil' : 'Pembelian sedang diproses';
        $notifBody  = $isSuccess
            ? 'Pembelian ' . $productName . ' sebesar Rp ' . number_format($userTotal, 0, ',', '.') . ' berhasil'
            : 'Pembelian ' . $productName . ' sedang diproses.';

        $pushNotificationService->sendToUser(
            $user->fresh(),
            $notifTitle,
            $notifBody,
            'ppob',
            $isSuccess ? '#43A047' : '#FF9800',
            [
                'type'           => 'ppob_purchase',
                'amount'         => (string) $userTotal,
                'transaction_id' => (string) $transaction->id,
            ]
        );

        return response()->json([
            'message'     => $isSuccess ? 'Pembelian berhasil' : 'Pembelian sedang diproses',
            'transaction' => $transaction->fresh(),
            'balance'     => (float) $user->fresh()->balance,
            'meta'        => [
                'customer_name' => $result['customer_name'] ?? null,
                'serial_number' => $result['serial_number'] ?? null,
                'ref_id'        => $result['ref_id'] ?? $refId,
                'nominal'       => $result['nominal'] ?? null,
                'admin'         => $result['admin'] ?? null,
                'total'         => $result['total'] ?? null,
                'message'       => $result['message'] ?? null,
            ],
        ]);
    }

        /**
     * Inquiry tagihan PDAM via Loket Bayar.
     *
     * Berbeda dengan inquiry e-wallet, PDAM tidak perlu produk lokal di
     * tabel loketbayar_products untuk inquiry — kita panggil Loket Bayar
     * langsung. Tetapi BIAYA ADMIN diambil dari produk lokal (per
     * kode_produk) sehingga merchant bisa mengatur margin admin per kota
     * via admin panel.
     *
     * POST /api/loketbayar/pdam/inquiry
     * Body: { kode_produk: "PDAM4400019", customer_no: "01040160268" }
     */
    public function inquiryPdam(Request $request, LoketbayarService $lbService): JsonResponse
    {
        $request->validate([
            'kode_produk' => 'required|string',
            'customer_no' => 'required|string',
        ]);

        $user       = $request->user();
        $kodeProduk = trim((string) $request->input('kode_produk'));
        $customerNo = trim((string) $request->input('customer_no'));
        $refId      = 'INQ-' . Str::upper(Str::random(12));

        // Ambil admin fee dari produk lokal — dipakai meng-override admin
        // dari provider supaya merchant bisa atur margin per kota.
        $localProduct = \App\Models\LoketbayarProduct::where('product_code', $kodeProduk)->first();
        $adminLocal   = $localProduct ? (float) ($localProduct->admin ?? 0) : 0.0;

        $result = $lbService->inquiry($kodeProduk, $customerNo, $refId);

        if (isset($result['error'])) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['error'],
            ], 422);
        }

        $raw = $result['raw'] ?? [];

        // Loket Bayar PDAM mengirim nominal/admin/subtotal di dalam array
        // `tagihan[]` (per-periode). Field flat top-level (`nominal`, `admin`)
        // sering kosong. Kita summarize biar app tinggal pakai.
        $tagihan = [];
        if (isset($raw['tagihan']) && is_array($raw['tagihan'])) {
            foreach ($raw['tagihan'] as $row) {
                if (!is_array($row)) continue;
                $tagihan[] = [
                    'meter_awal'  => $row['meterAwal']  ?? $row['meter_awal']  ?? null,
                    'meter_akhir' => $row['meterAkhir'] ?? $row['meter_akhir'] ?? null,
                    'pemakaian'   => $row['pemakaian']  ?? null,
                    'periode'     => $row['periode']    ?? null,
                    'nominal'     => isset($row['nominal'])  ? (float) $row['nominal']  : 0,
                    'denda'       => isset($row['denda'])    ? (float) $row['denda']    : 0,
                    'admin'       => isset($row['admin'])    ? (float) $row['admin']    : 0,
                    'subtotal'    => isset($row['subtotal']) ? (float) $row['subtotal'] : null,
                ];
            }
        }

        $sumNominal  = 0.0;
        $sumDenda    = 0.0;
        foreach ($tagihan as $t) {
            $sumNominal  += (float) ($t['nominal'] ?? 0);
            $sumDenda    += (float) ($t['denda']   ?? 0);
        }

        // Nominal: prefer flat dari provider, fallback sum tagihan.
        $nominal = isset($raw['nominal']) && $raw['nominal'] !== null
            ? (float) $raw['nominal']
            : $sumNominal;

        // Admin: SELALU override dari produk lokal (sesuai keputusan).
        // Kalau produk lokal tidak punya admin, fallback ke admin dari
        // provider (subtotal item pertama) supaya tetap berfungsi.
        $adminFromProvider = isset($raw['admin']) && $raw['admin'] !== null
            ? (float) $raw['admin']
            : (float) ($tagihan[0]['admin'] ?? 0);
        $admin = $adminLocal > 0 ? $adminLocal : $adminFromProvider;

        // Total bayar = nominal + denda + admin (admin lokal). Bukan `harga`
        // karena `harga` adalah harga net provider (tanpa margin merchant).
        $total = $nominal + $sumDenda + $admin;

        $providerRefId = $raw['refID'] ?? $result['ref_id'] ?? $refId;

        // Cache ref_id + total selama 15 menit untuk dipakai saat payment.
        $cacheKey = "pdam_inquiry:{$user->id}:{$kodeProduk}:{$customerNo}";
        Cache::put($cacheKey, [
            'ref_id'      => $providerRefId,
            'total'       => $total,
            'nominal'     => $nominal,
            'admin'       => $admin,
            'denda'       => $sumDenda,
            'kode_produk' => $kodeProduk,
            'customer_no' => $customerNo,
        ], now()->addMinutes(15));

        return response()->json([
            'status' => 'success',
            'data'   => [
                // Identitas pelanggan & produk
                'ref_id'         => $providerRefId,
                'customer_no'    => $raw['idpel'] ?? $customerNo,
                'idpel'          => $raw['idpel'] ?? $customerNo,
                'customer_name'  => $raw['nama'] ?? $result['customer_name'] ?? '-',
                'nama'           => $raw['nama'] ?? null,
                'kode_produk'    => $kodeProduk,
                'product_code'   => $raw['kodeProduk'] ?? $kodeProduk,
                'product_name'   => $localProduct?->product_name,

                // Field tambahan dari provider
                'tarif'          => $raw['tarif']  ?? null,
                'alamat'         => $raw['alamat'] ?? null,
                'lembar_tagihan' => $raw['lembarTagihan'] ?? count($tagihan),
                'periode'        => $tagihan[0]['periode'] ?? null,

                // Detail per periode
                'tagihan'        => $tagihan,

                // Angka uang
                'nominal'        => $nominal,
                'denda'          => $sumDenda,
                'admin'          => $admin,
                'admin_local'    => $adminLocal,
                'admin_provider' => $adminFromProvider,
                'harga'          => isset($raw['harga']) ? (float) $raw['harga'] : null,
                'total'          => $total,
                'selling_price'  => $total,

                // Status
                'status_code'    => $raw['status'] ?? null,
                'message'        => $raw['keterangan'] ?? $result['message'] ?? null,

                // Raw provider response (untuk debugging / audit)
                'raw'            => $raw,
            ],
        ]);
    }



    /**
     * Inquiry BPJS via Loket Bayar.
     * POST /api/loketbayar/bpjs/inquiry
     */
    public function inquiryBpjs(Request $request, LoketbayarService $lbService): JsonResponse
    {
        $request->validate([
            'kode_produk' => 'required|string',
            'customer_no' => 'required|string',
        ]);

        $user       = $request->user();
        $kodeProduk = trim((string) $request->input('kode_produk'));
        $customerNo = trim((string) $request->input('customer_no'));
        $refId      = 'INQ-' . Str::upper(Str::random(12));

        // Ambil admin fee dari produk lokal
        $localProduct = \App\Models\LoketbayarProduct::where('product_code', $kodeProduk)->first();
        $adminLocal   = $localProduct ? (float) ($localProduct->admin ?? 0) : 0.0;

        $result = $lbService->inquiry($kodeProduk, $customerNo, $refId);

        if (isset($result['error'])) {
            return response()->json([
                'status'  => 'error',
                'message' => $result['error'],
            ], 422);
        }

        $raw = $result['raw'] ?? [];

        // Loket Bayar BPJS mengirim nominal/admin di dalam array `tagihan[]`.
        $tagihan = [];
        if (isset($raw['tagihan']) && is_array($raw['tagihan'])) {
            foreach ($raw['tagihan'] as $row) {
                if (!is_array($row)) continue;
                $tagihan[] = [
                    'periode'  => $row['periode']  ?? null,
                    'premi'    => isset($row['premi'])    ? (float) $row['premi']    : null,
                    'nominal'  => isset($row['nominal'])  ? (float) $row['nominal']  : 0,
                    'denda'    => isset($row['denda'])    ? (float) $row['denda']    : 0,
                    'admin'    => isset($row['admin'])    ? (float) $row['admin']    : 0,
                    'subtotal' => isset($row['subtotal']) ? (float) $row['subtotal'] : null,
                ];
            }
        }

        $sumNominal = 0.0;
        $sumDenda   = 0.0;
        foreach ($tagihan as $t) {
            $sumNominal += (float) ($t['nominal'] ?? 0);
            $sumDenda   += (float) ($t['denda']   ?? 0);
        }

        // Nominal: prefer flat dari provider, fallback sum tagihan.
        $nominal = isset($raw['nominal']) && $raw['nominal'] !== null
            ? (float) $raw['nominal']
            : $sumNominal;

        // Admin: override dari produk lokal jika ada.
        $adminFromProvider = isset($raw['admin']) && $raw['admin'] !== null
            ? (float) $raw['admin']
            : (float) ($tagihan[0]['admin'] ?? 0);
        $admin = $adminLocal > 0 ? $adminLocal : $adminFromProvider;

        // Total bayar = nominal + denda + admin
        $total = $nominal + $sumDenda + $admin;

        $providerRefId = $raw['refID'] ?? $result['ref_id'] ?? $refId;

        // Cache ref_id + total selama 15 menit untuk dipakai saat payment.
        $cacheKey = "bpjs_inquiry:{$user->id}:{$kodeProduk}:{$customerNo}";
        Cache::put($cacheKey, [
            'ref_id'      => $providerRefId,
            'total'       => $total,
            'nominal'     => $nominal,
            'admin'       => $admin,
            'denda'       => $sumDenda,
            'kode_produk' => $kodeProduk,
            'customer_no' => $customerNo,
        ], now()->addMinutes(15));

        return response()->json([
            'status' => 'success',
            'data'   => [
                // Identitas peserta & produk
                'ref_id'         => $providerRefId,
                'customer_no'    => $raw['idpel'] ?? $customerNo,
                'idpel'          => $raw['idpel'] ?? $customerNo,
                'customer_name'  => $raw['nama'] ?? $result['customer_name'] ?? '-',
                'nama'           => $raw['nama'] ?? null,
                'kode_produk'    => $kodeProduk,
                'product_code'   => $raw['kodeProduk'] ?? $kodeProduk,
                'product_name'   => $localProduct?->product_name,

                // Field tambahan dari provider
                'segmen'         => $raw['segmen'] ?? null,
                'kelas'          => $raw['kelas'] ?? null,
                'alamat'         => $raw['alamat'] ?? null,
                'lembar_tagihan' => $raw['lembarTagihan'] ?? count($tagihan),
                'periode'        => $raw['periode'] ?? ($tagihan[0]['periode'] ?? null),

                // Detail per periode
                'tagihan'        => $tagihan,

                // Angka uang
                'nominal'        => $nominal,
                'denda'          => $sumDenda,
                'admin'          => $admin,
                'admin_local'    => $adminLocal,
                'admin_provider' => $adminFromProvider,
                'harga'          => isset($raw['harga']) ? (float) $raw['harga'] : null,
                'total'          => $total,
                'selling_price'  => $total,

                // Status
                'status_code'    => $raw['status'] ?? null,
                'message'        => $raw['keterangan'] ?? $result['message'] ?? null,

                // Raw provider response (untuk debugging / audit)
                'raw'            => $raw,
            ],
        ]);
    }

}
