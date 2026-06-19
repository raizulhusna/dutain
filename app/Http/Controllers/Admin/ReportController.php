<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\QrisTransaction;
use App\Models\Topup;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Reports & Profit dashboard.
 *
 * Endpoints
 *   GET  admin/reports                 → main dashboard
 *   GET  admin/reports?export=csv      → download CSV summary of current filter
 */
class ReportController extends Controller
{
    /**
     * Allowed period presets. The dashboard supports a small list of presets
     * for quick filtering, plus optional `from` / `to` query string overrides
     * for ad-hoc analysis.
     */
    private const PRESETS = ['today', '7d', '30d', 'this_month', 'last_month', 'this_year', 'custom'];

    public function index(Request $request)
    {
        [$startDate, $endDate, $preset, $compareStart, $compareEnd] = $this->resolveRange($request);

        $current = $this->collectMetrics($startDate, $endDate);
        $previous = $this->collectMetrics($compareStart, $compareEnd);

        $trend = $this->buildTrendSeries($startDate, $endDate);
        $categoryBreakdown = $this->categoryBreakdown($startDate, $endDate);
        $topProducts = $this->topProducts($startDate, $endDate);
        $topUsers = $this->topUsers($startDate, $endDate);
        $paymentSourceBreakdown = $this->paymentSourceBreakdown($startDate, $endDate);
        $statusBreakdown = $this->statusBreakdown($startDate, $endDate);

        if ($request->get('export') === 'csv') {
            return $this->exportCsv(
                $startDate,
                $endDate,
                $current,
                $categoryBreakdown,
                $topProducts,
                $statusBreakdown
            );
        }

        return view('admin.reports.index', compact(
            'preset',
            'startDate',
            'endDate',
            'compareStart',
            'compareEnd',
            'current',
            'previous',
            'trend',
            'categoryBreakdown',
            'topProducts',
            'topUsers',
            'paymentSourceBreakdown',
            'statusBreakdown'
        ));
    }

    // ─────────────────────────────────────────────────────────────────────
    // Date range helpers
    // ─────────────────────────────────────────────────────────────────────

    private function resolveRange(Request $request): array
    {
        $preset = $request->get('preset', '30d');
        if (!in_array($preset, self::PRESETS, true)) {
            $preset = '30d';
        }

        $now = Carbon::now();
        switch ($preset) {
            case 'today':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case '7d':
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'this_month':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                break;
            case 'last_month':
                $start = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $end = $now->copy()->subMonthNoOverflow()->endOfMonth();
                break;
            case 'this_year':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                break;
            case 'custom':
                $start = $request->filled('from')
                    ? Carbon::parse($request->get('from'))->startOfDay()
                    : $now->copy()->subDays(29)->startOfDay();
                $end = $request->filled('to')
                    ? Carbon::parse($request->get('to'))->endOfDay()
                    : $now->copy()->endOfDay();
                if ($end->lessThan($start)) {
                    [$start, $end] = [$end, $start];
                }
                break;
            case '30d':
            default:
                $start = $now->copy()->subDays(29)->startOfDay();
                $end = $now->copy()->endOfDay();
        }

        // Compare window: same length, immediately preceding the current window.
        $lengthSeconds = max(1, $end->diffInSeconds($start));
        $compareEnd = $start->copy()->subSecond();
        $compareStart = $compareEnd->copy()->subSeconds($lengthSeconds);

        return [$start, $end, $preset, $compareStart, $compareEnd];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Metric collection
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Snapshot of platform metrics over the [$start, $end] window.
     */
    private function collectMetrics(Carbon $start, Carbon $end): array
    {
        // Top-up totals (only completed = real money in).
        $topup = Topup::whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->first();

        // Pending top-ups (not yet settled — money held by gateway).
        $topupPending = Topup::whereBetween('created_at', [$start, $end])
            ->where('status', 'pending')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->first();

        // All transactions (any category) in window.
        $allTx = Transaction::whereBetween('created_at', [$start, $end])
            ->selectRaw('COUNT(*) as count')
            ->first();

        $completedExpense = Transaction::whereBetween('created_at', [$start, $end])
            ->where('type', 'expense')
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->first();

        $completedIncome = Transaction::whereBetween('created_at', [$start, $end])
            ->where('type', 'income')
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->first();

        // Bank transfer fee revenue.
        $transferFee = BankTransfer::whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(fee),0) as fee, COALESCE(SUM(amount),0) as volume')
            ->first();

        // QRIS merchant volume.
        $qris = QrisTransaction::whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->first();

        // PPOB profit (selling - cost). We join on product_name fuzzy because
        // some legacy rows store the friendly name; not all products have a
        // matching catalog entry, so this is a best-effort estimate.
        $ppobProfit = Transaction::leftJoin('digiflazz_products', 'transactions.name', '=', 'digiflazz_products.product_name')
            ->whereBetween('transactions.created_at', [$start, $end])
            ->where('transactions.status', 'completed')
            ->where('transactions.type', 'expense')
            ->whereIn(DB::raw('LOWER(transactions.category)'), [
                'pulsa', 'data', 'paket data', 'token pln', 'pln', 'pln_postpaid',
                'e-wallet', 'ewallet', 'voucher_game', 'voucher game', 'game',
                'topup game', 'top up game',
            ])
            ->selectRaw('COALESCE(SUM(transactions.amount),0) as selling')
            ->selectRaw('COALESCE(SUM(digiflazz_products.price),0) as buying')
            ->selectRaw('COUNT(*) as count')
            ->first();

        $ppobMargin = max(0, ((float) $ppobProfit->selling) - ((float) $ppobProfit->buying));

        // Total profit estimate = ppob margin + bank transfer fee + QRIS service fee
        // (we don't track per-tx QRIS fee, so QRIS shown as volume only).
        $estimatedProfit = $ppobMargin + (float) $transferFee->fee;

        // Refunds (failed expense rows mean money returned).
        $refunds = Transaction::whereBetween('created_at', [$start, $end])
            ->where('type', 'expense')
            ->where('status', 'failed')
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->first();

        // Active users — distinct who did at least one transaction.
        $activeUsers = Transaction::whereBetween('created_at', [$start, $end])
            ->distinct('user_id')
            ->count('user_id');

        // New users.
        $newUsers = User::whereBetween('created_at', [$start, $end])
            ->where(function ($q) {
                $q->where('is_admin', false)->orWhereNull('is_admin');
            })
            ->count();

        // Currently outstanding balance (snapshot, not period-bounded).
        $outstandingBalance = (float) User::where(function ($q) {
            $q->where('is_admin', false)->orWhereNull('is_admin');
        })->sum('balance');

        // Success rate of expense transactions = completed / (completed + failed).
        $successRate = null;
        $totalExpenseAttempts = (int) $completedExpense->count + (int) $refunds->count;
        if ($totalExpenseAttempts > 0) {
            $successRate = round(((int) $completedExpense->count / $totalExpenseAttempts) * 100, 1);
        }

        return [
            'transactions_count' => (int) $allTx->count,
            'expense_count' => (int) $completedExpense->count,
            'expense_total' => (float) $completedExpense->total,
            'income_count' => (int) $completedIncome->count,
            'income_total' => (float) $completedIncome->total,
            'topup_count' => (int) $topup->count,
            'topup_total' => (float) $topup->total,
            'topup_pending_count' => (int) $topupPending->count,
            'topup_pending_total' => (float) $topupPending->total,
            'transfer_count' => (int) $transferFee->count,
            'transfer_volume' => (float) $transferFee->volume,
            'transfer_fee' => (float) $transferFee->fee,
            'qris_count' => (int) $qris->count,
            'qris_total' => (float) $qris->total,
            'ppob_count' => (int) $ppobProfit->count,
            'ppob_selling' => (float) $ppobProfit->selling,
            'ppob_buying' => (float) $ppobProfit->buying,
            'ppob_margin' => $ppobMargin,
            'estimated_profit' => $estimatedProfit,
            'refund_count' => (int) $refunds->count,
            'refund_total' => (float) $refunds->total,
            'active_users' => $activeUsers,
            'new_users' => $newUsers,
            'outstanding_balance' => $outstandingBalance,
            'success_rate' => $successRate,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // Charts & breakdowns
    // ─────────────────────────────────────────────────────────────────────

    private function buildTrendSeries(Carbon $start, Carbon $end): array
    {
        // Choose granularity based on window length.
        $days = max(1, (int) $start->diffInDays($end) + 1);
        if ($days <= 31) {
            $format = '%Y-%m-%d';
            $step = 'day';
        } elseif ($days <= 120) {
            $format = '%x-W%v'; // ISO week
            $step = 'week';
        } else {
            $format = '%Y-%m';
            $step = 'month';
        }

        $rows = Transaction::selectRaw("DATE_FORMAT(created_at, ?) as bucket, type, status, SUM(amount) as total, COUNT(*) as count", [$format])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('bucket', 'type', 'status')
            ->orderBy('bucket')
            ->get();

        $topupRows = Topup::selectRaw("DATE_FORMAT(created_at, ?) as bucket, status, SUM(amount) as total, COUNT(*) as count", [$format])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('bucket', 'status')
            ->orderBy('bucket')
            ->get();

        // Build label list.
        $labels = [];
        $cursor = $start->copy();
        while ($cursor->lessThanOrEqualTo($end)) {
            $key = match ($step) {
                'day' => $cursor->format('Y-m-d'),
                'week' => $cursor->isoFormat('GGGG-[W]WW'),
                default => $cursor->format('Y-m'),
            };
            $labels[$key] = true;
            match ($step) {
                'day' => $cursor->addDay(),
                'week' => $cursor->addWeek(),
                default => $cursor->addMonth(),
            };
        }
        $labels = array_keys($labels);

        $expense = array_fill_keys($labels, 0);
        $income = array_fill_keys($labels, 0);
        $topup = array_fill_keys($labels, 0);

        foreach ($rows as $r) {
            if (!isset($labels[array_search($r->bucket, $labels)])) {}
            if (!array_key_exists($r->bucket, $expense)) continue;
            if ($r->status !== 'completed') continue;
            if ($r->type === 'expense') $expense[$r->bucket] += (float) $r->total;
            if ($r->type === 'income') $income[$r->bucket] += (float) $r->total;
        }
        foreach ($topupRows as $r) {
            if (!array_key_exists($r->bucket, $topup)) continue;
            if ($r->status !== 'completed') continue;
            $topup[$r->bucket] += (float) $r->total;
        }

        // Friendly display labels.
        $displayLabels = array_map(function ($key) use ($step) {
            try {
                return match ($step) {
                    'day' => Carbon::createFromFormat('Y-m-d', $key)->locale('id')->translatedFormat('d M'),
                    'week' => 'W' . substr($key, -2) . ' ' . substr($key, 0, 4),
                    default => Carbon::createFromFormat('Y-m', $key)->locale('id')->translatedFormat('M Y'),
                };
            } catch (\Throwable $e) {
                return $key;
            }
        }, $labels);

        return [
            'labels' => $displayLabels,
            'expense' => array_values($expense),
            'income' => array_values($income),
            'topup' => array_values($topup),
            'step' => $step,
        ];
    }

    private function categoryBreakdown(Carbon $start, Carbon $end): array
    {
        return Transaction::whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->selectRaw('category, type, COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->groupBy('category', 'type')
            ->orderByDesc('total')
            ->limit(20)
            ->get()
            ->toArray();
    }

    private function topProducts(Carbon $start, Carbon $end): array
    {
        return Transaction::whereBetween('created_at', [$start, $end])
            ->where('type', 'expense')
            ->where('status', 'completed')
            ->selectRaw('name, category, COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->groupBy('name', 'category')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->toArray();
    }

    private function topUsers(Carbon $start, Carbon $end): array
    {
        return Transaction::join('users', 'users.id', '=', 'transactions.user_id')
            ->whereBetween('transactions.created_at', [$start, $end])
            ->where('transactions.status', 'completed')
            ->where('transactions.type', 'expense')
            ->where(function ($q) {
                $q->where('users.is_admin', false)->orWhereNull('users.is_admin');
            })
            ->selectRaw('users.id, users.name, users.phone, COUNT(*) as count, COALESCE(SUM(transactions.amount),0) as total')
            ->groupBy('users.id', 'users.name', 'users.phone')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->toArray();
    }

    private function paymentSourceBreakdown(Carbon $start, Carbon $end): array
    {
        return Transaction::whereBetween('created_at', [$start, $end])
            ->where('status', 'completed')
            ->where('type', 'expense')
            ->selectRaw("COALESCE(NULLIF(payment_source,''),'saldo') as source, COUNT(*) as count, COALESCE(SUM(amount),0) as total")
            ->groupBy('source')
            ->get()
            ->toArray();
    }

    private function statusBreakdown(Carbon $start, Carbon $end): array
    {
        return Transaction::whereBetween('created_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(amount),0) as total')
            ->groupBy('status')
            ->orderByDesc('count')
            ->get()
            ->toArray();
    }

    // ─────────────────────────────────────────────────────────────────────
    // CSV export
    // ─────────────────────────────────────────────────────────────────────

    private function exportCsv(
        Carbon $start,
        Carbon $end,
        array $current,
        array $categoryBreakdown,
        array $topProducts,
        array $statusBreakdown
    ): StreamedResponse {
        $filename = sprintf(
            'modipay-report-%s-to-%s.csv',
            $start->format('Ymd'),
            $end->format('Ymd')
        );

        return response()->streamDownload(function () use (
            $start,
            $end,
            $current,
            $categoryBreakdown,
            $topProducts,
            $statusBreakdown
        ) {
            $out = fopen('php://output', 'w');
            // BOM for Excel utf-8 friendliness.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['ModiPay Report']);
            fputcsv($out, ['Periode', $start->toDateTimeString(), 'sampai', $end->toDateTimeString()]);
            fputcsv($out, ['Generated at', now()->toDateTimeString()]);
            fputcsv($out, []);

            fputcsv($out, ['== Ringkasan KPI ==']);
            fputcsv($out, ['Metric', 'Nilai']);
            fputcsv($out, ['Total Transaksi', $current['transactions_count']]);
            fputcsv($out, ['Total Deposit / Top-up (IDR)', $current['topup_total']]);
            fputcsv($out, ['Top-up Pending (IDR)', $current['topup_pending_total']]);
            fputcsv($out, ['Total Pengeluaran User (IDR)', $current['expense_total']]);
            fputcsv($out, ['Estimasi Profit (IDR)', $current['estimated_profit']]);
            fputcsv($out, ['Margin PPOB (IDR)', $current['ppob_margin']]);
            fputcsv($out, ['Fee Transfer Bank (IDR)', $current['transfer_fee']]);
            fputcsv($out, ['Volume QRIS (IDR)', $current['qris_total']]);
            fputcsv($out, ['Total Refund (IDR)', $current['refund_total']]);
            fputcsv($out, ['User Aktif', $current['active_users']]);
            fputcsv($out, ['User Baru', $current['new_users']]);
            fputcsv($out, ['Saldo Beredar (Snapshot)', $current['outstanding_balance']]);
            fputcsv($out, ['Success Rate (%)', $current['success_rate']]);
            fputcsv($out, []);

            fputcsv($out, ['== Breakdown Kategori ==']);
            fputcsv($out, ['Kategori', 'Tipe', 'Jumlah Transaksi', 'Total (IDR)']);
            foreach ($categoryBreakdown as $row) {
                fputcsv($out, [
                    $row['category'] ?? '-',
                    $row['type'] ?? '-',
                    $row['count'] ?? 0,
                    $row['total'] ?? 0,
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['== Top 10 Produk ==']);
            fputcsv($out, ['Nama Produk', 'Kategori', 'Jumlah', 'Total (IDR)']);
            foreach ($topProducts as $row) {
                fputcsv($out, [
                    $row['name'] ?? '-',
                    $row['category'] ?? '-',
                    $row['count'] ?? 0,
                    $row['total'] ?? 0,
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['== Status Transaksi ==']);
            fputcsv($out, ['Status', 'Jumlah', 'Total (IDR)']);
            foreach ($statusBreakdown as $row) {
                fputcsv($out, [
                    $row['status'] ?? '-',
                    $row['count'] ?? 0,
                    $row['total'] ?? 0,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
