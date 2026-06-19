<?php

namespace App\Livewire\Admin\Qris;

use App\Livewire\Admin\DataTableComponent;
use App\Models\QrisMerchant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout('admin.layouts.app', ['pageTitle' => 'Verifikasi QRIS'])]
#[Title('Verifikasi QRIS - Modipay Admin')]
class Index extends DataTableComponent
{
    #[Url]
    public string $status = 'pending';

    public function updatedStatus(): void { $this->resetPage(); }

    public function render()
    {
        $query = QrisMerchant::with('user');

        if ($this->status !== 'all') {
            $query->where('status', $this->status);
        }

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('business_name', 'like', "%{$s}%")
                  ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }

        return view('livewire.admin.qris.index', [
            'merchants' => $query->orderBy('created_at', 'desc')->paginate($this->perPage),
        ]);
    }
}
