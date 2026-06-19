<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    /**
     * Categories (case-insensitive, partial match) that move user balance
     * and can be overridden by admin. Topups are intentionally excluded —
     * incoming balance is governed by the payment gateway webhook.
     */
    private const OVERRIDE_CATEGORY_KEYWORDS = [
        'pulsa',
        'data',
        'pln',
        'token',
        'bpjs',
        'pdam',
        'tv',
        'internet',
        'multifinance',
        'ewallet',
        'e-wallet',
        'voucher',
        'game',
        'transfer',
        'withdrawal',
        'limit',
    ];

    private function isOverridable(Transaction $transaction): bool
    {
        if ($transaction->type !== 'expense') {
            return false;
        }
        $cat = strtolower((string) $transaction->category);
        if ($cat === '') {
            return false;
        }
        foreach (self::OVERRIDE_CATEGORY_KEYWORDS as $keyword) {
            if (str_contains($cat, $keyword)) {
                return true;
            }
        }
        return false;
    }

    public function index(Request $request)
    {
        $query = Transaction::with('user');

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('order_id', 'like', "%{$search}%")
                  ->orWhere('customer_no', 'like', "%{$search}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }

        if ($category = $request->get('category')) {
            $query->where('category', $category);
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($dateFrom = $request->get('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->get('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $transactions = $query->orderBy('created_at', 'desc')->paginate(50);
        $categories = Transaction::select('category')->distinct()->whereNotNull('category')->pluck('category');

        return view('admin.transactions.index', compact('transactions', 'categories'));
    }

    public function show(Transaction $transaction)
    {
        $transaction->load('user');

        return view('admin.transactions.show', compact('transaction'));
    }

    public function approveWithdrawal(Transaction $transaction)
    {
        if ($transaction->category !== 'withdrawal' || $transaction->status !== 'pending') {
            return back()->with('error', 'Transaksi bukan penarikan pending.');
        }

        if (!$transaction->user) {
            return back()->with('error', 'User transaksi tidak ditemukan.');
        }

        if ((float) $transaction->user->balance < (float) $transaction->amount) {
            $transaction->update(['status' => 'failed']);
            return back()->with('error', 'Saldo user tidak mencukupi. Transaksi ditandai gagal.');
        }

        DB::transaction(function () use ($transaction) {
            $transaction->user->decrement('balance', (float) $transaction->amount);
            $transaction->update(['status' => 'completed']);
        });

        return back()->with('success', 'Penarikan berhasil disetujui.');
    }

    public function rejectWithdrawal(Transaction $transaction)
    {
        if ($transaction->category !== 'withdrawal' || $transaction->status !== 'pending') {
            return back()->with('error', 'Transaksi bukan penarikan pending.');
        }

        $transaction->update(['status' => 'failed']);

        return back()->with('success', 'Penarikan berhasil ditolak.');
    }

    /**
     * Manually set transaction status from the admin panel.
     *
     * Behavior (idempotent):
     *   completed → debit user balance if not already debited
     *   failed    → refund user balance if not already refunded
     *
     * The flag tracking who debited/refunded what is stored under
     * `note.admin_balance_state` so the same admin click cannot apply twice.
     */
    public function updateStatus(
        Request $request,
        Transaction $transaction,
        PushNotificationService $pushNotificationService
    ) {
        $request->validate([
            'status' => 'required|in:pending,completed,failed',
            'reason' => 'nullable|string|max:255',
        ]);

        $newStatus = $request->status;

        if (!$this->isOverridable($transaction)) {
            return back()->with('error', 'Transaksi ini tidak dapat di-override (hanya pengeluaran PPOB/transfer/withdrawal).');
        }

        if (!$transaction->user) {
            return back()->with('error', 'User transaksi tidak ditemukan.');
        }

        $oldStatus = $transaction->status;
        if ($oldStatus === $newStatus) {
            return back()->with('error', 'Status transaksi sudah ' . $newStatus . '.');
        }

        $note = $this->decodeNote($transaction);
        $balanceState = $note['admin_balance_state'] ?? 'unknown'; // unknown | debited | refunded
        $admin = $request->user();
        $balanceMutation = null;

        DB::transaction(function () use (
            $transaction,
            $newStatus,
            &$balanceState,
            &$balanceMutation,
        ) {
            $user = $transaction->user;
            $amount = (float) $transaction->amount;

            // Decide what to do with the balance based on the transition.
            if ($newStatus === 'completed') {
                // Need to make sure money is deducted.
                if ($balanceState !== 'debited') {
                    $user->decrement('balance', $amount);
                    $balanceState = 'debited';
                    $balanceMutation = 'debit';
                }
            } elseif ($newStatus === 'failed') {
                // Need to make sure money is back in user's wallet.
                if ($balanceState === 'debited') {
                    $user->increment('balance', $amount);
                    $balanceState = 'refunded';
                    $balanceMutation = 'refund';
                } elseif ($balanceState === 'unknown') {
                    // We don't know whether money was already deducted by the
                    // original purchase flow. Conservatively assume yes for
                    // expense transactions that were previously pending or
                    // completed, so the user gets their money back.
                    $user->increment('balance', $amount);
                    $balanceState = 'refunded';
                    $balanceMutation = 'refund';
                }
            }

            $transaction->update(['status' => $newStatus]);
        });

        // Persist audit info inside the JSON `note` column.
        $log = $note['admin_status_log'] ?? [];
        $log[] = [
            'admin_id' => $admin->id ?? null,
            'admin_name' => $admin->name ?? null,
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'balance_mutation' => $balanceMutation,
            'reason' => $request->input('reason'),
            'at' => Carbon::now()->toIso8601String(),
        ];
        $note['admin_status_log'] = $log;
        $note['admin_balance_state'] = $balanceState;
        $transaction->update(['note' => json_encode($note)]);

        // Push notification to user, only on noticeable transitions.
        if ($balanceMutation && $transaction->user) {
            $amountFmt = 'Rp ' . number_format((float) $transaction->amount, 0, ',', '.');
            $title = $balanceMutation === 'refund' ? 'Saldo Dikembalikan' : 'Transaksi Berhasil';
            $body = $balanceMutation === 'refund'
                ? "Transaksi {$transaction->order_id} dibatalkan. Saldo {$amountFmt} dikembalikan."
                : "Transaksi {$transaction->order_id} berhasil. Saldo terpotong {$amountFmt}.";

            try {
                $pushNotificationService->sendToUser(
                    $transaction->user->fresh(),
                    $title,
                    $body,
                    $balanceMutation === 'refund' ? 'refund' : 'topup',
                    $balanceMutation === 'refund' ? '#16a34a' : '#1E88E5',
                    [
                        'type' => 'admin_status_update',
                        'order_id' => (string) $transaction->order_id,
                        'status' => $newStatus,
                    ],
                );
            } catch (\Throwable $e) {
                // Push failure should not block the status update.
            }
        }

        $msg = "Status transaksi diubah menjadi {$newStatus}";
        if ($balanceMutation === 'debit') {
            $msg .= '. Saldo user dipotong.';
        } elseif ($balanceMutation === 'refund') {
            $msg .= '. Saldo user dikembalikan.';
        } else {
            $msg .= '. Saldo tidak berubah (sudah konsisten).';
        }

        return back()->with('success', $msg);
    }

    private function decodeNote(Transaction $transaction): array
    {
        if (!is_string($transaction->note) || $transaction->note === '') {
            return [];
        }
        try {
            $decoded = json_decode($transaction->note, true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
