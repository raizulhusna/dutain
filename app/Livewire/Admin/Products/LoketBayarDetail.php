<?php

namespace App\Livewire\Admin\Products;

use App\Models\LoketbayarBrand;
use App\Models\LoketbayarProduct;
use App\Models\PpobCategory;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layouts.app', ['pageTitle' => 'Detail Produk'])]
#[Title('Detail Produk - Modipay Admin')]
class LoketBayarDetail extends Component
{
    public LoketbayarProduct $product;

    // Info
    public string $customName   = '';
    public string $category     = '';
    public string $operatorName = '';
    public string $cmd          = 'prepaid';
    public bool   $isActive     = true;
    public bool   $skipInquiry  = false;

    // Pricing
    public string $customPrice = '';
    public string $priceLevel1 = '';
    public string $priceLevel2 = '';
    public string $priceLevel3 = '';
    public string $adminFee    = '';
    public string $fee         = '';

    // Promo
    public string $promoType      = 'fixed'; // fixed | percentage
    public string $promoValue     = '';
    public string $promoStartDate = '';
    public string $promoEndDate   = '';

    public array $categories = [];
    public array $operators  = [];

    public function mount(LoketbayarProduct $product): void
    {
        $this->product = $product;

        $this->customName   = $product->custom_name ?? '';
        $this->category     = $product->category ?? '';
        $this->operatorName = $product->operator_name ?? '';
        $this->cmd          = $product->cmd;
        $this->isActive     = $product->is_active;
        $this->skipInquiry  = (bool) $product->skip_inquiry;

        $this->customPrice = $product->custom_price ? number_format($product->custom_price, 0, ',', '.') : '';
        $this->priceLevel1 = $product->price_level_1 ? number_format($product->price_level_1, 0, ',', '.') : '';
        $this->priceLevel2 = $product->price_level_2 ? number_format($product->price_level_2, 0, ',', '.') : '';
        $this->priceLevel3 = $product->price_level_3 ? number_format($product->price_level_3, 0, ',', '.') : '';
        $this->adminFee    = number_format($product->admin, 0, ',', '.');
        $this->fee         = number_format($product->fee, 0, ',', '.');

        $this->promoValue     = $product->promo_price ? number_format($product->promo_price, 0, ',', '.') : '';
        $this->promoStartDate = $product->promo_start_date ? $product->promo_start_date->format('Y-m-d') : '';
        $this->promoEndDate   = $product->promo_end_date ? $product->promo_end_date->format('Y-m-d') : '';

        $this->categories = PpobCategory::whereNotNull('category')
            ->where('category', '!=', '')
            ->orderBy('sort_order')
            ->get()
            ->unique('category')
            ->map(fn($c) => ['value' => $c->category, 'label' => $c->name])
            ->values()->toArray();

        $this->operators = LoketbayarBrand::orderBy('name')->pluck('name')->toArray();
    }

    private function parseNum(string $value): ?float
    {
        $clean = str_replace(['.', ','], ['', '.'], trim($value));
        return $clean !== '' && is_numeric($clean) ? (float) $clean : null;
    }

    public function saveInfo(): void
    {
        $this->product->update([
            'custom_name'   => trim($this->customName) ?: null,
            'category'      => $this->category ?: null,
            'group_name'    => $this->category ?: null,
            'operator_name' => $this->operatorName ?: null,
            'cmd'           => $this->cmd,
            'is_active'     => $this->isActive,
            'skip_inquiry'  => $this->skipInquiry,
        ]);
        $this->product->refresh();
        $this->dispatch('toast', message: 'Informasi produk disimpan.');
    }

    public function savePricing(): void
    {
        $this->product->update([
            'custom_price'  => $this->parseNum($this->customPrice),
            'price_level_1' => $this->parseNum($this->priceLevel1),
            'price_level_2' => $this->parseNum($this->priceLevel2),
            'price_level_3' => $this->parseNum($this->priceLevel3),
            'admin'         => $this->parseNum($this->adminFee) ?? 0,
            'fee'           => $this->parseNum($this->fee) ?? 0,
        ]);
        $this->product->refresh();
        $this->dispatch('toast', message: 'Harga berhasil disimpan.');
    }

    public function clearCustomPrice(): void
    {
        $this->customPrice = '';
        $this->product->update(['custom_price' => null]);
        $this->product->refresh();
        $this->dispatch('toast', message: 'Custom harga dihapus.');
    }

    public function savePromo(): void
    {
        $raw = $this->parseNum($this->promoValue);

        if ($raw === null) {
            $this->clearPromo();
            return;
        }

        $basePrice  = (float) ($this->product->custom_price ?? $this->product->price);
        $promoPrice = $this->promoType === 'percentage'
            ? max(0, $basePrice * (1 - $raw / 100))
            : max(0, $raw);

        $this->product->update([
            'promo_price'      => $promoPrice,
            'promo_start_date' => $this->promoStartDate ?: null,
            'promo_end_date'   => $this->promoEndDate ?: null,
        ]);
        $this->product->refresh();

        // Sync display value to actual saved Rp
        $this->promoValue = number_format($promoPrice, 0, ',', '.');
        $this->promoType  = 'fixed';

        $this->dispatch('toast', message: 'Promo berhasil disimpan.');
    }

    public function clearPromo(): void
    {
        $this->promoValue     = '';
        $this->promoStartDate = '';
        $this->promoEndDate   = '';
        $this->product->update([
            'promo_price'      => null,
            'promo_start_date' => null,
            'promo_end_date'   => null,
        ]);
        $this->product->refresh();
        $this->dispatch('toast', message: 'Promo dihapus.');
    }

    public function setPromoPreset(int $days): void
    {
        $this->promoStartDate = now()->format('Y-m-d');
        $this->promoEndDate   = now()->addDays($days)->format('Y-m-d');
    }

    public function render()
    {
        return view('livewire.admin.products.loket-bayar-detail');
    }
}
