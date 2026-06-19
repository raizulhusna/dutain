<?php

namespace App\Livewire\Admin\Transactions;

use App\Livewire\Admin\DataTableComponent;
use App\Models\Transaction;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Illuminate\Support\Facades\Response;

#[Layout('admin.layouts.app', ['pageTitle' => 'Transaksi'])]
#[Title('Transaksi - Modipay Admin')]
class Index extends DataTableComponent
{
    #[Url]
    public string $type = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public string $paymentSource = '';

    public array $categories = [];

    public function mount(): void
    {
        $this->categories = Transaction::select('category')
            ->distinct()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->orderBy('category')
            ->pluck('category')
            ->toArray();

        // Default date range: current month
        if ($this->dateFrom === '' && $this->dateTo === '') {
            $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
            $this->dateTo   = now()->format('Y-m-d');
        }
    }

    public function updatedType(): void     { $this->resetPage(); }
    public function updatedCategory(): void { $this->resetPage(); }
    public function updatedStatus(): void   { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void   { $this->resetPage(); }
    public function updatedPaymentSource(): void { $this->resetPage(); }

    public function resetFilters(): void
    {
        $this->search        = '';
        $this->type          = '';
        $this->category      = '';
        $this->status        = '';
        $this->paymentSource = '';
        $this->dateFrom      = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo        = now()->format('Y-m-d');
        $this->resetPage();
    }

    private function baseQuery()
    {
        $query = Transaction::with('user');

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('order_id', 'like', "%{$s}%")
                    ->orWhere('customer_no', 'like', "%{$s}%")
                    ->orWhere('provider_ref', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }

        if ($this->type !== '')     { $query->where('type', $this->type); }
        if ($this->category !== '') { $query->where('category', $this->category); }
        if ($this->status !== '')   { $query->where('status', $this->status); }
        if ($this->paymentSource !== '') { $query->where('payment_source', $this->paymentSource); }
        if ($this->dateFrom !== '') { $query->whereDate('created_at', '>=', $this->dateFrom); }
        if ($this->dateTo !== '')   { $query->whereDate('created_at', '<=', $this->dateTo); }

        return $query;
    }

    /**
     * Extract modal price from transaction note JSON or product lookup.
     */
    public function getModalPrice(Transaction $tx): float
    {
        // Try to get from note JSON
        $note = json_decode($tx->note, true);
        if (is_array($note)) {
            // nominal = harga modal dari provider
            if (isset($note['nominal']) && (float) $note['nominal'] > 0) {
                return (float) $note['nominal'];
            }
            if (isset($note['total']) && (float) $note['total'] > 0) {
                return (float) $note['total'];
            }
        }

        // Fallback: try to find product price from DigiflazzProduct
        $orderPrefix = substr($tx->order_id ?? '', 0, 3);
        if ($orderPrefix === 'LB-') {
            // Loketbayar — modal is in note
            return 0;
        }

        // Try Digiflazz product lookup by name pattern
        $product = \App\Models\DigiflazzProduct::where('product_name', $tx->name)->first();
        if ($product) {
            return (float) ($product->price > 0 ? $product->price : $product->admin);
        }

        return 0;
    }

    public function downloadCsv()
    {
        $transactions = $this->baseQuery()->orderBy('created_at', 'desc')->limit(5000)->get();

        $csv = "ID,Waktu,User,Produk,Kategori,Tipe,Harga Modal,Harga Jual,Profit,Status,SN,Order ID\n";
        foreach ($transactions as $tx) {
            $modal  = $this->getModalPrice($tx);
            $jual   = (float) $tx->amount;
            $profit = $jual - $modal;
            $csv .= implode(',', [
                $tx->id,
                $tx->created_at->format('Y-m-d H:i:s'),
                '"' . ($tx->user->name ?? '-') . '"',
                '"' . str_replace('"', '""', $tx->name) . '"',
                '"' . ($tx->category ?? '-') . '"',
                $tx->type === 'income' ? 'Masuk' : 'Keluar',
                $modal,
                $jual,
                $profit,
                ucfirst($tx->status ?? '-'),
                '"' . ($tx->provider_ref ?? '-') . '"',
                '"' . ($tx->order_id ?? '-') . '"',
            ]) . "\n";
        }

        return Response::streamDownload(function () use ($csv) {
            echo $csv;
        }, 'transaksi_' . now()->format('Ymd_His') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function render()
    {
        $query = $this->baseQuery();

        // Summary counts (within current filters except status)
        $summaryQuery = Transaction::query();
        if ($this->search !== '') {
            $s = $this->search;
            $summaryQuery->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('order_id', 'like', "%{$s}%")
                    ->orWhere('customer_no', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }
        if ($this->type !== '')     { $summaryQuery->where('type', $this->type); }
        if ($this->category !== '') { $summaryQuery->where('category', $this->category); }
        if ($this->paymentSource !== '') { $summaryQuery->where('payment_source', $this->paymentSource); }
        if ($this->dateFrom !== '') { $summaryQuery->whereDate('created_at', '>=', $this->dateFrom); }
        if ($this->dateTo !== '')   { $summaryQuery->whereDate('created_at', '<=', $this->dateTo); }

        $countAll       = (clone $summaryQuery)->count();
        $countCompleted = (clone $summaryQuery)->where('status', 'completed')->count();
        $countPending   = (clone $summaryQuery)->where('status', 'pending')->count();
        $countRefund    = (clone $summaryQuery)->where('status', 'refund')->count();
        $countFailed    = (clone $summaryQuery)->where('status', 'failed')->count();

        return view('livewire.admin.transactions.index', [
            'transactions'   => $query->orderBy('created_at', 'desc')->paginate($this->perPage),
            'countAll'       => $countAll,
            'countCompleted' => $countCompleted,
            'countPending'   => $countPending,
            'countRefund'    => $countRefund,
            'countFailed'    => $countFailed,
        ]);
    }
}
