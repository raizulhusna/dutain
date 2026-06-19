<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LoketbayarService;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Webhook callback dari Loket Bayar untuk transaksi async (status pending
 * yang akhirnya jadi sukses/gagal di provider).
 *
 * Endpoint: POST /api/webhooks/loketbayar
 *
 * Loket Bayar akan kirim payload (mis.):
 *   { "ref_id": "LB-XXXXXX", "status": "00"|"96", "keterangan": "...",
 *     "sn": "...", "nama": "...", "kodeProduk": "...", ... }
 *
 * Kalau status sukses → tx ditandai completed + isi data provider.
 * Kalau status gagal  → tx ditandai failed + saldo user di-refund
 *                       (atau penggunaan limit dihapus).
 *
 * Refund di-track lewat `note.refunded_at` agar idempotent — kalau LB
 * mengirim webhook duplikat / kita tap "Cek Status" parallel, tidak
 * akan double-refund.
 */
class LoketbayarWebhookController extends Controller
{
    public function handle(
        Request $request,
        LoketbayarService $lbService,
        PushNotificationService $pushNotificationService
    ): JsonResponse {
        $payload = $request->all();

        Log::info('Loketbayar webhook received', ['payload' => $payload]);

        $parsed = $lbService->parseWebhook($payload);
        $refId = $parsed['ref_id'] ?? null;

        if (!$refId) {
            return response()->json(['message' => 'Invalid payload: ref_id missing'], 400);
        }

        // Loketbayar ref_id == Transaction.order_id (kita generate "LB-..." saat purchase).
        $tx = Transaction::where('order_id', $refId)->first();
        if (!$tx) {
            Log::warning('Loketbayar webhook: transaction not found', ['ref_id' => $refId]);
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        if ($tx->status !== 'pending') {
            // Idempoten — tx sudah final (mungkin di-handle via checkStatus duluan).
            return response()->json(['message' => 'Already processed', 'status' => $tx->status]);
        }

        $user = User::find($tx->user_id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($parsed['is_success']) {
            $this->markCompleted($tx, $payload, $parsed);
            $this->notifyUser($pushNotificationService, $user, $tx, true);
            return response()->json(['message' => 'OK', 'status' => 'completed']);
        }

        // Cek status code untuk membedakan "masih pending" vs "gagal final".
        $statusCode = (string) ($payload['status'] ?? '');
        $stillPending = in_array($statusCode, ['01', '02', '28', 'pending'], true);
        if ($stillPending) {
            return response()->json(['message' => 'Still pending']);
        }

        $this->refundAndFail($tx, $user, $payload);
        $this->notifyUser($pushNotificationService, $user, $tx, false);

        return response()->json(['message' => 'OK', 'status' => 'failed']);
    }

    private function markCompleted(Transaction $tx, array $payload, array $parsed): void
    {
        $existingNote = json_decode($tx->note ?? '{}', true) ?? [];
        $providerNote = array_filter([
            'token'         => $payload['token'] ?? null,
            'kwh'           => $payload['kwh'] ?? null,
            'customer_name' => $payload['nama'] ?? $parsed['customer_name'] ?? null,
            'subscriber_id' => $payload['subscriberID'] ?? $payload['idpel'] ?? null,
            'meter_no'      => $payload['msn'] ?? null,
            'tariff_daya'   => $payload['tarifDaya'] ?? null,
            'serial_number' => $parsed['serial_number'] ?? null,
        ], fn($v) => $v !== null && $v !== '');
        $merged = array_merge($existingNote, $providerNote);

        $tx->update([
            'status'       => 'completed',
            'provider_ref' => $parsed['serial_number'] ?? $tx->provider_ref,
            'note'         => json_encode($merged),
        ]);

        Log::info('Loketbayar webhook: transaction completed', [
            'tx_id' => $tx->id, 'order_id' => $tx->order_id,
        ]);
    }

    private function refundAndFail(Transaction $tx, User $user, array $payload): void
    {
        DB::transaction(function () use ($tx, $user, $payload) {
            $note = json_decode($tx->note ?? '{}', true) ?? [];

            // Idempotent: kalau sudah pernah di-refund, jangan ulangi.
            if (!empty($note['refunded_at'])) {
                $tx->update(['status' => 'failed']);
                return;
            }

            $isLimitPayment = BankTransfer::where('reference_id', $tx->order_id)
                ->where('user_id', $user->id)
                ->where('bank_code', 'LIMIT')
                ->exists();

            if ($isLimitPayment) {
                BankTransfer::where('reference_id', $tx->order_id)
                    ->where('user_id', $user->id)
                    ->where('bank_code', 'LIMIT')
                    ->delete();
                $note['refund_method'] = 'limit';
            } else {
                $user->increment('balance', $tx->amount);
                $note['refund_method'] = 'balance';
            }

            $note['refunded_at'] = now()->toIso8601String();
            $note['refund_amount'] = (float) $tx->amount;
            $note['fail_reason'] = $payload['keterangan'] ?? 'Transaksi gagal di provider';

            $tx->update([
                'status' => 'failed',
                'note'   => json_encode($note),
            ]);

            Log::info('Loketbayar webhook: transaction failed and refunded', [
                'tx_id'    => $tx->id,
                'order_id' => $tx->order_id,
                'user_id'  => $user->id,
                'amount'   => (float) $tx->amount,
                'method'   => $note['refund_method'],
            ]);
        });
    }

    private function notifyUser(
        PushNotificationService $svc,
        User $user,
        Transaction $tx,
        bool $isSuccess
    ): void {
        $title = $isSuccess ? 'Pembelian berhasil' : 'Pembelian gagal';
        $body  = $isSuccess
            ? 'Pembelian ' . $tx->name . ' berhasil diproses.'
            : 'Pembelian ' . $tx->name . ' gagal. Saldo dikembalikan.';

        try {
            $svc->sendToUser(
                $user->fresh(),
                $title,
                $body,
                'ppob',
                $isSuccess ? '#43A047' : '#E53935',
                [
                    'type'           => $isSuccess ? 'ppob_completed' : 'ppob_failed',
                    'transaction_id' => (string) $tx->id,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Loketbayar webhook: push failed', ['error' => $e->getMessage()]);
        }
    }
}
