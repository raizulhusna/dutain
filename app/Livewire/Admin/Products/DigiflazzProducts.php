<?php

namespace App\Livewire\Admin\Products;

use App\Livewire\Admin\DataTableComponent;
use App\Models\DigiflazzProduct;
use App\Models\LoketbayarBrand;
use App\Models\PpobCategory;
use App\Services\DigiflazzService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;

#[Layout('admin.layouts.app', ['pageTitle' => 'Produk Digiflazz'])]
#[Title('Digiflazz Products - Modipay Admin')]
class DigiflazzProducts extends DataTableComponent
{
    #[Url]
    public string $filterCategory = '';

    #[Url]
    public string $filterBrand = '';

    #[Url]
    public string $filterCmd = '';

    #[Url]
    public string $filterStatus = '';

    public array  $categories        = [];
    public array  $bulkCategories   = [];
    public array  $brands            = [];
    public array  $selected          = [];
    public array  $pageIds           = [];
    public string $bulkTargetCategory = '';
    public string $bulkTargetBrand    = '';

    // Bulk pricing
    public bool   $showBulkPricingModal = false;
    public string $bulkPricingMode      = 'percentage';
    public string $bulkPricingAction    = 'add';
    public string $bulkPricingValue     = '';
    public string $bulkPricingValue1    = '';
    public string $bulkPricingValue2    = '';
    public string $bulkPricingValue3    = '';
    public string $bulkPricingValueSpecia = '';
    public bool   $applyBronze          = true;
    public bool   $applyGold            = true;
    public bool   $applyPlatinum        = true;
    public bool   $applySpecia          = true;

    // Bulk promo
    public bool   $showPromoModal  = false;
    public string $bulkPromoType   = 'fixed';
    public string $bulkPromoValue  = '';
    public string $bulkPromoStart  = '';
    public string $bulkPromoEnd    = '';

    // Add product modal
    public bool   $showAddModal      = false;
    public string $newSku            = '';
    public string $newName           = '';
    public string $newCategory       = '';
    public string $newLocalCategory  = '';
    public string $newBrand          = '';
    public string $newCmd            = 'prepaid';
    public string $newPrice          = '';
    public string $newAdmin          = '0';
    public string $newPriceBronze    = '';
    public string $newPriceGold      = '';
    public string $newPricePlatinum  = '';
    public string $newPriceSpecia    = '';
    public string $newCoinsReward    = '';
    public bool   $newIsActive       = true;

    // Sync modal
    public bool   $showSyncModal = false;
    public string $syncCmd       = 'prepaid';
    public string $syncCategory  = '';
    public string $syncBrand     = '';
    public string $syncResult    = '';
    public bool   $syncRunning   = false;

    public function mount(): void
    {
        $this->loadFilters();
    }

    private function loadFilters(): void
    {
        $this->categories = DigiflazzProduct::selectRaw('COALESCE(local_category, category) as ui_category')
            ->distinct()
            ->orderByRaw('COALESCE(local_category, category)')
            ->pluck('ui_category')
            ->filter()
            ->values()
            ->toArray();

        $this->brands = LoketbayarBrand::orderBy('name')->pluck('name')->toArray();

        $this->bulkCategories = PpobCategory::whereNotNull('category')
            ->where('category', '!=', '')
            ->orderBy('sort_order')
            ->get()
            ->unique('category')
            ->map(fn($c) => ['value' => $c->category, 'label' => $c->name])
            ->values()
            ->toArray();
    }

    public function updatedSearch(): void         { $this->resetPage(); $this->clearSelected(); }
    public function updatedPerPage(): void        { $this->resetPage(); $this->clearSelected(); }
    public function updatedFilterCategory(): void { $this->resetPage(); $this->clearSelected(); }
    public function updatedFilterBrand(): void    { $this->resetPage(); $this->clearSelected(); }
    public function updatedFilterCmd(): void      { $this->resetPage(); $this->clearSelected(); }
    public function updatedFilterStatus(): void   { $this->resetPage(); $this->clearSelected(); }

    // ── Inline Price Editing ──────────────────────────────────────────────────

    private function parseInlinePrice(string $value): ?float
    {
        $v = trim($value);
        $v = str_replace('.', '', $v);
        $v = str_replace(',', '.', $v);
        return is_numeric($v) ? (float) $v : null;
    }

    public function updateModal(int $id, string $value): void
    {
        $product = DigiflazzProduct::findOrFail($id);
        $num = $this->parseInlinePrice($value);
        if ($num === null || $num < 0) return;
        $field = $product->cmd === 'pasca' ? 'admin' : 'price';
        $product->update([$field => $num]);
        $this->dispatch('toast', message: "{$product->buyer_sku_code} Modal → Rp " . number_format($num, 0, ',', '.'));
    }

    public function updatePriceBronze(int $id, string $value): void
    {
        $product = DigiflazzProduct::findOrFail($id);
        $num = $this->parseInlinePrice($value);
        if ($num === null || $num < 0) return;
        $product->update(['price_bronze' => $num]);
        $this->dispatch('toast', message: "{$product->buyer_sku_code} Bronze → Rp " . number_format($num, 0, ',', '.'));
    }

    public function updatePriceGold(int $id, string $value): void
    {
        $product = DigiflazzProduct::findOrFail($id);
        $num = $this->parseInlinePrice($value);
        if ($num === null || $num < 0) return;
        $product->update(['price_gold' => $num]);
        $this->dispatch('toast', message: "{$product->buyer_sku_code} Gold → Rp " . number_format($num, 0, ',', '.'));
    }

    public function updatePricePlatinum(int $id, string $value): void
    {
        $product = DigiflazzProduct::findOrFail($id);
        $num = $this->parseInlinePrice($value);
        if ($num === null || $num < 0) return;
        $product->update(['price_platinum' => $num]);
        $this->dispatch('toast', message: "{$product->buyer_sku_code} Platinum → Rp " . number_format($num, 0, ',', '.'));
    }

    public function updatePriceSpecia(int $id, string $value): void
    {
        $product = DigiflazzProduct::findOrFail($id);
        $num = $this->parseInlinePrice($value);
        if ($num === null || $num < 0) return;
        $product->update(['price_specia' => $num]);
        $this->dispatch('toast', message: "{$product->buyer_sku_code} Special → Rp " . number_format($num, 0, ',', '.'));
    }

    public function toggleStatus(int $id): void
    {
        $product = DigiflazzProduct::findOrFail($id);
        $product->update(['buyer_product_status' => !$product->buyer_product_status]);
    }

    public function toggleSelectAll(): void
    {
        $pageIdsStr  = array_map('strval', $this->pageIds);
        $allSelected = !empty($pageIdsStr) && empty(array_diff($pageIdsStr, $this->selected));
        if ($allSelected) {
            $this->selected = array_values(array_diff($this->selected, $pageIdsStr));
        } else {
            $this->selected = array_values(array_unique(array_merge($this->selected, $pageIdsStr)));
        }
    }

    public function shiftSelect(array $ids): void
    {
        $this->selected = array_values(
            array_unique(array_merge($this->selected, array_map('strval', $ids)))
        );
    }

    public function clearSelected(): void
    {
        $this->selected           = [];
        $this->bulkTargetCategory = '';
        $this->bulkTargetBrand    = '';
    }

    // ── Add Product ───────────────────────────────────────────────────────────

    public function openAddModal(): void
    {
        $this->newSku           = '';
        $this->newName          = '';
        $this->newCategory      = '';
        $this->newLocalCategory = '';
        $this->newBrand         = '';
        $this->newCmd           = 'prepaid';
        $this->newPrice         = '';
        $this->newAdmin         = '0';
        $this->newPriceBronze   = '';
        $this->newPriceGold     = '';
        $this->newPricePlatinum = '';
        $this->newPriceSpecia   = '';
        $this->newCoinsReward   = '';
        $this->newIsActive      = true;
        $this->showAddModal     = true;
    }

    public function saveNewProduct(): void
    {
        $this->validate([
            'newSku'      => 'required|string|max:100|unique:digiflazz_products,buyer_sku_code',
            'newName'     => 'required|string|max:255',
            'newCategory' => 'required|string|max:100',
            'newBrand'    => 'required|string|max:100',
        ], [
            'newSku.required'      => 'SKU wajib diisi.',
            'newSku.unique'        => 'SKU sudah ada.',
            'newName.required'     => 'Nama produk wajib diisi.',
            'newCategory.required' => 'Kategori wajib diisi.',
            'newBrand.required'    => 'Brand wajib diisi.',
        ]);

        $parse = fn(string $v) => $v === '' ? null : (float) str_replace(['.', ','], ['', '.'], $v);

        $price  = $parse($this->newPrice)  ?? 0;
        $admin  = $parse($this->newAdmin)  ?? 0;
        $base   = $this->newCmd === 'prepaid' ? $price : $admin;

        $bronze   = $parse($this->newPriceBronze)   ?? round($base * 1.05, 2);
        $gold     = $parse($this->newPriceGold)     ?? round($base * 1.03, 2);
        $platinum = $parse($this->newPricePlatinum) ?? $base;
        $specia   = $parse($this->newPriceSpecia)   ?? $base;
        $coins    = $this->newCoinsReward !== '' ? (int) $this->newCoinsReward : max(1, (int) floor($base / 10000));

        DigiflazzProduct::create([
            'buyer_sku_code'         => trim($this->newSku),
            'product_name'           => trim($this->newName),
            'category'               => trim($this->newCategory),
            'local_category'         => trim($this->newLocalCategory) ?: null,
            'brand'                  => trim($this->newBrand),
            'cmd'                    => $this->newCmd,
            'price'                  => $this->newCmd === 'prepaid' ? $price : 0,
            'admin'                  => $this->newCmd === 'pasca'   ? $admin : 0,
            'price_bronze'           => $bronze,
            'price_gold'             => $gold,
            'price_platinum'         => $platinum,
            'price_specia'           => $specia,
            'coins_reward'           => $coins,
            'buyer_product_status'   => $this->newIsActive,
            'seller_product_status'  => $this->newIsActive,
            'seller_name'            => 'Manual',
            'unlimited_stock'        => true,
        ]);

        $this->showAddModal = false;
        $this->loadFilters();
        $this->dispatch('toast', message: "Produk '" . trim($this->newSku) . "' berhasil ditambahkan.");
    }

    // ── Bulk Move Category ────────────────────────────────────────────────────

    public function bulkMoveCategory(): void
    {
        if (empty($this->selected) || empty($this->bulkTargetCategory)) return;

        $count    = count($this->selected);
        $category = $this->bulkTargetCategory;
        DigiflazzProduct::whereIn('id', $this->selected)->update(['local_category' => $category]);
        $this->loadFilters();
        $this->selected           = [];
        $this->bulkTargetCategory = '';
        $this->dispatch('toast', message: "{$count} produk berhasil dipindahkan ke kategori '{$category}'.");
    }

    // ── Bulk Move Brand (Operator) ────────────────────────────────────

    public function bulkMoveBrand(): void
    {
        if (empty($this->selected) || empty($this->bulkTargetBrand)) return;

        $count = count($this->selected);
        $brand = $this->bulkTargetBrand;
        DigiflazzProduct::whereIn('id', $this->selected)->update(['brand' => $brand]);
        $this->loadFilters();
        $this->selected        = [];
        $this->bulkTargetBrand = '';
        $this->dispatch('toast', message: "{$count} produk berhasil dipindahkan ke operator '{$brand}'.");
    }

    // ── Bulk Pricing ─────────────────────────────────────────────────────────

    public function openBulkPricingModal(): void
    {
        if (empty($this->selected)) return;
        $this->bulkPricingMode         = 'percentage';
        $this->bulkPricingAction       = 'add';
        $this->bulkPricingValue        = '';
        $this->bulkPricingValue1       = '';
        $this->bulkPricingValue2       = '';
        $this->bulkPricingValue3       = '';
        $this->bulkPricingValueSpecia  = '';
        $this->applyBronze          = true;
        $this->applyGold            = true;
        $this->applyPlatinum        = true;
        $this->applySpecia          = true;
        $this->showBulkPricingModal = true;
    }

    public function closeBulkPricingModal(): void
    {
        $this->showBulkPricingModal = false;
    }

    public function saveBulkPricing(): void
    {
        if (empty($this->selected)) return;

        $parse = fn(string $v) => $v === '' ? null : (float) str_replace(['.', ','], ['', '.'], $v);
        $v1 = $parse($this->bulkPricingValue1);
        $v2 = $parse($this->bulkPricingValue2);
        $v3 = $parse($this->bulkPricingValue3);
        $vs = $parse($this->bulkPricingValueSpecia);

        if ($v1 === null && $v2 === null && $v3 === null && $vs === null) return;

        foreach ($this->selected as $id) {
            $product = DigiflazzProduct::find($id);
            if (!$product) continue;

            $updates = [];
            $modal = (float) ($product->price > 0 ? $product->price : ($product->admin ?? 0));

            if ($v1 !== null) {
                $updates['price_bronze'] = $this->calcPrice($modal, $v1);
            }
            if ($v2 !== null) {
                $updates['price_gold'] = $this->calcPrice($modal, $v2);
            }
            if ($v3 !== null) {
                $updates['price_platinum'] = $this->calcPrice($modal, $v3);
            }
            if ($vs !== null) {
                $updates['price_specia'] = $this->calcPrice($modal, $vs);
            }

            if (!empty($updates)) {
                $product->update($updates);
            }
        }

        $count = count($this->selected);
        $this->showBulkPricingModal = false;
        $this->dispatch('toast', message: "{$count} produk berhasil diperbarui harganya.");
    }

    private function calcPrice(float $original, float $value): float
    {
        $new = match ($this->bulkPricingMode) {
            'percentage' => match ($this->bulkPricingAction) {
                'add'      => $original * (1 + $value / 100),
                'subtract' => $original * (1 - $value / 100),
                'replace'  => $original * ($value / 100),
                default    => $original,
            },
            'fixed' => match ($this->bulkPricingAction) {
                'add'      => $original + $value,
                'subtract' => $original - $value,
                'replace'  => $value,
                default    => $original,
            },
            default => $original,
        };

        return max(0, $new);
    }

    // ── Bulk Promo ────────────────────────────────────────────────────────────

    public function openPromoModal(): void
    {
        if (empty($this->selected)) return;
        $this->bulkPromoType  = 'fixed';
        $this->bulkPromoValue = '';
        $this->bulkPromoStart = '';
        $this->bulkPromoEnd   = '';
        $this->showPromoModal = true;
    }

    public function closePromoModal(): void
    {
        $this->showPromoModal = false;
    }

    public function savePromo(): void
    {
        if (empty($this->selected) || $this->bulkPromoValue === '') return;

        $value = (float) str_replace(['.', ','], ['', '.'], $this->bulkPromoValue);

        foreach ($this->selected as $id) {
            $product = DigiflazzProduct::find($id);
            if (!$product) continue;

            $basePrice  = (float) ($product->price > 0 ? $product->price : ($product->admin ?? 0));
            $promoPrice = $this->bulkPromoType === 'percentage'
                ? max(0, $basePrice * (1 - $value / 100))
                : max(0, $value);

            $product->update([
                'promo_price' => $promoPrice,
                'promo_start' => $this->bulkPromoStart ?: null,
                'promo_end'   => $this->bulkPromoEnd ?: null,
            ]);
        }

        $count = count($this->selected);
        $this->showPromoModal = false;
        $this->dispatch('toast', message: "{$count} produk berhasil diset promo.");
    }

    // ── Bulk Status ───────────────────────────────────────────────────────────

    public function bulkSetStatus(bool $status): void
    {
        if (empty($this->selected)) return;
        $count = count($this->selected);
        DigiflazzProduct::whereIn('id', $this->selected)->update(['buyer_product_status' => $status]);
        $label = $status ? 'aktif' : 'nonaktif';
        $this->dispatch('toast', message: "{$count} produk berhasil diubah menjadi {$label}.");
    }

    public function toggleAllStatus(): void
    {
        // Scope active() = buyer_product_status=1 DAN seller_product_status=1.
        // 'Aktif' artinya keduanya true; saat toggle, sinkronkan keduanya.
        $allActive = DigiflazzProduct::exists()
            && DigiflazzProduct::where(function ($q) {
                $q->where('buyer_product_status', false)
                  ->orWhere('seller_product_status', false);
            })->doesntExist();
        $newStatus = !$allActive;
        $count = DigiflazzProduct::query()->update([
            'buyer_product_status'  => $newStatus,
            'seller_product_status' => $newStatus,
        ]);
        $label = $newStatus ? 'aktif' : 'nonaktif';
        $this->dispatch('toast', message: "{$count} produk Digiflazz diubah menjadi {$label}.");
    }

    // ── Bulk Delete ───────────────────────────────────────────────────────────

    public function bulkDeleteSelected(): void
    {
        if (empty($this->selected)) return;
        $count = count($this->selected);
        DigiflazzProduct::whereIn('id', $this->selected)->delete();
        $this->selected = [];
        $this->loadFilters();
        $this->dispatch('toast', message: "{$count} produk berhasil dihapus.");
    }

    // ── Sync ─────────────────────────────────────────────────────────────────

    public function openSyncModal(): void
    {
        $this->syncCmd      = 'prepaid';
        $this->syncCategory = '';
        $this->syncBrand    = '';
        $this->syncResult   = '';
        $this->syncRunning  = false;
        $this->showSyncModal = true;
    }

    public function runSync(): void
    {
        $this->syncRunning = true;
        $this->syncResult  = '';

        $service  = app(DigiflazzService::class);
        $cmd      = $this->syncCmd;
        $category = filled($this->syncCategory) ? trim($this->syncCategory) : null;
        $brand    = filled($this->syncBrand) ? trim($this->syncBrand) : null;

        if ($cmd === 'all') {
            $result  = $service->syncAll();
            $prepaid = $result['prepaid'];
            $pasca   = $result['pasca'];
            $this->syncResult = "Prepaid: {$prepaid['synced']} produk. Pasca: {$pasca['synced']} produk.";
        } else {
            $result = $service->syncProducts($cmd, $category, $brand);
            if (!empty($result['errors'])) {
                $this->syncResult = 'Error: ' . $result['errors'];
            } else {
                $this->syncResult = "Berhasil: {$result['synced']} produk disinkronkan.";
            }
        }

        $this->syncRunning = false;
        $this->loadFilters();
        $this->dispatch('toast', message: $this->syncResult);
    }

    // ── Render ────────────────────────────────────────────────────────────────

    public function render()
    {
        $query = DigiflazzProduct::query();

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('product_name', 'like', "%{$s}%")
                  ->orWhere('buyer_sku_code', 'like', "%{$s}%")
                  ->orWhere('brand', 'like', "%{$s}%");
            });
        }

        if ($this->filterCategory !== '') {
            $cat = $this->filterCategory;
            $query->where(function ($q) use ($cat) {
                $q->where('local_category', $cat)
                  ->orWhere(function ($q2) use ($cat) {
                      $q2->whereNull('local_category')->where('category', $cat);
                  });
            });
        }

        if ($this->filterBrand !== '') {
            $query->where('brand', $this->filterBrand);
        }

        if ($this->filterCmd !== '') {
            $query->where('cmd', $this->filterCmd);
        }

        if ($this->filterStatus === 'active') {
            $query->where('buyer_product_status', true)
                  ->where('seller_product_status', true);
        } elseif ($this->filterStatus === 'inactive') {
            $query->where(function ($q) {
                $q->where('buyer_product_status', false)
                  ->orWhere('seller_product_status', false);
            });
        }

        $products = $query
            ->orderByRaw('COALESCE(local_category, category)')
            ->orderBy('brand')
            ->orderBy('product_name')
            ->paginate($this->perPage);

        $this->pageIds = $products->pluck('id')->toArray();
        $pageIdsStr    = array_map('strval', $this->pageIds);
        $selectAll     = !empty($this->pageIds) && empty(array_diff($pageIdsStr, $this->selected));

        $totalProducts  = DigiflazzProduct::count();
        $activeProducts = DigiflazzProduct::where('buyer_product_status', true)
                                        ->where('seller_product_status', true)
                                        ->count();
        $allActive      = $totalProducts > 0 && $activeProducts === $totalProducts;

        return view('livewire.admin.products.digiflazz-products', [
            'products'       => $products,
            'totalProducts'  => $totalProducts,
            'activeProducts' => $activeProducts,
            'allActive'      => $allActive,
            'selectAll'      => $selectAll,
        ]);
    }
}
