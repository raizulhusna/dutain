<?php

namespace App\Livewire\Admin\QrisTransactions;

use App\Livewire\Admin\DataTableComponent;
use App\Models\QrisTransaction;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout('admin.layouts.app', ['pageTitle' => 'Transaksi QRIS'])]
#[Title('Transaksi QRIS - Modipay Admin')]
class Index extends DataTableComponent
{
    #[Url]
    public string $status = '';

    public function updatedStatus(): void { $this->resetPage(); }

    public function render()
    {
        $query = QrisTransaction::with(['merchant', 'payer']);

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('reference_id', 'like', "%{$s}%")
                  ->orWhere('payer_name', 'like', "%{$s}%")
                  ->orWhere('note', 'like', "%{$s}%");
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        return view('livewire.admin.qris-transactions.index', [
            'transactions' => $query->orderBy('created_at', 'desc')->paginate($this->perPage),
        ]);
    }
}
