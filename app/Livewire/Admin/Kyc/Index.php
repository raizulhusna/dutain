<?php

namespace App\Livewire\Admin\Kyc;

use App\Livewire\Admin\DataTableComponent;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout('admin.layouts.app', ['pageTitle' => 'Verifikasi KYC'])]
#[Title('Verifikasi KYC - Modipay Admin')]
class Index extends DataTableComponent
{
    #[Url]
    public string $status = 'pending';

    public function updatedStatus(): void { $this->resetPage(); }

    public function render()
    {
        $query = User::query()->whereNotNull('kyc_status');

        if ($this->status !== 'all') {
            $query->where('kyc_status', $this->status);
        }

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        return view('livewire.admin.kyc.index', [
            'users' => $query->orderBy('updated_at', 'desc')->paginate($this->perPage),
        ]);
    }
}
