<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Topup;
use App\Models\Transaction;
use App\Services\OnixPayzService;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Topup is QRIS-only via OnixPayz.
 *
 * Flow:
 *   POST   /api/topups               → create QRIS payment, return qris_string
 *   GET    /api/topups/{id}/status   → polling fallback (webhook is the primary path)
 *   POST   /api/topups/check-pending → batch reconcile (called when app resumes)
 *   GET    /api/topups               → list user's topups
 *   GET    /api/topups/{id}          → topup detail
 */
class TopupController extends Controller
{
    public function __construct(private OnixPayzService $onixPayz)
    {
    }

    /**
     * POST /topups — create a QRIS topup via OnixPayz.
     */
    public function store(Request $request)
    {
        $request->validate([
            'amount' => 'required|integer|min:10000',
        ]);

        $user = $request->user();
        $amount = (int) $request->amount;
        $externalId = 'TOPUP-' . Str::upper(Str::random(12));
        $expiresInMinutes = 30;

        try {
            $payment = $this->onixPayz->createQrisPayment([
                'amount' => $amount,
                'external_id' => $externalId,
                'description' => 'Top up saldo ModiPay',
                'customer_name' => $user->name,
                'customer_email' => $user->email ?? null,
                'customer_phone' => $user->phone ?? null,
                'expires_in' => $expiresInMinutes,
            ]);
        } catch (\Throwable $e) {
            Log::error('OnixPayz topup createQrisPayment failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membuat pembayaran. Coba lagi.',
            ], 500);
        }

        $qrisString = $payment['qris_string'] ?? $payment['qr_string'] ?? null;
        $paymentUrl = $payment['payment_url'] ?? null;
        $providerId = $payment['id'] ?? $payment['reference_id'] ?? null;
        $expiresAt = isset($payment['expires_at'])
            ? Carbon::parse($payment['expires_at'])
            : now()->addMinutes($expiresInMinutes);

        $topup = Topup::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'type' => 'qris',
            'payment_method' => 'QRIS_ONIXPAYZ',
            'status' => 'pending',
            'reference_id' => $externalId,
            'onixpayz_id' => $providerId,
            'qris_string' => $qrisString,
            'payment_url' => $paymentUrl,
            'expires_at' => $expiresAt,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'QRIS berhasil dibuat',
            'data' => [
                'topup_id' => $topup->id,
                'reference_id' => $externalId,
                'amount' => $amount,
                'qris_string' => $qrisString,
                'payment_url' => $paymentUrl,
                'expires_at' => $expiresAt->toIso8601String(),
                "expires_in_seconds" => (int) max(0, $expiresAt->diffInSeconds(now(), false) * -1),
            ],
        ]);
    }

    /**
     * GET /topups/{id}/status — light-weight polling endpoint.
     */
    public function status(Request $request, $id)
    {
        $topup = Topup::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        // If still pending, give the provider a chance to settle via direct lookup.
        if ($topup->status === 'pending' && $topup->onixpayz_id) {
            try {
                $remote = $this->onixPayz->getPayment($topup->onixpayz_id);
                $remoteStatus = strtolower((string) ($remote['status'] ?? ''));

                if ($remoteStatus === 'completed') {
                    $this->markCompleted($topup);
                } elseif (in_array($remoteStatus, ['failed', 'cancelled'], true)) {
                    $topup->update(['status' => 'failed']);
                } elseif ($remoteStatus === 'expired') {
                    $topup->update(['status' => 'expired']);
                }
            } catch (\Throwable $e) {
                Log::debug('OnixPayz status lookup failed', [
                    'topup_id' => $topup->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $topup->refresh();

        $statusUpper = match ($topup->status) {
            'completed' => 'PAID',
            'expired' => 'EXPIRED',
            'failed' => 'FAILED',
            default => 'PENDING',
        };

        return response()->json([
            'status' => 'success',
            'trx_status' => $statusUpper,
            'amount' => $topup->amount,
            'paid_at' => $topup->paid_at?->toIso8601String(),
        ]);
    }

    /**
     * GET /topups — list user's topups (most recent first).
     */
    public function index(Request $request)
    {
        return response()->json(
            Topup::where('user_id', $request->user()->id)
                ->latest()
                ->paginate(25)
        );
    }

    /**
     * GET /topups/{id} — fetch a single topup detail.
     */
    public function show(Request $request, $id)
    {
        $topup = Topup::where('user_id', $request->user()->id)->findOrFail($id);
        return response()->json(['topup' => $topup]);
    }

    /**
     * POST /topups/check-pending — reconcile pending topups; called on app resume.
     */
    public function checkPending(Request $request, PushNotificationService $pushNotificationService)
    {
        $user = $request->user();
        $pending = Topup::where('user_id', $user->id)
            ->where('status', 'pending')
            ->get();

        $completed = 0;
        $expired = 0;

        foreach ($pending as $topup) {
            if ($topup->expires_at && Carbon::parse($topup->expires_at)->isPast()) {
                $topup->update(['status' => 'expired']);
                $expired++;
                continue;
            }

            if (!$topup->onixpayz_id) {
                continue;
            }

            try {
                $remote = $this->onixPayz->getPayment($topup->onixpayz_id);
                $remoteStatus = strtolower((string) ($remote['status'] ?? ''));

                if ($remoteStatus === 'completed') {
                    $this->markCompleted($topup, $pushNotificationService);
                    $completed++;
                } elseif (in_array($remoteStatus, ['failed', 'cancelled'], true)) {
                    $topup->update(['status' => 'failed']);
                } elseif ($remoteStatus === 'expired') {
                    $topup->update(['status' => 'expired']);
                    $expired++;
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to check topup status via OnixPayz', [
                    'topup_id' => $topup->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'message' => "Checked {$pending->count()} pending topups. {$completed} completed, {$expired} expired.",
            'completed' => $completed,
            'expired' => $expired,
        ]);
    }

    /**
     * Apply the side effects of a successful topup (idempotent).
     * Used both by polling-driven completion and the webhook handler.
     */
    private function markCompleted(Topup $topup, ?PushNotificationService $push = null): void
    {
        if ($topup->status === 'completed') {
            return;
        }

        DB::transaction(function () use ($topup) {
            $topup->update(['status' => 'completed', 'paid_at' => now()]);

            $user = $topup->user;
            $user->increment('balance', $topup->amount);
            $user->increment('total_topup', $topup->amount);
            $user->fresh()->recalculateLevel();

            Transaction::create([
                'user_id' => $user->id,
                'name' => 'Top Up via QRIS',
                'description' => 'Top Up saldo via QRIS OnixPayz',
                'amount' => $topup->amount,
                'type' => 'income',
                'category' => 'topup',
                'order_id' => $topup->reference_id,
                'status' => 'completed',
            ]);
        });

        if ($push) {
            $user = $topup->user->fresh();
            $push->sendToUser(
                $user,
                'Top up berhasil',
                'Saldo Anda bertambah Rp ' . number_format((float) $topup->amount, 0, ',', '.'),
                'topup',
                '#1E88E5',
                ['type' => 'topup', 'amount' => (string) $topup->amount]
            );
        }
    }
}
