<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MerchantKyc;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MerchantKycController extends Controller
{
    /**
     * Get current KYC status
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $kyc = MerchantKyc::where("user_id", $user->id)->latest()->first();

        if (!$kyc) {
            return response()->json([
                "status" => "none",
                "message" => "Belum mengajukan KYC",
            ]);
        }

        return response()->json([
            "status" => $kyc->status,
            "data" => [
                "store_name" => $kyc->store_name,
                "owner_name" => $kyc->owner_name,
                "phone" => $kyc->phone,
                "business_type" => $kyc->business_type,
                "rejected_reason" => $kyc->rejected_reason,
                "created_at" => $kyc->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Submit KYC application
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        // Check if already has pending or approved KYC
        $existing = MerchantKyc::where("user_id", $user->id)
            ->whereIn("status", ["pending", "approved"])
            ->first();

        if ($existing) {
            $msg = $existing->status === "pending"
                ? "Pengajuan KYC sedang dalam proses review"
                : "KYC sudah disetujui";
            return response()->json(["status" => "error", "message" => $msg], 422);
        }

        $request->validate([
            "store_name" => "required|string|max:100",
            "owner_name" => "required|string|max:100",
            "phone" => "required|string|max:20",
            "account_number" => "required|string|max:30",
            "bank_name" => "required|string|max:50",
            "address" => "required|string|max:500",
            "ktp_photo" => "required|image|max:5120",
            "selfie_photo" => "required|image|max:5120",
            "business_type" => "required|string|max:50",
        ]);

        // Store photos
        $ktpPath = $request->file("ktp_photo")->store("merchant_kyc/ktp", "public");
        $selfiePath = $request->file("selfie_photo")->store("merchant_kyc/selfie", "public");

        $kyc = MerchantKyc::create([
            "user_id" => $user->id,
            "store_name" => $request->store_name,
            "owner_name" => $request->owner_name,
            "phone" => $request->phone,
            "account_number" => $request->account_number,
            "bank_name" => $request->bank_name,
            "address" => $request->address,
            "ktp_photo" => $ktpPath,
            "selfie_photo" => $selfiePath,
            "business_type" => $request->business_type,
            "status" => "pending",
        ]);

        return response()->json([
            "status" => "success",
            "message" => "Pengajuan KYC berhasil dikirim",
            "data" => [
                "id" => $kyc->id,
                "status" => $kyc->status,
            ],
        ]);
    }

    /**
     * Admin: Approve KYC
     */
    public function approve(Request $request, $id): JsonResponse
    {
        $kyc = MerchantKyc::findOrFail($id);
        $limit = $request->input("limit", 500000);

        $kyc->update([
            "status" => "approved",
            "kredit_limit" => $limit,
        ]);

        // Activate kredit for user + update name
        $user = $kyc->user;
        $user->update([
            "kredit_verified" => true,
            "kredit_limit" => $limit,
            "name" => $kyc->owner_name,
        ]);

        return response()->json([
            "status" => "success",
            "message" => "KYC disetujui",
        ]);
    }

    /**
     * Admin: Reject KYC
     */
    public function reject(Request $request, $id): JsonResponse
    {
        $request->validate(["reason" => "required|string|max:200"]);

        $kyc = MerchantKyc::findOrFail($id);
        $kyc->update([
            "status" => "rejected",
            "rejected_reason" => $request->reason,
        ]);

        return response()->json([
            "status" => "success",
            "message" => "KYC ditolak",
        ]);
    }

    /**
     * Get limit detail with real usage data
     */
    public function limitDetail(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->kredit_verified) {
            return response()->json([
                "status" => "disabled",
                "message" => "Fitur limit belum aktif",
            ]);
        }

        $merchant = MerchantKyc::where("user_id", $user->id)->where("status", "approved")->latest()->first();
        $kreditLimit = (float) ($user->kredit_limit ?? $merchant->kredit_limit ?? 0);

        $startOfMonth = now()->startOfMonth();
        $usedAmount = (float) \App\Models\BankTransfer::where("user_id", $user->id)
            ->where("status", "completed")
            ->where("limit_paid", false)
            ->where("created_at", ">=", $startOfMonth)
            ->sum("total");

        $availableAmount = $kreditLimit - $usedAmount;
        if ($availableAmount < 0) $availableAmount = 0;

        // Jatuh tempo = 7 hari dari penggunaan limit pertama (yang belum dibayar)
        $firstUnpaid = \App\Models\BankTransfer::where("user_id", $user->id)
            ->where("status", "completed")
            ->where("limit_paid", false)
            ->where("created_at", ">=", $startOfMonth)
            ->orderBy("created_at", "asc")
            ->first();

        if ($firstUnpaid) {
            $dueDate = $firstUnpaid->created_at->copy()->addDays(7);
            $daysLeft = (int) max(0, now()->diffInDays($dueDate, false));
        } else {
            $dueDate = null;
            $daysLeft = 0;
        }

        return response()->json([
            "status" => "active",
            "data" => [
                "kredit_limit" => $kreditLimit,
                "used_amount" => $usedAmount,
                "available_amount" => $availableAmount,
                "due_date" => $dueDate ? $dueDate->format("d M Y") : "-",
                "days_left" => $daysLeft,
                "service_fee" => (float) (\Illuminate\Support\Facades\DB::table("settings")->where("key", "limit_service_fee")->value("value") ?? 0),
            ],
        ]);
    }



    /**
     * Get limit usage history (all transactions paid via limit).
     * GET /api/merchant-kyc/limit-history
     */
    public function limitHistory(Request $request): JsonResponse
    {
        $user = $request->user();

        $transactions = \App\Models\BankTransfer::where("user_id", $user->id)
            ->where("bank_code", "LIMIT")
            ->orderBy("created_at", "desc")
            ->limit(50)
            ->get(["id", "account_name", "account_number", "amount", "total", "notes", "status", "reference_id", "limit_paid", "created_at"]);

        return response()->json([
            "status" => "success",
            "data" => $transactions,
        ]);
    }
    /**
     * Pay limit bill (bayar tagihan) via saldo or QRIS
     */
    public function payBill(Request $request): JsonResponse
    {
        $request->validate([
            "method" => "required|in:saldo,qris",
            "pin" => "nullable|string",
            "biometric_auth" => "nullable|boolean",
        ]);

        $user = $request->user();

        if (!$user->kredit_verified) {
            return response()->json(["status" => "error", "message" => "Fitur limit belum aktif"], 403);
        }

        // Calculate bill
        $merchant = MerchantKyc::where("user_id", $user->id)->where("status", "approved")->latest()->first();
        $kreditLimit = (float) ($user->kredit_limit ?? $merchant->kredit_limit ?? 0);

        $startOfMonth = now()->startOfMonth();
        $usedAmount = (float) \App\Models\BankTransfer::where("user_id", $user->id)
            ->where("status", "completed")
            ->where("limit_paid", false)
            ->where("created_at", ">=", $startOfMonth)
            ->sum("total");

        if ($usedAmount <= 0) {
            return response()->json(["status" => "error", "message" => "Tidak ada tagihan"], 422);
        }

        $serviceFee = (float) (\Illuminate\Support\Facades\DB::table("settings")->where("key", "limit_service_fee")->value("value") ?? 0);
        $totalBill = $usedAmount + $serviceFee;

        $method = $request->input("method");

        if ($method === "saldo") {
            // PIN validation
            if ($user->pin_required && !$request->boolean("biometric_auth") && $user->pin !== $request->pin) {
                return response()->json(["status" => "error", "message" => "PIN salah"], 422);
            }

            // Balance check
            if ((float) $user->balance < $totalBill) {
                return response()->json([
                    "status" => "error",
                    "message" => "Saldo tidak mencukupi. Saldo Anda Rp " . number_format($user->balance, 0, ",", ".") . ", tagihan Rp " . number_format($totalBill, 0, ",", "."),
                ], 422);
            }

            // Deduct balance
            \Illuminate\Support\Facades\DB::transaction(function () use ($user, $totalBill, $usedAmount, $serviceFee) {
                \Illuminate\Support\Facades\DB::table("users")->where("id", $user->id)->decrement("balance", $totalBill);

                \App\Models\Transaction::create([
                    "user_id" => $user->id,
                    "name" => "Bayar Tagihan Limit",
                    "description" => "Pembayaran tagihan limit Rp " . number_format($usedAmount, 0, ",", ".") . " + biaya layanan Rp " . number_format($serviceFee, 0, ",", "."),
                    "amount" => $totalBill,
                    "type" => "expense",
                    "category" => "limit_payment",
                    "order_id" => "LIMITPAY-" . $user->id . "-" . time(),
                    "status" => "completed",
                ]);
            });

            $user->refresh();

            // Mark all unpaid transfers this month as paid so limit resets
            \App\Models\BankTransfer::where("user_id", $user->id)
                ->where("status", "completed")
                ->where("limit_paid", false)
                ->where("created_at", ">=", $startOfMonth)
                ->update(["limit_paid" => true]);

            return response()->json([
                "status" => "success",
                "message" => "Tagihan berhasil dibayar",
                "data" => [
                    "amount" => $totalBill,
                    "method" => "saldo",
                    "balance" => (float) $user->fresh()->balance,
                ],
            ]);
        }

        // QRIS method - generate via OnixPayz
        if ($method === "qris") {
            $onixPayz = app(\App\Services\OnixPayzService::class);
            $partnerRef = "LIMIT-" . $user->id . "-" . time() . "-" . rand(1000, 9999);

            try {
                $payment = $onixPayz->createQrisPayment([
                    'amount' => (int) $totalBill,
                    'external_id' => $partnerRef,
                    'description' => 'Bayar tagihan limit ModiPay',
                    'customer_name' => $user->name,
                    'customer_email' => $user->email ?? null,
                    'customer_phone' => $user->phone ?? null,
                    'expires_in' => 15,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('OnixPayz limit-bill QRIS failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
                return response()->json(["status" => "error", "message" => "Gagal membuat QRIS pembayaran tagihan."], 422);
            }

            $qrisString = $payment['qris_string'] ?? $payment['qr_string'] ?? null;
            $expiresAt = isset($payment['expires_at'])
                ? \Carbon\Carbon::parse($payment['expires_at'])
                : now()->addMinutes(15);

            // Save as topup record for callback handling
            $topup = \App\Models\Topup::create([
                "user_id" => $user->id,
                "amount" => $totalBill,
                "type" => "qris",
                "payment_method" => "QRIS_ONIXPAYZ_LIMIT",
                "reference_id" => $partnerRef,
                "onixpayz_id" => $payment['id'] ?? $payment['reference_id'] ?? null,
                "qris_string" => $qrisString,
                "payment_url" => $payment['payment_url'] ?? null,
                "expires_at" => $expiresAt,
                "status" => "pending",
            ]);

            return response()->json([
                "status" => "success",
                "data" => [
                    "method" => "qris",
                    "topup_id" => $topup->id,
                    "partner_ref" => $partnerRef,
                    "amount" => $totalBill,
                    "qr_content" => $qrisString,
                    "qris_string" => $qrisString,
                    "expired" => (int) max(0, $expiresAt->diffInSeconds(now(), false) * -1),
                    "expires_at" => $expiresAt->toIso8601String(),
                ],
            ]);
        }

        return response()->json(["status" => "error", "message" => "Metode tidak valid"], 422);
    }

}
