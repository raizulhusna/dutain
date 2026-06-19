<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QrisMerchant;
use App\Models\QrisTransaction;
use App\Models\Transaction;
use App\Services\OnixPayzService;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class QrisMerchantController extends Controller
{
    /**
     * Get merchant status and QRIS balance info.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $merchant = QrisMerchant::where('user_id', $user->id)->latest()->first();

        return response()->json([
            'status' => 'success',
            'data' => [
                'qris_merchant_active' => (bool) $user->qris_merchant_active,
                'qris_balance' => (float) $user->qris_balance,
                'merchant' => $merchant ? [
                    'id' => $merchant->id,
                    'business_name' => $merchant->business_name,
                    'business_type' => $merchant->business_type,
                    'status' => $merchant->status,
                    'reject_reason' => $merchant->reject_reason,
                ] : null,
            ],
        ]);
    }

    /**
     * Register as QRIS merchant (upload photo product + photo place).
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'business_name' => 'required|string|max:255',
            'business_type' => 'required|string|max:100',
            'photo_product' => 'required|image|max:5120',
            'photo_place' => 'required|image|max:5120',
        ]);

        $user = $request->user();

        if ($user->qris_merchant_active) {
            return response()->json(['message' => 'QRIS Merchant sudah aktif'], 422);
        }

        $existing = QrisMerchant::where('user_id', $user->id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Pengajuan sedang diproses'], 422);
        }

        $productPath = $request->file('photo_product')->store('qris-merchant', 'public');
        $placePath = $request->file('photo_place')->store('qris-merchant', 'public');

        $merchant = QrisMerchant::create([
            'user_id' => $user->id,
            'business_name' => $request->business_name,
            'business_type' => $request->business_type,
            'photo_product' => $productPath,
            'photo_place' => $placePath,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Pengajuan QRIS Merchant berhasil, menunggu verifikasi',
            'merchant' => $merchant,
        ]);
    }

    /**
     * Admin: approve merchant.
     */
    public function approve(Request $request): JsonResponse
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        $merchant = QrisMerchant::where('user_id', $request->user_id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if (!$merchant) {
            return response()->json(['message' => 'Pengajuan tidak ditemukan'], 404);
        }

        $merchant->update(['status' => 'approved']);

        $user = $merchant->user;
        $user->update(['qris_merchant_active' => true]);

        return response()->json(['message' => 'QRIS Merchant approved']);
    }

    /**
     * Create QRIS payment for this merchant (generate QR code for customer to pay).
     */
    public function createPayment(Request $request, OnixPayzService $onixPayz): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
        ]);

        $user = $request->user();

        if (!$user->qris_merchant_active) {
            return response()->json(['message' => 'Fitur QRIS Merchant belum aktif'], 422);
        }

        $merchant = QrisMerchant::where('user_id', $user->id)
            ->where('status', 'approved')
            ->first();

        if (!$merchant) {
            return response()->json(['message' => 'Merchant tidak ditemukan'], 404);
        }

        $refId = 'QRIS-' . Str::upper(Str::random(12));

        try {
            $payment = $onixPayz->createQrisPayment([
                'amount' => (int) $request->amount,
                'external_id' => $refId,
                'customer_name' => $merchant->business_name,
                'description' => 'Pembayaran QRIS - ' . $merchant->business_name,
                'expires_in' => 15,
            ]);

            $qrisTx = QrisTransaction::create([
                'merchant_user_id' => $user->id,
                'amount' => $request->amount,
                'status' => 'pending',
                'reference_id' => $refId,
                'onixpayz_id' => $payment['id'] ?? $payment['reference_id'] ?? null,
                'qris_string' => $payment['qris_string'] ?? $payment['qr_string'] ?? null,
                'expires_at' => isset($payment['expires_at'])
                    ? \Carbon\Carbon::parse($payment['expires_at'])
                    : now()->addMinutes(15),
            ]);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $qrisTx->id,
                    'reference_id' => $refId,
                    'amount' => (float) $qrisTx->amount,
                    'qris_string' => $qrisTx->qris_string,
                    'onixpayz_id' => $qrisTx->onixpayz_id,
                    'expires_at' => $qrisTx->expires_at?->toIso8601String(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('QRIS Merchant payment creation failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Gagal membuat pembayaran QRIS'], 500);
        }
    }

    /**
     * List QRIS transactions for this merchant.
     */
    public function transactions(Request $request): JsonResponse
    {
        $user = $request->user();

        $transactions = QrisTransaction::where('merchant_user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $transactions->items(),
            'pagination' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'total' => $transactions->total(),
            ],
        ]);
    }

    /**
     * Withdraw from QRIS balance to main balance.
     */
    public function withdraw(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
            'pin' => 'nullable|string',
        ]);

        $user = $request->user();

        if ($user->pin_required && $user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        if (!$user->qris_merchant_active) {
            return response()->json(['message' => 'Fitur QRIS Merchant belum aktif'], 422);
        }

        if ((float) $user->qris_balance < (float) $request->amount) {
            return response()->json(['message' => 'Saldo QRIS tidak mencukupi'], 422);
        }

        DB::transaction(function () use ($user, $request) {
            $user->decrement('qris_balance', $request->amount);
            $user->increment('balance', $request->amount);

            Transaction::create([
                'user_id' => $user->id,
                'name' => 'Tarik Saldo QRIS',
                'description' => 'Penarikan saldo QRIS Merchant ke saldo utama',
                'amount' => $request->amount,
                'type' => 'income',
                'category' => 'qris_withdraw',
                'order_id' => 'QWDR-' . Str::upper(Str::random(10)),
                'status' => 'completed',
            ]);
        });

        return response()->json([
            'message' => 'Penarikan berhasil',
            'balance' => (float) $user->fresh()->balance,
            'qris_balance' => (float) $user->fresh()->qris_balance,
        ]);
    }

    public function updateNote(Request $request, int $id): JsonResponse
    {
        $request->validate([
            "note" => "nullable|string|max:500",
        ]);
        $user = $request->user();
        $tx = QrisTransaction::where("id", $id)->where("merchant_user_id", $user->id)->first();
        if ($tx === null) {
            return response()->json(["message" => "Transaksi tidak ditemukan"], 404);
        }
        $tx->update(["note" => $request->note]);
        return response()->json(["status" => "success", "message" => "Note berhasil diperbarui", "data" => $tx->fresh()]);
    }
}
