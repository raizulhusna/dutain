<?php

namespace App\Livewire\Admin\MerchantKyc;

use App\Livewire\Admin\DataTableComponent;
use App\Models\MerchantKyc;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout("admin.layouts.app", ["pageTitle" => "Merchant"])]
#[Title("Merchant - Modipay Admin")]
class MerchantList extends DataTableComponent
{
    public function render()
    {
        $query = MerchantKyc::query()->with("user")->where("status", "approved");

        if ($this->search !== "") {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where("store_name", "like", "%{$s}%")
                  ->orWhere("owner_name", "like", "%{$s}%")
                  ->orWhere("phone", "like", "%{$s}%")
                  ->orWhere("business_type", "like", "%{$s}%")
                  ->orWhereHas("user", function ($uq) use ($s) {
                      $uq->where("name", "like", "%{$s}%")
                         ->orWhere("email", "like", "%{$s}%");
                  });
            });
        }

        return view("livewire.admin.merchant-kyc.merchant-list", [
            "merchants" => $query->orderBy("updated_at", "desc")->paginate($this->perPage),
        ]);
    }
}
