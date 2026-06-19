<?php

namespace App\Livewire\Admin\Products;

use App\Livewire\Admin\DataTableComponent;
use App\Models\LoketbayarBrand;
use App\Models\LoketbayarProduct;
use App\Models\PpobCategory;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;

#[Layout('admin.layouts.app', ['pageTitle' => 'Produk Loket Bayar'])]
#[Title('Loket Bayar - Modipay Admin')]
class LoketBayar extends DataTableComponent
{
    use WithFileUploads;

    #[Url]
    public string $category = '';

    #[Url]
    public string $cmd = '';

    #[Url]
    public string $operator = '';

    #[Url]
    public string $status = '';

    public array   $categories     = [];
    public array   $bulkCategories = [];
    public array   $selected       = [];
    public array   $pageIds        = [];
    public string  $bulkCategory   = '';
    public string  $bulkOperator   = '';

    // Add product modal
    public bool   $showAddModal    = false;
    public string $newCode         = '';
    public string $newName         = '';
    public string $newCategory     = '';
    public string $newOperator     = '';
    public string $newPrice        = '';
    public string $newAdmin        = '0';
    public string $newFee          = '0';
    public string $newPriceLevel1 = '';
    public string $newPriceLevel2 = '';
    public string $newPriceLevel3 = '';
    public string $newPriceSpecia = '';
    public string $newPromoPrice  = '';
    public string $newPromoStart  = '';
    public string $newPromoEnd    = '';
    public string $newCmd          = 'prepaid';
    public bool   $newIsActive     = true;

    // Import state
    public $csvFile          = null;
    public array $importRows  = [];
    public array $importErrors= [];
    public bool  $importReady = false;

    // Delete-all state
    public bool $confirmDeleteAll = false;

    // Duplicate filter
    public bool $showDuplicates = false;
    public bool $confirmDeleteDuplicates = false;

    public array $operators = [];
    // Bulk Pricing Modal
    public bool   $showBulkPricingModal = false;
    public string $bulkPricingMode      = "percentage"; // "percentage" | "fixed"
    public string $bulkPricingAction    = "add";        // "add" | "subtract" | "replace"
    public string $bulkPricingValue1    = "";
    public string $bulkPricingValue2    = "";
    public string $bulkPricingValue3    = "";
    public string $bulkPricingValueSpecia = "";

    // Promo Modal (bulk)
    public bool   $showPromoModal = false;
    public string $bulkPromoType  = "fixed"; // "fixed" | "percentage"
    public string $bulkPromoValue = "";
    public string $bulkPromoStart = "";
    public string $bulkPromoEnd   = "";

    // Single delete confirmation
    public ?int   $confirmDeleteId = null;


    public function mount(): void
    {
        $this->loadCategories();
    }

    private function loadCategories(): void
    {
        $this->categories = LoketbayarProduct::select('category')
            ->distinct()->orderBy('category')->pluck('category')->toArray();

        $this->operators = LoketbayarBrand::orderBy('name')->pluck('name')->toArray();

        $this->bulkCategories = PpobCategory::whereNotNull('category')
            ->where('category', '!=', '')->orderBy('sort_order')->get()
            ->unique('category')
            ->map(fn($c) => ['value' => $c->category, 'label' => $c->name])
            ->values()->toArray();
    }

    public function updatedSearch(): void    { $this->resetPage(); $this->clearSelected(); }
    public function updatedPerPage(): void   { $this->resetPage(); $this->clearSelected(); }
    public function updatedCategory(): void  { $this->resetPage(); $this->clearSelected(); }
    public function updatedCmd(): void       { $this->resetPage(); $this->clearSelected(); }
    public function updatedOperator(): void   { $this->resetPage(); $this->clearSelected(); }
    public function updatedStatus(): void     { $this->resetPage(); $this->clearSelected(); }

    public function toggleStatus(int $id): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $product->update(['is_active' => !$product->is_active]);
    }

    public function toggleSkipInquiry(int $id): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $product->update(["skip_inquiry" => !$product->skip_inquiry]);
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

    public function clearSelected(): void
    {
        $this->selected     = [];
        $this->bulkCategory = '';
        $this->bulkOperator = '';
    }

    public function bulkMoveCategory(): void
    {
        if (empty($this->selected) || empty($this->bulkCategory)) return;
        $count    = count($this->selected);
        $category = $this->bulkCategory;
        LoketbayarProduct::whereIn('id', $this->selected)->update(['category' => $category]);
        $this->loadCategories();
        $this->selected     = [];
        $this->bulkCategory = '';
        $this->dispatch('toast', message: "{$count} produk berhasil dipindahkan ke kategori '{$category}'.");
    }

    public function shiftSelect(array $ids): void
    {
        $this->selected = array_values(
            array_unique(array_merge($this->selected, array_map('strval', $ids)))
        );
    }

    public function updateCategory(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $trimmed = trim($value);
        $product->update([
            'category'   => $trimmed !== '' ? $trimmed : null,
            'group_name' => $trimmed !== '' ? $trimmed : null,
        ]);
        $this->loadCategories();
    }

    public function updateOperator(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $product->update(['operator_name' => $value !== '' ? $value : null]);
    }

    public function updateProductCode(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $trimmed = trim($value);

        if ($trimmed === '') {
            $this->dispatch('toast', message: 'Kode produk tidak boleh kosong.');
            return;
        }

        // Unique check (kecuali untuk product ini sendiri)
        $exists = LoketbayarProduct::where('product_code', $trimmed)
            ->where('id', '!=', $id)
            ->exists();
        if ($exists) {
            $this->dispatch('toast', message: "Kode '{$trimmed}' sudah dipakai produk lain.");
            return;
        }

        $old = $product->product_code;
        $product->update(['product_code' => $trimmed]);
        $this->dispatch('toast', message: "Kode produk: {$old} → {$trimmed}");
    }

    public function updateProductName(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $trimmed = trim($value);
        $product->update(['custom_name' => $trimmed !== '' ? $trimmed : null]);
    }

    public function updateCustomPrice(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        // Normalisasi: hapus pemisah ribuan '.', ubah ',' ke '.' untuk desimal
        $normalized = trim($value);
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);
        $num = is_numeric($normalized) ? (float) $normalized : null;
        $product->update(['custom_price' => $num !== null && $num > 0 ? $num : null]);
        $displayed = number_format((float) ($product->custom_price ?? $product->price), 0, ',', '.');
        $this->dispatch('toast', message: "Harga {$product->product_code} disimpan: Rp {$displayed}");
    }

    public function bulkAssignOperator(): void
    {
        if (empty($this->selected) || empty($this->bulkOperator)) return;
        $count    = count($this->selected);
        $operator = $this->bulkOperator;
        LoketbayarProduct::whereIn('id', $this->selected)->update(['operator_name' => $operator]);
        $this->selected     = [];
        $this->bulkOperator = '';
        $this->dispatch('toast', message: "{$count} produk berhasil di-assign ke operator '{$operator}'.");
    }

    // ── Add Product ─────────────────────────────────────────────────────────

    public function openAddModal(): void
    {
        $this->newCode      = '';
        $this->newName      = '';
        $this->newCategory  = '';
        $this->newOperator  = '';
        $this->newPrice     = '';
        $this->newAdmin     = '0';
        $this->newFee       = '0';
        $this->newCmd       = 'prepaid';
        $this->newPriceLevel1 = '';
        $this->newPriceLevel2 = '';
        $this->newPriceLevel3 = '';
        $this->newPriceSpecia = '';
        $this->newPromoPrice  = '';
        $this->newPromoStart  = '';
        $this->newPromoEnd    = '';
        $this->newIsActive  = true;
        $this->showAddModal = true;
    }

    public function saveNewProduct(): void
    {
        $this->validate([
            'newCode' => 'required|string|max:100|unique:loketbayar_products,product_code',
            'newName' => 'required|string|max:255',
            'newPrice'=> 'required|numeric|min:0',
            'newAdmin'=> 'nullable|numeric|min:0',
            'newFee'  => 'nullable|numeric|min:0',
        ], [
            'newCode.required'  => 'Kode produk wajib diisi.',
            'newCode.unique'    => 'Kode produk sudah ada.',
            'newName.required'  => 'Nama produk wajib diisi.',
            'newPrice.required' => 'Harga wajib diisi.',
            'newPrice.numeric'  => 'Harga harus berupa angka.',
        ]);

        $category  = trim($this->newCategory);
        $groupName = $category;

        LoketbayarProduct::create([
            'product_code'   => trim($this->newCode),
            'product_name'   => trim($this->newName),
            'category'       => $category ?: null,
            'group_name'     => $groupName ?: null,
            'operator_name'  => trim($this->newOperator) ?: null,
            'price'          => (float) str_replace([',','.'], ['','.'], $this->newPrice),
            'price_level_1'  => $this->newPriceLevel1 !== '' ? (float) str_replace([',','.'], ['','.'], $this->newPriceLevel1) : null,
            'price_level_2'  => $this->newPriceLevel2 !== '' ? (float) str_replace([',','.'], ['','.'], $this->newPriceLevel2) : null,
            'price_level_3'  => $this->newPriceLevel3 !== '' ? (float) str_replace([',','.'], ['','.'], $this->newPriceLevel3) : null,
            'price_specia'   => $this->newPriceSpecia !== '' ? (float) str_replace([',','.'], ['','.'], $this->newPriceSpecia) : (float) str_replace([',','.'], ['','.'], $this->newPrice),
            'promo_price'    => $this->newPromoPrice !== '' ? (float) str_replace([',','.'], ['','.'], $this->newPromoPrice) : null,
            'promo_start_date' => $this->newPromoStart ?: null,
            'promo_end_date' => $this->newPromoEnd ?: null,
            'admin'          => (float) ($this->newAdmin ?: 0),
            'fee'            => (float) ($this->newFee ?: 0),
            'cmd'            => $this->newCmd,
            'is_active'      => $this->newIsActive,
        ]);

        $this->showAddModal = false;
        $this->loadCategories();
        $this->dispatch('toast', message: "Produk '" . trim($this->newCode) . "' berhasil ditambahkan.");
    }

    // ── Delete All ──────────────────────────────────────────────────────────

    public function requestDeleteAll(): void
    {
        $this->confirmDeleteAll = true;
    }

    public function cancelDeleteAll(): void
    {
        $this->confirmDeleteAll = false;
    }

    public function deleteAllProducts(): void
    {
        LoketbayarProduct::truncate();
        $this->confirmDeleteAll = false;
        $this->loadCategories();
        $this->dispatch('toast', message: 'Semua produk Loket Bayar berhasil dihapus.');
    }

    public function toggleAllStatus(): void
    {
        $allActive = LoketbayarProduct::where('is_active', false)->doesntExist()
                      && LoketbayarProduct::exists();
        $newStatus = !$allActive;
        $count     = LoketbayarProduct::query()->update(['is_active' => $newStatus]);
        $label     = $newStatus ? 'aktif' : 'nonaktif';
        $this->dispatch('toast', message: "{$count} produk Loket Bayar diubah menjadi {$label}.");
    }

    // ── CSV Import ───────────────────────────────────────────────────────────

    // ── Duplicate Management ────────────────────────────────────────────────

    public function toggleDuplicates(): void
    {
        $this->showDuplicates = !$this->showDuplicates;
        $this->resetPage();
        $this->clearSelected();
    }

    public function requestDeleteDuplicates(): void
    {
        $this->confirmDeleteDuplicates = true;
    }

    public function cancelDeleteDuplicates(): void
    {
        $this->confirmDeleteDuplicates = false;
    }

    public function deleteDuplicates(): void
    {
        // Keep the first (lowest id) for each product_code, delete the rest
        $duplicateCodes = LoketbayarProduct::select('product_code')
            ->groupBy('product_code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('product_code');

        $deleted = 0;
        foreach ($duplicateCodes as $code) {
            $keepId = LoketbayarProduct::where('product_code', $code)
                ->orderBy('id')
                ->value('id');

            $deleted += LoketbayarProduct::where('product_code', $code)
                ->where('id', '!=', $keepId)
                ->delete();
        }

        $this->confirmDeleteDuplicates = false;
        $this->showDuplicates = false;
        $this->loadCategories();
        $this->dispatch('toast', message: "{$deleted} produk duplikat berhasil dihapus.");
    }

    // ── CSV Import (continued) ──────────────────────────────────────────────

    /**
     * Normalize a single CSV cell value to clean UTF-8 so Livewire/JSON
     * encoding never trips on Windows-1252 / ANSI bytes (common when the
     * CSV is exported from Excel on Windows).
     */
    private function toUtf8($value): string
    {
        if ($value === null) return '';
        $value = (string) $value;
        if ($value === '') return '';

        // Fast path: already valid UTF-8.
        if (function_exists('mb_check_encoding') && mb_check_encoding($value, 'UTF-8')) {
            // Strip UTF-8 BOM from the very first cell, if present.
            return preg_replace('/^\xEF\xBB\xBF/', '', $value);
        }

        // Try common encodings used by Excel on Windows / Indonesia locale.
        $detected = null;
        if (function_exists('mb_detect_encoding')) {
            $detected = mb_detect_encoding(
                $value,
                ['UTF-8', 'Windows-1252', 'ISO-8859-1', 'CP1252'],
                true
            );
        }

        if ($detected && $detected !== 'UTF-8' && function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($value, 'UTF-8', $detected);
            if ($converted !== false) {
                return preg_replace('/^\xEF\xBB\xBF/', '', $converted);
            }
        }

        // Last resort: drop non-UTF-8 bytes so JSON encoding cannot fail.
        $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
        if ($clean === false) {
            $clean = @mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        return preg_replace('/^\xEF\xBB\xBF/', '', (string) $clean);
    }

    public function updatedCsvFile(): void
    {
        $this->importRows   = [];
        $this->importErrors = [];
        $this->importReady  = false;

        if (!$this->csvFile) return;

        // Build maps from ppob_categories via product_type_filter
        $cats   = PpobCategory::whereNotNull('product_type_filter')->whereNotNull('category')->get();
        $catMap = $cats->pluck('category', 'product_type_filter')
                       ->map(fn ($c) => strtoupper(trim($c)))->toArray(); // flag → lbCategory
        $cmdMap = $cats->pluck('cmd', 'product_type_filter')
                       ->map(fn ($c) => strtolower(trim($c)))->toArray(); // flag → cmd

        $path   = $this->csvFile->getRealPath();
        $handle = fopen($path, 'r');
        if (!$handle) { $this->importErrors[] = 'Gagal membaca file.'; return; }

        $rawHeaders = fgetcsv($handle);
        if ($rawHeaders === false) {
            $this->importErrors[] = 'File CSV kosong atau tidak terbaca.';
            fclose($handle);
            return;
        }
        $headers = array_map(fn ($h) => trim($this->toUtf8($h)), $rawHeaders);
        $required = ['product_code', 'product_name'];
        $missing  = array_diff($required, $headers);
        if (!empty($missing)) {
            $this->importErrors[] = 'Kolom wajib tidak ditemukan: ' . implode(', ', $missing);
            fclose($handle);
            return;
        }

        $rows   = [];
        $errors = [];
        $line   = 1;
        $skippedEmpty = 0;
        $headerCount  = count($headers);

        while (($data = fgetcsv($handle)) !== false) {
            // Normalize every cell to UTF-8 to avoid Livewire JSON encoding errors.
            $data = array_map(fn ($v) => $this->toUtf8($v), $data);
            $line++;
            if (count(array_filter($data, fn($v) => trim($v) !== '')) === 0) {
                $skippedEmpty++;
                continue;
            }

            // Ensure $data has exactly the same count as $headers
            $data = array_slice(array_pad($data, $headerCount, ''), 0, $headerCount);
            $row  = array_combine($headers, $data);

            $productType = trim($row['product_type'] ?? '');
            $category    = strtoupper(trim($row['category'] ?? ''));
            $groupName   = strtoupper(trim($row['group_name'] ?? ''));
            $cmd         = strtolower(trim($row['cmd'] ?? ''));

            // Auto-resolve from product_type flag
            if ($productType) {
                if (!$category)  $category = $catMap[$productType] ?? '';
                if (!$cmd)       $cmd      = $cmdMap[$productType] ?? 'prepaid';
            }
            if (!$cmd) $cmd = 'prepaid';
            if (!$groupName && $category) $groupName = $category;

            $rowErrors = [];
            if (empty(trim($row['product_code']))) $rowErrors[] = 'product_code kosong';
            if (empty(trim($row['product_name']))) $rowErrors[] = 'product_name kosong';
            $priceRaw = str_replace([',','.'], ['',''], $row['price'] ?? '');
            $adminRaw = str_replace([',','.'], ['',''], $row['admin'] ?? '');
            if ($priceRaw !== '' && !is_numeric($priceRaw)) $rowErrors[] = 'price tidak valid';
            if ($adminRaw !== '' && !is_numeric($adminRaw)) $rowErrors[] = 'admin tidak valid';

            if (!empty($rowErrors)) {
                $errors[] = "Baris {$line}: " . implode(', ', $rowErrors);
                continue;
            }

            $rows[] = [
                'product_code'  => trim($row['product_code']),
                'product_name'  => trim($row['product_name']),
                'category'      => $category,
                'group_name'    => $groupName,
                'operator_name' => trim($row['operator_name'] ?? '') ?: null,
                'product_type'  => $productType ?: null,
                'price'         => $priceRaw !== '' ? (float)($priceRaw) : 0,
                'admin'         => $adminRaw !== '' ? (float)($adminRaw) : 0,
                'fee'           => (function() use ($row) {
                    $v = str_replace([',','.'], ['',''], $row['fee'] ?? '');
                    return $v !== '' && is_numeric($v) ? (float)$v : 0;
                })(),
                'cmd'           => $cmd,
                'is_active'     => true,
                'price_specia'  => $priceRaw !== '' ? (float)($priceRaw) : 0,
            ];
        }
        fclose($handle);

        \Log::info('CSV Import Debug', [
            'total_lines_read'  => $line - 1,
            'rows_parsed'       => count($rows),
            'rows_with_errors'  => count($errors),
            'rows_empty'        => $skippedEmpty,
            'header_count'      => $headerCount,
            'headers'           => $headers,
        ]);

        // Deteksi warning per baris
        $codeCounts = array_count_values(array_column($rows, 'product_code'));
        foreach ($rows as &$r) {
            $w = [];
            if (($codeCounts[$r['product_code']] ?? 1) > 1) $w[] = 'duplikat';
            if (empty($r['category']))                       $w[] = 'kategori_tidak_cocok';
            if (empty($r['operator_name']))                  $w[] = 'operator_kosong';
            $r['_warnings'] = $w;
        }
        unset($r);

        $this->importRows   = $rows;
        $this->importErrors = $errors;
        $this->importReady  = count($rows) > 0;
    }

    public function confirmImport(): void
    {
        if (empty($this->importRows)) return;

        $now = now();
        $chunks = array_chunk($this->importRows, 200);
        foreach ($chunks as $chunk) {
            foreach ($chunk as &$row) {
                unset($row['_warnings']); // strip preview-only key
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            LoketbayarProduct::upsert($chunk, ['product_code'], [
                'product_name','category','group_name','operator_name',
                'product_type','price','admin','fee','cmd','is_active','price_specia','updated_at',
            ]);
        }

        $count = count($this->importRows);
        $this->importRows   = [];
        $this->importErrors = [];
        $this->importReady  = false;
        $this->csvFile      = null;
        $this->loadCategories();
        $this->dispatch('toast', message: "{$count} produk berhasil diimport.");
    }

    public function cancelImport(): void
    {
        $this->importRows   = [];
        $this->importErrors = [];
        $this->importReady  = false;
        $this->csvFile      = null;
    }

    // ── Render ───────────────────────────────────────────────────────────────

    // ── Price Levels ────────────────────────────────────────────────────────

    public function updatePriceLevel1(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $normalized = trim($value);
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);
        $num = is_numeric($normalized) ? (float) $normalized : null;
        $product->update(['price_level_1' => $num !== null && $num > 0 ? $num : null]);
        $displayed = $num && $num > 0 ? 'Rp ' . number_format($num, 0, ',', '.') : 'kosong';
        $this->dispatch('toast', message: "Harga {$product->product_code} (price_level_1) disimpan: {$displayed}");
    }

    public function updatePriceLevel2(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $normalized = trim($value);
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);
        $num = is_numeric($normalized) ? (float) $normalized : null;
        $product->update(['price_level_2' => $num !== null && $num > 0 ? $num : null]);
        $displayed = $num && $num > 0 ? 'Rp ' . number_format($num, 0, ',', '.') : 'kosong';
        $this->dispatch('toast', message: "Harga {$product->product_code} (price_level_2) disimpan: {$displayed}");
    }

    public function updatePriceLevel3(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $normalized = trim($value);
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);
        $num = is_numeric($normalized) ? (float) $normalized : null;
        $product->update(['price_level_3' => $num !== null && $num > 0 ? $num : null]);
        $displayed = $num && $num > 0 ? 'Rp ' . number_format($num, 0, ',', '.') : 'kosong';
        $this->dispatch('toast', message: "Harga {$product->product_code} (price_level_3) disimpan: {$displayed}");
    }

    public function updatePriceSpecia(int $id, string $value): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $normalized = trim($value);
        $normalized = str_replace('.', '', $normalized);
        $normalized = str_replace(',', '.', $normalized);
        $num = is_numeric($normalized) ? (float) $normalized : null;
        $product->update(['price_specia' => $num !== null && $num > 0 ? $num : null]);
        $displayed = $num && $num > 0 ? 'Rp ' . number_format($num, 0, ',', '.') : 'kosong';
        $this->dispatch('toast', message: "Harga {$product->product_code} (price_specia) disimpan: {$displayed}");
    }

    // ── Promo ───────────────────────────────────────────────────────────────

    public function clearPromo(int $id): void
    {
        $product = LoketbayarProduct::findOrFail($id);
        $product->update([
            'promo_price'      => null,
            'promo_start_date' => null,
            'promo_end_date'   => null,
        ]);
        $this->dispatch('toast', message: "Promo '{$product->product_code}' berhasil dihapus.");
    }

    // ── Single Delete ───────────────────────────────────────────────────────

    public function confirmDelete(int $id): void
    {
        $this->confirmDeleteId = $id;
    }

    public function deleteProduct(): void
    {
        if (!$this->confirmDeleteId) return;

        $product = LoketbayarProduct::find($this->confirmDeleteId);
        if ($product) {
            $code = $product->product_code;
            $product->delete();
            $this->loadCategories();
            $this->dispatch('toast', message: "Produk '{$code}' berhasil dihapus.");
        }

        $this->confirmDeleteId = null;
    }

    public function cancelDelete(): void
    {
        $this->confirmDeleteId = null;
    }

    // ── Bulk Status ─────────────────────────────────────────────────────────

    public function bulkSetStatus(bool $status): void
    {
        if (empty($this->selected)) return;
        $count = count($this->selected);
        LoketbayarProduct::whereIn('id', $this->selected)->update(['is_active' => $status]);
        $label = $status ? 'aktif' : 'nonaktif';
        $this->dispatch('toast', message: "{$count} produk berhasil diubah menjadi {$label}.");
    }

    // ── Bulk Delete ─────────────────────────────────────────────────────────

    public function bulkDeleteSelected(): void
    {
        if (empty($this->selected)) return;

        $count = count($this->selected);
        LoketbayarProduct::whereIn('id', $this->selected)->delete();
        $this->selected = [];
        $this->loadCategories();
        $this->dispatch('toast', message: "{$count} produk berhasil dihapus.");
    }

    // ── Bulk Pricing ─────────────────────────────────────────────────────────

    public function openBulkPricingModal(): void
    {
        if (empty($this->selected)) return;

        $this->bulkPricingMode         = 'percentage';
        $this->bulkPricingAction       = 'add';
        $this->bulkPricingValue1       = '';
        $this->bulkPricingValue2       = '';
        $this->bulkPricingValue3       = '';
        $this->bulkPricingValueSpecia  = '';
        $this->showBulkPricingModal    = true;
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
            $product = LoketbayarProduct::find($id);
            if (!$product) continue;

            $updates = [];
            $modal = (float) ($product->custom_price ?? $product->price);

            if ($v1 !== null) {
                $updates['price_level_1'] = $this->calculateNewPrice($modal, $v1);
            }
            if ($v2 !== null) {
                $updates['price_level_2'] = $this->calculateNewPrice($modal, $v2);
            }
            if ($v3 !== null) {
                $updates['price_level_3'] = $this->calculateNewPrice($modal, $v3);
            }
            if ($vs !== null) {
                $updates['price_specia'] = $this->calculateNewPrice($modal, $vs);
            }

            if (!empty($updates)) {
                $product->update($updates);
            }
        }

        $this->showBulkPricingModal = false;
        $this->loadCategories();
        $this->dispatch('toast', message: count($this->selected) . ' produk berhasil diupdate.');
    }

    private function calculateNewPrice(float $original, float $value): float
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

    public function closeBulkPricingModal(): void
    {
        $this->showBulkPricingModal = false;
    }

    // ── Bulk Promo ──────────────────────────────────────────────────────────

    public function openPromoModal(): void
    {
        if (empty($this->selected)) return;

        $this->bulkPromoType  = 'fixed';
        $this->bulkPromoValue = '';
        $this->bulkPromoStart = '';
        $this->bulkPromoEnd   = '';
        $this->showPromoModal = true;
    }

    public function savePromo(): void
    {
        if (empty($this->selected) || $this->bulkPromoValue === '') {
            return;
        }

        $value = (float) str_replace(['.', ','], ['', '.'], $this->bulkPromoValue);

        foreach ($this->selected as $id) {
            $product = LoketbayarProduct::find($id);
            if (!$product) continue;

            $promoPrice = $this->bulkPromoType === 'percentage'
                ? $product->price * (1 - $value / 100)
                : $value;

            $product->update([
                'promo_price'      => max(0, $promoPrice),
                'promo_start_date' => $this->bulkPromoStart ?: null,
                'promo_end_date'   => $this->bulkPromoEnd ?: null,
            ]);
        }

        $this->showPromoModal = false;
        $this->dispatch('toast', message: count($this->selected) . ' produk berhasil diset promo.');
    }

    public function closePromoModal(): void
    {
        $this->showPromoModal = false;
    }


    public function render()
    {
        $query = LoketbayarProduct::query();

        if ($this->search !== '') {
            $s = $this->search;
            $query->where(function ($q) use ($s) {
                $q->where('product_name', 'like', "%{$s}%")
                  ->orWhere('product_code', 'like', "%{$s}%")
                  ->orWhere('group_name', 'like', "%{$s}%");
            });
        }

        if ($this->category !== '') $query->whereRaw('LOWER(category) = LOWER(?)', [$this->category]);
        if ($this->cmd !== '')      $query->where('cmd', $this->cmd);
        if ($this->operator !== '') $query->where('operator_name', $this->operator);
        if ($this->status === 'active')   $query->where('is_active', true);
        if ($this->status === 'inactive') $query->where('is_active', false);

        // Filter: show only duplicate product_codes
        if ($this->showDuplicates) {
            $dupCodes = LoketbayarProduct::select('product_code')
                ->groupBy('product_code')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('product_code');
            $query->whereIn('product_code', $dupCodes);
        }

        $products = $query->orderBy('category')->orderBy('product_name')->paginate($this->perPage);

        $this->pageIds = $products->pluck('id')->toArray();
        $pageIdsStr    = array_map('strval', $this->pageIds);
        $selectAll     = !empty($this->pageIds) && empty(array_diff($pageIdsStr, $this->selected));

        $totalProducts  = LoketbayarProduct::count();
        $activeProducts = LoketbayarProduct::where('is_active', true)->count();
        $allActiveLb    = $totalProducts > 0 && $activeProducts === $totalProducts;

        // Duplicate stats
        $duplicateCodes = LoketbayarProduct::select('product_code')
            ->groupBy('product_code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('product_code');
        $duplicateCodeCount = $duplicateCodes->count();
        $duplicateProductCount = $duplicateCodeCount > 0
            ? LoketbayarProduct::whereIn('product_code', $duplicateCodes)->count() - $duplicateCodeCount
            : 0;

        return view('livewire.admin.products.loket-bayar', [
            'operators'             => $this->operators,
            'products'              => $products,
            'totalProducts'         => $totalProducts,
            'activeProducts'        => $activeProducts,
            'allActive'             => $allActiveLb,
            'selectAll'             => $selectAll,
            'duplicateCodeCount'    => $duplicateCodeCount,
            'duplicateProductCount' => $duplicateProductCount,
        ]);
    }
}
