<?php

namespace App\Livewire\Admin\MerchantKyc;

use App\Livewire\Admin\DataTableComponent;
use App\Models\MerchantKyc;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout("admin.layouts.app", ["pageTitle" => "Verifikasi Merchant"])]
#[Title("Verifikasi Merchant - Modipay Admin")]
class Index extends DataTableComponent
{
    #[Url]
    public string $status = "pending";

    public function updatedStatus(): void { $this->resetPage(); }

    public function render()
    {
        $query = MerchantKyc::query()->with("user");

        if ($this->status !== "all") {
            $query->where("status", $this->status);
        }

        if ($this->search !== "") {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where("store_name", "like", "%{$s}%")
                  ->orWhere("owner_name", "like", "%{$s}%")
                  ->orWhere("phone", "like", "%{$s}%")
                  ->orWhereHas("user", function ($uq) use ($s) {
                      $uq->where("name", "like", "%{$s}%")
                         ->orWhere("email", "like", "%{$s}%");
                  });
            });
        }

        return view("livewire.admin.merchant-kyc.index", [
            "merchants" => $query->orderBy("created_at", "desc")->paginate($this->perPage),
        ]);
    }
}
