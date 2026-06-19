<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QrisTransaction;
use App\Models\Topup;
use App\Models\Transaction;
use App\Services\OnixPayzService;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OnixPayzWebhookController extends Controller
{
    public function __construct(
        private OnixPayzService $onixPayzService,
        private PushNotificationService $pushNotificationService,
    ) {
    }

    public function handle(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('X-NexPay-Signature', '');

        // Skip signature verification in local environment
        if (app()->environment('local')) {
            Log::info('OnixPayz webhook: skipping signature verification (local)');
        } elseif (!$this->onixPayzService->verifySignature($payload, $signature)) {
            Log::warning('OnixPayz webhook: invalid signature', [
                'received' => $signature,
            ]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $event = $request->input('event');
        $data = $request->input('data', []);
        // OnixPayz mengirim:
        //   - data.reference_id  = transaction_id mereka (TXN...)
        //   - data.external_id   = reference_id yang kita kirim saat create payment
        //                          (= Topup.reference_id atau QrisTransaction.reference_id)
        // Cocokkan dengan external_id terlebih dahulu, fallback ke reference_id.
        $externalId  = $data['external_id'] ?? null;
        $referenceId = $data['reference_id'] ?? null;
        $matchKey    = $externalId ?: $referenceId;

        Log::info('OnixPayz webhook received', [
            'event'        => $event,
            'external_id'  => $externalId,
            'reference_id' => $referenceId,
        ]);

        // Route to QRIS merchant handler - check by reference_id atau onixpayz_id
        if ($matchKey) {
            $qrisTx = QrisTransaction::where('reference_id', $matchKey)
                ->orWhere('onixpayz_id', $referenceId)
                ->first();
            if ($qrisTx) {
                return $this->handleQrisMerchant($event, $qrisTx);
            }
        }

        $topup = Topup::where('reference_id', $matchKey)->first();

        if (!$topup) {
            Log::warning('OnixPayz webhook: topup not found', [
                'external_id'  => $externalId,
                'reference_id' => $referenceId,
            ]);
            return response()->json(['message' => 'Not found'], 404);
        }

        if ($topup->status !== 'pending') {
            return response()->json(['message' => 'Already processed']);
        }

        match ($event) {
            'payment.success' => $this->handleSuccess($topup),
            'payment.failed' => $this->handleFailed($topup),
            'payment.expired' => $this->handleExpired($topup),
            default => Log::info('OnixPayz webhook: unhandled event', ['event' => $event]),
        };

        return response()->json(['message' => 'OK']);
    }

    private function handleSuccess(Topup $topup): void
    {
        $topup->update(['status' => 'completed']);

        $user = $topup->user;
        $user->increment('balance', $topup->amount);
        $user->increment('total_topup', $topup->amount);
        $user->fresh()->recalculateLevel();

        Transaction::create([
            'user_id' => $user->id,
            'name' => 'Top Up via QRIS',
            'amount' => $topup->amount,
            'type' => 'income',
            'category' => 'topup',
            'order_id' => $topup->reference_id,
        ]);

        $this->pushNotificationService->sendToUser(
            $user->fresh(),
            'Top up berhasil',
            'Saldo Anda bertambah Rp ' . number_format((float) $topup->amount, 0, ',', '.'),
            'topup',
            '#1E88E5',
            [
                'type' => 'topup',
                'amount' => (string) $topup->amount,
            ]
        );

        Log::info('OnixPayz topup completed', ['topup_id' => $topup->id, 'user_id' => $user->id]);
    }

    private function handleFailed(Topup $topup): void
    {
        $topup->update(['status' => 'failed']);

        $this->pushNotificationService->sendToUser(
            $topup->user,
            'Top up gagal',
            'Top up Rp ' . number_format((float) $topup->amount, 0, ',', '.') . ' gagal diproses',
            'topup',
            '#E53935',
            ['type' => 'topup_failed'],
        );
    }

    private function handleExpired(Topup $topup): void
    {
        $topup->update(['status' => 'expired']);
    }

    // ── QRIS Merchant Handlers ──

    private function handleQrisMerchant(string $event, QrisTransaction $qrisTx)
    {
        if ($qrisTx->status !== 'pending') {
            return response()->json(['message' => 'Already processed']);
        }

        match ($event) {
            'payment.success' => $this->handleQrisSuccess($qrisTx),
            'payment.failed' => $qrisTx->update(['status' => 'failed']),
            'payment.expired' => $qrisTx->update(['status' => 'expired']),
            default => Log::info('OnixPayz QRIS webhook: unhandled event', ['event' => $event]),
        };

        return response()->json(['message' => 'OK']);
    }

    private function handleQrisSuccess(QrisTransaction $qrisTx): void
    {
        $qrisTx->update([
            'status' => 'completed',
            'paid_at' => now(),
        ]);

        $merchant = $qrisTx->merchant;
        $merchant->increment('qris_balance', $qrisTx->amount);

        // Record transaction for the merchant
        Transaction::create([
            'user_id' => $merchant->id,
            'name' => 'Pembayaran QRIS Diterima',
            'description' => 'Pembayaran dari ' . ($qrisTx->payer_name ?? 'pelanggan') . ' — Ref: ' . $qrisTx->reference_id,
            'amount' => $qrisTx->amount,
            'type' => 'income',
            'category' => 'qris_payment',
            'order_id' => $qrisTx->reference_id,
            'status' => 'completed',
        ]);

        $this->pushNotificationService->sendToUser(
            $merchant->fresh(),
            'Pembayaran QRIS diterima',
            'Rp ' . number_format((float) $qrisTx->amount, 0, ',', '.') . ' dari ' . ($qrisTx->payer_name ?? 'pelanggan'),
            'qris',
            '#43A047',
            [
                'type' => 'qris_payment',
                'amount' => (string) $qrisTx->amount,
                'reference_id' => $qrisTx->reference_id,
            ],
        );

        Log::info('QRIS merchant payment completed', [
            'qris_tx_id' => $qrisTx->id,
            'merchant_user_id' => $merchant->id,
            'amount' => $qrisTx->amount,
        ]);
    }

    /**
     * Endpoint verifikasi GET untuk dashboard webhook OnixPayz.
     * Beberapa provider mengirim GET request awal untuk validasi URL
     * sebelum mulai POST event. Return 200 supaya tidak 405.
     */
    public function verify()
    {
        return response()->json([
            'status' => 'ok',
            'message' => 'OnixPayz webhook endpoint is active',
        ]);
    }
}
