<?php

namespace App\Livewire\Admin;

use App\Models\QrisMerchant;
use App\Models\Topup;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layouts.app', ['pageTitle' => 'Dashboard'])]
#[Title('Dashboard - Modipay Admin')]
class Dashboard extends Component
{
    public int $totalUsers = 0;
    public int $totalTransactionsToday = 0;
    public float $revenueToday = 0;
    public float $revenueMonth = 0;
    public float $totalTopupsMonth = 0;
    public int $pendingKyc = 0;
    public int $pendingQris = 0;
    public float $totalBalance = 0;
    public float $totalQrisBalance = 0;
    public array $chartData = [];
    public array $recentTransactions = [];
    public array $levelDistribution = [];
    public array $topCategories = [];

    public bool $isRefreshing = false;

    public function mount(): void
    {
        $this->load();
    }

    public function refresh(): void
    {
        $this->isRefreshing = true;
        $this->load();
        $this->isRefreshing = false;
        $this->dispatch('chartsRefreshed',
            chartData: $this->chartData,
            levelDistribution: $this->levelDistribution,
        );
    }

    private function load(): void
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        $this->totalUsers = User::count();
        $this->totalTransactionsToday = Transaction::whereDate('created_at', $today)->count();
        $this->revenueToday = (float) Transaction::whereDate('created_at', $today)->where('type', 'income')->sum('amount');
        $this->revenueMonth = (float) Transaction::where('created_at', '>=', $thisMonth)->where('type', 'income')->sum('amount');
        $this->totalTopupsMonth = (float) Topup::where('created_at', '>=', $thisMonth)->where('status', 'completed')->sum('amount');
        $this->pendingKyc = User::where('kyc_status', 'pending')->count();
        $this->pendingQris = QrisMerchant::where('status', 'pending')->count();
        $this->totalBalance = (float) User::sum('balance');
        $this->totalQrisBalance = (float) User::sum('qris_balance');

        $this->chartData = Transaction::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(CASE WHEN type = "income" THEN amount ELSE 0 END) as income'),
                DB::raw('SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as expense'),
            )
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get()
            ->map(fn ($d) => [
                'date'    => $d->date,
                'income'  => (float) $d->income,
                'expense' => (float) $d->expense,
            ])
            ->toArray();

        $this->recentTransactions = Transaction::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn ($tx) => [
                'user_name'  => $tx->user->name ?? '-',
                'name'       => Str::limit($tx->name ?? '', 30),
                'type'       => $tx->type,
                'amount'     => (float) $tx->amount,
                'created_at' => $tx->created_at->diffForHumans(),
            ])
            ->toArray();

        $this->levelDistribution = User::select('level', DB::raw('COUNT(*) as count'))
            ->groupBy('level')
            ->pluck('count', 'level')
            ->toArray();

        $this->topCategories = Transaction::select('category', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->groupBy('category')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'category' => $c->category,
                'count'    => $c->count,
                'total'    => (float) $c->total,
            ])
            ->toArray();
    }

    public function render()
    {
        return view('livewire.admin.dashboard');
    }
}
