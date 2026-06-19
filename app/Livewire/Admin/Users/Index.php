<?php

namespace App\Livewire\Admin\Users;

use App\Livewire\Admin\DataTableComponent;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout('admin.layouts.app', ['pageTitle' => 'Pengguna'])]
#[Title('Pengguna - Modipay Admin')]
class Index extends DataTableComponent
{
    #[Url]
    public string $level = '';

    #[Url]
    public string $kyc = '';

    public function updatedLevel(): void { $this->resetPage(); }
    public function updatedKyc(): void   { $this->resetPage(); }

    public function render()
    {
        $query = User::query()->where(function ($q) {
            $q->where('is_admin', false)->orWhereNull('is_admin');
        });

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            });
        }

        if ($this->level !== '') {
            $query->where('level', $this->level);
        }

        if ($this->kyc === 'verified') {
            $query->where('kyc_verified', true);
        } elseif ($this->kyc === 'unverified') {
            $query->where(function ($q) {
                $q->where('kyc_verified', false)->orWhereNull('kyc_verified');
            });
        }

        return view('livewire.admin.users.index', [
            'users' => $query->orderBy('created_at', 'desc')->paginate($this->perPage),
        ]);
    }
}
