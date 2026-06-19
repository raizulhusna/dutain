<?php

namespace App\Livewire\Admin\Products;

use App\Models\DigiflazzProduct;
use App\Models\PpobCategory;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layouts.app', ['pageTitle' => 'Detail Produk'])]
#[Title('Detail Produk - Modipay Admin')]
class DigiflazzDetail extends Component
{
    public DigiflazzProduct $product;

    // Info
    public string $localCategory = '';
    public bool   $isActive      = true;

    // Pricing
    public string $marginBronze   = '';
    public string $marginGold     = '';
    public string $marginPlatinum = '';
    public string $coinsReward    = '';
    public string $adminFee       = '';

    // Promo
    public string $promoType      = 'fixed';
    public string $promoValue     = '';
    public string $promoStartDate = '';
    public string $promoEndDate   = '';

    public array $categories = [];

    public function mount(DigiflazzProduct $product): void
    {
        $this->product = $product;

        $this->localCategory = $product->local_category ?? '';
        $this->isActive      = (bool) $product->buyer_product_status;

        $base = (float) $product->price;
        $this->marginBronze   = $product->price_bronze   ? number_format($product->price_bronze - $base, 0, ',', '.')   : '';
        $this->marginGold     = $product->price_gold     ? number_format($product->price_gold - $base, 0, ',', '.')     : '';
        $this->marginPlatinum = $product->price_platinum ? number_format($product->price_platinum - $base, 0, ',', '.') : '';
        $this->coinsReward   = $product->coins_reward   ? (string) $product->coins_reward                      : '';
        $this->adminFee      = number_format($product->admin ?? 0, 0, ',', '.');

        $this->promoValue     = $product->promo_price  ? number_format($product->promo_price, 0, ',', '.') : '';
        $this->promoStartDate = $product->promo_start  ? $product->promo_start->format('Y-m-d')            : '';
        $this->promoEndDate   = $product->promo_end    ? $product->promo_end->format('Y-m-d')              : '';

        $this->categories = PpobCategory::whereNotNull('category')
            ->where('category', '!=', '')
            ->orderBy('sort_order')
            ->get()
            ->unique('category')
            ->map(fn($c) => ['value' => $c->category, 'label' => $c->name])
            ->values()
            ->toArray();
    }

    private function parseNum(string $value): ?float
    {
        $clean = str_replace(['.', ','], ['', '.'], trim($value));
        return $clean !== '' && is_numeric($clean) ? (float) $clean : null;
    }

    public function saveInfo(): void
    {
        $this->product->update([
            'local_category'       => $this->localCategory ?: null,
            'buyer_product_status' => $this->isActive,
        ]);
        $this->product->refresh();
        $this->dispatch('toast', message: 'Informasi produk disimpan.');
    }

    public function savePricing(): void
    {
        $base = (float) $this->product->price;
        $marginB = $this->parseNum($this->marginBronze);
        $marginG = $this->parseNum($this->marginGold);
        $marginP = $this->parseNum($this->marginPlatinum);

        $this->product->update([
            'price_bronze'   => $marginB !== null ? $base + $marginB : null,
            'price_gold'     => $marginG !== null ? $base + $marginG : null,
            'price_platinum' => $marginP !== null ? $base + $marginP : null,
            'coins_reward'   => $this->coinsReward !== '' ? (int) $this->coinsReward : null,
            'admin'          => $this->parseNum($this->adminFee) ?? 0,
        ]);
        $this->product->refresh();
        $this->dispatch('toast', message: 'Harga berhasil disimpan.');
    }

    public function savePromo(): void
    {
        $raw = $this->parseNum($this->promoValue);

        if ($raw === null) {
            $this->clearPromo();
            return;
        }

        $basePrice  = (float) ($this->product->price > 0 ? $this->product->price : ($this->product->admin ?? 0));
        $promoPrice = $this->promoType === 'percentage'
            ? max(0, $basePrice * (1 - $raw / 100))
            : max(0, $raw);

        $this->product->update([
            'promo_price' => $promoPrice,
            'promo_start' => $this->promoStartDate ?: null,
            'promo_end'   => $this->promoEndDate ?: null,
        ]);
        $this->product->refresh();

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
            'promo_price' => null,
            'promo_start' => null,
            'promo_end'   => null,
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
        return view('livewire.admin.products.digiflazz-detail');
    }
}
