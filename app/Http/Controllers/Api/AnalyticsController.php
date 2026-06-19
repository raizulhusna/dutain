<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'period' => 'sometimes|in:weekly,monthly,yearly',
        ]);

        $user = $request->user();
        $period = $request->get('period', 'monthly');

        $dateFrom = match ($period) {
            'weekly' => now()->subWeek(),
            'monthly' => now()->subMonth(),
            'yearly' => now()->subYear(),
        };

        $transactions = $user->transactions()
            ->where('created_at', '>=', $dateFrom)
            ->select(
                DB::raw('type'),
                DB::raw('SUM(amount) as total'),
                DB::raw('COUNT(*) as count'),
                DB::raw('DATE(created_at) as date')
            )
            ->groupBy('type', 'date')
            ->orderBy('date')
            ->get();

        $totalIncome = $transactions->where('type', 'income')->sum('total');
        $totalExpense = $transactions->where('type', 'expense')->sum('total');

        return response()->json([
            'period' => $period,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'balance' => $user->balance,
            'transactions' => $transactions,
        ]);
    }
}
