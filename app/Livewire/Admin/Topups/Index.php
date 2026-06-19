<?php

namespace App\Livewire\Admin\Topups;

use App\Livewire\Admin\DataTableComponent;
use App\Models\Topup;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout('admin.layouts.app', ['pageTitle' => 'Top Up'])]
#[Title('Top Up - Modipay Admin')]
class Index extends DataTableComponent
{
    #[Url]
    public string $status = '';

    #[Url]
    public string $method = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public function updatedStatus(): void   { $this->resetPage(); }
    public function updatedMethod(): void   { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void   { $this->resetPage(); }

    public function render()
    {
        $query = Topup::with('user');

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('reference_id', 'like', "%{$s}%")
                  ->orWhere('payment_method', 'like', "%{$s}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }

        if ($this->status !== '') { $query->where('status', $this->status); }
        if ($this->method !== '') { $query->where('payment_method', $this->method); }
        if ($this->dateFrom !== '') { $query->whereDate('created_at', '>=', $this->dateFrom); }
        if ($this->dateTo !== '')   { $query->whereDate('created_at', '<=', $this->dateTo); }

        return view('livewire.admin.topups.index', [
            'topups' => $query->orderBy('created_at', 'desc')->paginate($this->perPage),
        ]);
    }
}
