<?php

namespace App\Livewire\Admin\Brands;

use App\Livewire\Admin\DataTableComponent;
use App\Models\LoketbayarBrand;
use App\Models\LoketbayarProduct;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('admin.layouts.app', ['pageTitle' => 'Brand'])]
#[Title('Brand - Modipay Admin')]
class Index extends DataTableComponent
{
    public string  $newBrandName  = '';
    public ?string $flashMessage  = null;

    public function addBrand(): void
    {
        $name = trim($this->newBrandName);
        if ($name === '') return;

        LoketbayarBrand::firstOrCreate(['name' => $name]);
        $this->newBrandName = '';
        $this->flashMessage = "Brand '{$name}' berhasil ditambahkan.";
    }

    public function updateBrand(int $id, string $value): void
    {
        $trimmed = trim($value);
        if ($trimmed === '') return;

        $brand   = LoketbayarBrand::findOrFail($id);
        $oldName = $brand->name;

        // Update operator_name di produk yang pakai brand lama
        LoketbayarProduct::where('operator_name', $oldName)
            ->update(['operator_name' => $trimmed]);

        $brand->update(['name' => $trimmed]);
        $this->flashMessage = "Brand '{$oldName}' diubah menjadi '{$trimmed}'.";
    }

    public function deleteBrand(int $id): void
    {
        $brand = LoketbayarBrand::findOrFail($id);
        $name  = $brand->name;
        $brand->delete();
        $this->flashMessage = "Brand '{$name}' dihapus.";
    }

    public function syncFromProducts(): void
    {
        $operators = LoketbayarProduct::whereNotNull('operator_name')
            ->where('operator_name', '!=', '')
            ->distinct()->pluck('operator_name');

        $added = 0;
        foreach ($operators as $op) {
            if (LoketbayarBrand::firstOrCreate(['name' => $op])->wasRecentlyCreated) {
                $added++;
            }
        }
        $this->flashMessage = "Sync selesai. {$added} brand baru ditambahkan.";
    }

    public function render()
    {
        $query = LoketbayarBrand::query();

        if ($this->search !== '') {
            $query->where('name', 'like', "%{$this->search}%");
        }

        $brands = $query->orderBy('name')->paginate($this->perPage);

        // Attach product count per brand
        $productCounts = LoketbayarProduct::whereNotNull('operator_name')
            ->whereIn('operator_name', $brands->pluck('name'))
            ->groupBy('operator_name')
            ->selectRaw('operator_name, COUNT(*) as cnt')
            ->pluck('cnt', 'operator_name');

        return view('livewire.admin.brands.index', [
            'brands'        => $brands,
            'productCounts' => $productCounts,
        ]);
    }
}