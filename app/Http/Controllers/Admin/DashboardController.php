<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\DigiflazzProduct;
use App\Models\QrisMerchant;
use App\Models\QrisTransaction;
use App\Models\Topup;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        // Stats
        $totalUsers = User::count();
        $newUsersToday = User::whereDate('created_at', $today)->count();
        $totalTransactionsToday = Transaction::whereDate('created_at', $today)->count();
        $revenueToday = Transaction::whereDate('created_at', $today)
            ->where('type', 'income')
            ->sum('amount');
        $revenueMonth = Transaction::where('created_at', '>=', $thisMonth)
            ->where('type', 'income')
            ->sum('amount');
        $totalTopupsMonth = Topup::where('created_at', '>=', $thisMonth)
            ->where('status', 'completed')
            ->sum('amount');
        $pendingKyc = User::where('kyc_status', 'pending')->count();
        $pendingQris = QrisMerchant::where('status', 'pending')->count();
        $totalBalance = User::sum('balance');
        $totalQrisBalance = User::sum('qris_balance');

        // Transaction chart - last 30 days
        $chartData = Transaction::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(CASE WHEN type = "income" THEN amount ELSE 0 END) as income'),
                DB::raw('SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as expense'),
                DB::raw('COUNT(*) as count')
            )
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        // Recent transactions
        $recentTransactions = Transaction::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // User level distribution
        $levelDistribution = User::select('level', DB::raw('COUNT(*) as count'))
            ->groupBy('level')
            ->pluck('count', 'level');

        // Top categories
        $topCategories = Transaction::select('category', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->groupBy('category')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', compact(
            'totalUsers', 'newUsersToday', 'totalTransactionsToday',
            'revenueToday', 'revenueMonth', 'totalTopupsMonth',
            'pendingKyc', 'pendingQris', 'totalBalance', 'totalQrisBalance',
            'chartData', 'recentTransactions', 'levelDistribution', 'topCategories'
        ));
    }
}
