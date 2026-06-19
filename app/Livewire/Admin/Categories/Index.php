<?php

namespace App\Livewire\Admin\Categories;

use App\Models\PpobCategory;
use App\Services\PpobProductService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('admin.layouts.app', ['pageTitle' => 'Kategori'])]
#[Title('Kategori - Modipay Admin')]
class Index extends Component
{
    use WithFileUploads;

    public bool    $showModal    = false;
    public ?int    $editingId    = null;
    public ?string $flashMessage = null;
    public ?string $currentIconUrl = null;

    #[Validate('required|string|max:50')]
    public string $name = '';

    #[Validate('required|string|max:7')]
    public string $color = '#1E88E5';

    #[Validate('required|in:pembelian,pembayaran,keuangan,topup_game,lainnya')]
    public string $type = 'pembelian';

    #[Validate('nullable|string|max:100')]
    public string $category = '';

    #[Validate('nullable|string|max:100')]
    public string $brand = '';

    #[Validate('required|string|max:20')]
    public string $cmd = 'prepaid';

    #[Validate('nullable|string|max:20')]
    public string $inquiry_type = '';

    public string $inquiry_sku = '';

    public string $inquiry_provider = '';

    #[Validate('nullable|string|max:100')]
    public string $initial_brand = '';

    #[Validate('nullable|string|max:30')]
    public string $product_type_filter = '';

    #[Validate('boolean')]
    public bool $is_postpaid = false;

    #[Validate('boolean')]
    public bool $is_active = true;

    #[Validate('required|in:generic,inquiry,emoney_picker,topup_game_list,bank_transfer,qris,nfc_toll')]
    public string $screen_type = 'generic';

    #[Validate('nullable|string|max:50')]
    public string $input_label = '';

    #[Validate('nullable|string|max:100')]
    public string $input_hint = '';

    #[Validate('required|in:number,text')]
    public string $input_keyboard = 'number';

    public ?int $input_min_length = null;
    public ?int $input_max_length = null;

    #[Validate('required|in:grid,list')]
    public string $product_layout = 'grid';

    #[Validate('required|integer|min:1|max:3')]
    public int $product_columns = 2;

    #[Validate('boolean')]
    public bool $show_brand_tabs = true;

    #[Validate('boolean')]
    public bool $auto_detect_brand = false;

    public $icon_image = null;

    public function updatedIconImage()
    {
        $this->validateOnly('icon_image', [
            'icon_image' => [
                'nullable',
                'file',
                'max:51',
                function ($attr, $value, $fail) {
                    if (!$value) return;
                    $mime = $value->getMimeType();
                    $ext  = strtolower($value->getClientOriginalExtension());
                    if (!in_array($mime, ['image/svg+xml', 'image/webp']) &&
                        !in_array($ext, ['svg', 'webp'])) {
                        $fail('Hanya file SVG atau WebP yang diperbolehkan.');
                    }
                },
            ],
        ]);
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $cat = PpobCategory::findOrFail($id);
        $this->editingId      = $id;
        $this->name           = $cat->name;
        $this->color          = $cat->color;
        $this->type           = $cat->type;
        $this->category       = $cat->category ?? '';
        $this->brand          = $cat->brand ?? '';
        $this->cmd            = $cat->cmd;
        $this->inquiry_type   = $cat->inquiry_type ?? '';
        $this->inquiry_sku    = $cat->inquiry_sku ?? '';
        $this->inquiry_provider = $cat->inquiry_provider ?? '';
        $this->initial_brand       = $cat->initial_brand ?? '';
        $this->product_type_filter = $cat->product_type_filter ?? '';
        $this->is_postpaid         = (bool) $cat->is_postpaid;
        $this->is_active      = (bool) $cat->is_active;
        $this->screen_type        = $cat->screen_type ?? 'generic';
        $this->input_label        = $cat->input_label ?? '';
        $this->input_hint         = $cat->input_hint ?? '';
        $this->input_keyboard     = $cat->input_keyboard ?? 'number';
        $this->input_min_length   = $cat->input_min_length;
        $this->input_max_length   = $cat->input_max_length;
        $this->product_layout     = $cat->product_layout ?? 'grid';
        $this->product_columns    = (int) ($cat->product_columns ?? 2);
        $this->show_brand_tabs    = (bool) ($cat->show_brand_tabs ?? true);
        $this->auto_detect_brand  = (bool) ($cat->auto_detect_brand ?? false);
        $this->currentIconUrl = $cat->icon_url;
        $this->icon_image     = null;
        $this->showModal      = true;
    }

    public function removeIcon(): void
    {
        if ($this->editingId && $this->currentIconUrl) {
            $this->deleteIconFile($this->currentIconUrl);
            PpobCategory::where('id', $this->editingId)->update(['icon_url' => null]);
            $this->currentIconUrl = null;
        }
    }

    /**
     * Store uploaded icon — SVG disimpan apa adanya,
     * WebP di-resize ke canvas 128×128 (aspect ratio dijaga, sisa transparan).
     */
    private function storeIconFile(): ?string
    {
        if (!$this->icon_image) return null;

        $ext     = strtolower($this->icon_image->getClientOriginalExtension());
        $name    = uniqid('icon_') . '.' . $ext;
        $destDir = public_path('storage/category-icons');

        if (!is_dir($destDir)) mkdir($destDir, 0755, true);

        $destPath = $destDir . '/' . $name;

        if ($ext === 'svg') {
            // SVG adalah vector — tidak perlu resize
            file_put_contents($destPath, file_get_contents($this->icon_image->getRealPath()));
        } else {
            // WebP — resize ke 128×128 dengan GD, jaga aspect ratio
            $tmpPath = $this->icon_image->getRealPath();
            $src     = @imagecreatefromwebp($tmpPath);

            if ($src === false) {
                // GD gagal baca — simpan apa adanya
                file_put_contents($destPath, file_get_contents($tmpPath));
            } else {
                $origW = imagesx($src);
                $origH = imagesy($src);
                $ratio = min(128 / $origW, 128 / $origH);
                $newW  = max(1, (int) round($origW * $ratio));
                $newH  = max(1, (int) round($origH * $ratio));

                // Canvas 128×128 transparan
                $dst = imagecreatetruecolor(128, 128);
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                imagefilledrectangle($dst, 0, 0, 128, 128, $transparent);

                // Tempel gambar di tengah
                $ox = (int) round((128 - $newW) / 2);
                $oy = (int) round((128 - $newH) / 2);
                imagecopyresampled($dst, $src, $ox, $oy, 0, 0, $newW, $newH, $origW, $origH);

                imagewebp($dst, $destPath, 90);
                imagedestroy($src);
                imagedestroy($dst);
            }
        }

        return '/storage/category-icons/' . $name;
    }

    private function deleteIconFile(?string $iconUrl): void
    {
        if (!$iconUrl) return;
        $path = public_path($iconUrl);
        if (file_exists($path)) @unlink($path);
    }

    public function save(): void
    {
        $this->validate();

        if ($this->icon_image) {
            $this->validateOnly('icon_image', [
                'icon_image' => [
                    'nullable', 'file', 'max:51',
                    function ($attr, $value, $fail) {
                        if (!$value) return;
                        $mime = $value->getMimeType();
                        $ext  = strtolower($value->getClientOriginalExtension());
                        if (!in_array($mime, ['image/svg+xml', 'image/webp']) &&
                            !in_array($ext, ['svg', 'webp'])) {
                            $fail('Hanya file SVG atau WebP yang diperbolehkan.');
                        }
                    },
                ],
            ]);
        }

        $data = [
            'name'          => $this->name,
            'color'         => $this->color,
            'type'          => $this->type,
            'category'      => $this->category ?: null,
            'brand'         => $this->brand ?: null,
            'cmd'           => $this->cmd,
            'inquiry_type'  => $this->inquiry_type ?: null,
            'inquiry_sku'   => $this->inquiry_sku ?: null,
            'inquiry_provider' => $this->inquiry_provider ?: null,
            'initial_brand'       => $this->initial_brand ?: null,
            'product_type_filter' => $this->product_type_filter ?: null,
            'is_postpaid'         => $this->is_postpaid,
            'is_active'     => $this->is_active,
            'screen_type'         => $this->screen_type,
            'input_label'         => $this->input_label ?: null,
            'input_hint'          => $this->input_hint ?: null,
            'input_keyboard'      => $this->input_keyboard,
            'input_min_length'    => $this->input_min_length,
            'input_max_length'    => $this->input_max_length,
            'product_layout'      => $this->product_layout,
            'product_columns'     => $this->product_columns,
            'show_brand_tabs'     => $this->show_brand_tabs,
            'auto_detect_brand'   => $this->auto_detect_brand,
        ];

        if ($this->icon_image) {
            if ($this->editingId) {
                $existing = PpobCategory::find($this->editingId);
                $this->deleteIconFile($existing?->icon_url);
            }
            $data['icon_url'] = $this->storeIconFile();
        }

        if ($this->editingId) {
            PpobCategory::findOrFail($this->editingId)->update($data);
            $this->flashMessage = "Kategori '{$this->name}' berhasil diperbarui.";
        } else {
            $data['sort_order'] = (PpobCategory::where('type', $this->type)->max('sort_order') ?? 0) + 1;
            PpobCategory::create($data);
            $this->flashMessage = "Kategori '{$this->name}' berhasil ditambahkan.";
        }

        $this->showModal  = false;
        $this->icon_image = null;
        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $cat = PpobCategory::findOrFail($id);
        $this->deleteIconFile($cat->icon_url);
        $name = $cat->name;
        $cat->delete();
        $this->flashMessage = "Kategori '{$name}' berhasil dihapus.";
    }

    public function updateFlag(int $id, string $value): void
    {
        PpobCategory::findOrFail($id)->update([
            "product_type_filter" => $value !== "" ? $value : null,
        ]);
    }

    public function reorder(array $ids): void
    {
        foreach ($ids as $index => $id) {
            PpobCategory::where('id', $id)->update(['sort_order' => $index + 1]);
        }
    }

    public function closeModal(): void
    {
        $this->showModal  = false;
        $this->icon_image = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingId      = null;
        $this->name           = '';
        $this->color          = '#1E88E5';
        $this->type           = 'pembelian';
        $this->category       = '';
        $this->brand          = '';
        $this->cmd            = 'prepaid';
        $this->inquiry_type   = '';
        $this->inquiry_sku    = '';
        $this->inquiry_provider = '';
        $this->initial_brand       = '';
        $this->product_type_filter = '';
        $this->is_postpaid         = false;
        $this->is_active      = true;
        $this->screen_type        = 'generic';
        $this->input_label        = '';
        $this->input_hint         = '';
        $this->input_keyboard     = 'number';
        $this->input_min_length   = null;
        $this->input_max_length   = null;
        $this->product_layout     = 'grid';
        $this->product_columns    = 2;
        $this->show_brand_tabs    = true;
        $this->auto_detect_brand  = false;
        $this->currentIconUrl = null;
        $this->icon_image     = null;
        $this->resetValidation();
    }

    public function render()
    {
        $typeOrder = ['pembelian', 'pembayaran', 'keuangan', 'topup_game', 'lainnya'];

        $categories = PpobCategory::orderBy('sort_order')->get();

        $ppob = app(PpobProductService::class);
        $productCounts = [];
        foreach ($categories as $cat) {
            $productCounts[$cat->id] = $ppob->countProducts(
                $cat->cmd ?? 'prepaid',
                null,
                $cat->category
            );
        }

        $groups = $categories
            ->groupBy('type')
            ->sortBy(fn($_, $key) => array_search($key, $typeOrder) !== false
                ? array_search($key, $typeOrder)
                : 99
            );

        return view('livewire.admin.categories.index', [
            'groups'        => $groups,
            'productCounts' => $productCounts,
            'typeLabels' => [
                'pembelian'  => 'Pembelian',
                'pembayaran' => 'Pembayaran',
                'keuangan'   => 'Keuangan',
                'topup_game' => 'Top Up Game',
                'lainnya'    => 'Lainnya',
            ],
        ]);
    }
}
