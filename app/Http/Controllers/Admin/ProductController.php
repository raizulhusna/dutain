<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigiflazzProduct;
use App\Models\LoketbayarProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    private function categoryOptions(): array
    {
        $defaults = [
            'Pulsa', 'Paket Data', 'Token Listrik', 'Pulsa Transfer', 'Paket Telpon', 'Voucher Game', 'Voucher TV',
            'Tagihan Listrik', 'BPJS', 'PDAM', 'Tagihan Internet', 'Telepon Pascabayar', 'TV Kabel',
            'E-Money', 'Saldo Ojol', 'E-Toll', 'Google Play', 'Spotify', 'Netflix', 'Telegram', 'TikTok', 'Voucher Lainnya', 'Lainnya',
            'PLN Prabayar', 'PLN Pascabayar',
        ];

        $existing = DigiflazzProduct::query()
            ->selectRaw('COALESCE(local_category, category) as ui_category')
            ->pluck('ui_category')
            ->filter()
            ->all();

        $merged = array_merge($defaults, $existing);
        $unique = array_values(array_unique($merged));
        sort($unique);

        return $unique;
    }

    public function index(Request $request)
    {
        $query = DigiflazzProduct::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('buyer_sku_code', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        if ($category = $request->get('category')) {
            $query->where(function ($q) use ($category) {
                $q->where('local_category', $category)
                  ->orWhere(function ($fallback) use ($category) {
                      $fallback->whereNull('local_category')->where('category', $category);
                  });
            });
        }

        if ($brand = $request->get('brand')) {
            $query->where('brand', $brand);
        }

        if ($request->has('status')) {
            $query->where('buyer_product_status', $request->get('status') ? true : false);
        }

        $products = $query->orderByRaw('COALESCE(local_category, category) asc')->orderBy('brand')->orderBy('product_name')->get();

        $categories = DigiflazzProduct::selectRaw('COALESCE(local_category, category) as ui_category')
            ->distinct()
            ->orderBy('ui_category')
            ->pluck('ui_category');
        $brands = DigiflazzProduct::select('brand')->distinct()->orderBy('brand')->pluck('brand');
        $categoryOptions = $this->categoryOptions();

        $totalProducts = DigiflazzProduct::count();
        $activeProducts = DigiflazzProduct::where('buyer_product_status', true)->count();

        return view('admin.products.index', compact('products', 'categories', 'brands', 'totalProducts', 'activeProducts', 'categoryOptions'));
    }

    public function edit(DigiflazzProduct $product)
    {
        $categoryOptions = $this->categoryOptions();

        return view('admin.products.edit', compact('product', 'categoryOptions'));
    }

    public function update(Request $request, DigiflazzProduct $product)
    {
        $data = $request->validate([
            'price' => 'required|numeric|min:0',
            'price_bronze' => 'nullable|numeric|min:0',
            'price_gold' => 'nullable|numeric|min:0',
            'price_platinum' => 'nullable|numeric|min:0',
            'local_category' => 'nullable|string|max:100',
            'promo_price' => 'nullable|numeric|min:0',
            'promo_start' => 'nullable|date',
            'promo_end' => 'nullable|date|after_or_equal:promo_start',
            'coins_reward' => 'nullable|integer|min:0',
            'admin' => 'nullable|numeric|min:0',
            'buyer_product_status' => 'required|boolean',
        ]);

        $data['local_category'] = filled($data['local_category'] ?? null) ? trim($data['local_category']) : null;

        $product->update($data);

        return redirect()->route('admin.products.index', $request->only(['category', 'brand', 'search']))
            ->with('success', "Produk {$product->product_name} berhasil diperbarui.");
    }

    public function bulkPrice(Request $request)
    {
        $request->validate([
            'category' => 'required|string',
            'margin_type' => 'required|in:fixed,percent',
            'margin_value' => 'required|numeric|min:0',
        ]);

        $query = DigiflazzProduct::whereRaw('COALESCE(local_category, category) = ?', [$request->category]);

        if ($request->margin_type === 'fixed') {
            $query->update([
                'price_bronze' => DB::raw("price + {$request->margin_value}"),
                'price_gold' => DB::raw("price + " . ($request->margin_value * 0.9)),
                'price_platinum' => DB::raw("price + " . ($request->margin_value * 0.8)),
            ]);
        } else {
            $factor = $request->margin_value / 100;
            $query->update([
                'price_bronze' => DB::raw("price * (1 + {$factor})"),
                'price_gold' => DB::raw("price * (1 + " . ($factor * 0.9) . ")"),
                'price_platinum' => DB::raw("price * (1 + " . ($factor * 0.8) . ")"),
            ]);
        }

        $count = DigiflazzProduct::whereRaw('COALESCE(local_category, category) = ?', [$request->category])->count();

        return redirect()->route('admin.products.index', ['category' => $request->category])
            ->with('success', "Harga {$count} produk kategori {$request->category} berhasil diperbarui.");
    }

    public function sync(Request $request)
    {
        try {
            $data = $request->validate([
                'cmd' => 'nullable|in:prepaid,pasca',
                'category' => 'nullable|string|max:100',
                'brand' => 'nullable|string|max:100',
            ]);

            $cmd = $data['cmd'] ?? 'prepaid';
            $category = filled($data['category'] ?? null) ? trim($data['category']) : null;
            $brand = filled($data['brand'] ?? null) ? trim($data['brand']) : null;

            $service = app(\App\Services\DigiflazzService::class);
            $result = $service->syncProducts($cmd, $category, $brand);

            if (!empty($result['errors'])) {
                return redirect()->route('admin.products.index')->with('error', 'Gagal sinkronisasi: ' . $result['errors']);
            }

            $targetParts = [];
            $targetParts[] = strtoupper($cmd);
            if ($category) {
                $targetParts[] = 'kategori ' . $category;
            }
            if ($brand) {
                $targetParts[] = 'brand ' . $brand;
            }

            $targetLabel = implode(' | ', $targetParts);

            return redirect()->route('admin.products.index')->with('success', "Sinkronisasi {$targetLabel} berhasil. {$result['synced']} produk diproses.");
        } catch (\Throwable $e) {
            return redirect()->route('admin.products.index')->with('error', 'Gagal sinkronisasi: ' . $e->getMessage());
        }
    }

    public function bulkLevelPricing(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string',
            'bronze_markup' => 'required|numeric|min:0',
            'gold_markup' => 'required|numeric|min:0',
            'platinum_markup' => 'required|numeric|min:0',
        ]);

        $updated = DigiflazzProduct::whereRaw('COALESCE(local_category, category) = ?', [$data['category']])->update([
            'price_bronze' => DB::raw('price + ' . (float) $data['bronze_markup']),
            'price_gold' => DB::raw('price + ' . (float) $data['gold_markup']),
            'price_platinum' => DB::raw('price + ' . (float) $data['platinum_markup']),
        ]);

        return redirect()->route('admin.products.index')->with('success', "{$updated} produk kategori {$data['category']} berhasil diperbarui harga levelnya.");
    }

    public function bulkMoveCategory(Request $request)
    {
        $data = $request->validate([
            'source_category' => 'required|string|max:100',
            'target_category' => 'required|string|max:100|different:source_category',
        ]);

        $updated = DigiflazzProduct::whereRaw('COALESCE(local_category, category) = ?', [$data['source_category']])
            ->update([
                'local_category' => trim($data['target_category']),
            ]);

        return redirect()->route('admin.products.index')->with('success', "{$updated} produk berhasil dipindahkan dari kategori {$data['source_category']} ke {$data['target_category']}.");
    }

    public function moveSelected(Request $request)
    {
        $data = $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'integer|exists:digiflazz_products,id',
            'target_category' => 'required|string|max:100',
        ]);

        $targetCategory = trim($data['target_category']);

        $updated = DigiflazzProduct::whereIn('id', $data['product_ids'])
            ->update([
                'local_category' => $targetCategory,
            ]);

        return redirect()->route('admin.products.index')->with('success', "{$updated} produk terpilih berhasil dipindahkan ke kategori {$targetCategory}.");
    }

    public function bulkStatus(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string',
            'buyer_product_status' => 'required|boolean',
        ]);

        $updated = DigiflazzProduct::whereRaw('COALESCE(local_category, category) = ?', [$data['category']])->update([
            'buyer_product_status' => (bool) $data['buyer_product_status'],
        ]);

        $statusLabel = $data['buyer_product_status'] ? 'aktif' : 'nonaktif';

        return redirect()->route('admin.products.index')->with('success', "{$updated} produk kategori {$data['category']} berhasil diubah menjadi {$statusLabel}.");
    }

    public function bulkDeleteByCategory(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|string',
        ]);

        $deleted = DigiflazzProduct::whereRaw('COALESCE(local_category, category) = ?', [$data['category']])->delete();

        return redirect()->route('admin.products.index')->with('success', "{$deleted} produk kategori {$data['category']} berhasil dihapus.");
    }

    public function toggleStatus(DigiflazzProduct $product)
    {
        $product->update(['buyer_product_status' => !$product->buyer_product_status]);

        return response()->json([
            'status'  => $product->fresh()->buyer_product_status,
            'message' => 'Status produk diperbarui.',
        ]);
    }

    public function toggleLoketbayarStatus(int $id)
    {
        $product = LoketbayarProduct::findOrFail($id);
        $product->update(['is_active' => !$product->is_active]);

        return response()->json([
            'status'  => $product->fresh()->is_active,
            'message' => 'Status produk diperbarui.',
        ]);
    }

    public function loketbayar(Request $request)
    {
        $query = LoketbayarProduct::query();

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('group_name', 'like', "%{$search}%");
            });
        }

        if ($category = $request->get('category')) {
            $query->where('category', $category);
        }

        if ($request->has('status')) {
            $query->where('is_active', (bool) $request->get('status'));
        }

        $products = $query->orderBy('category')->orderBy('product_name')->get();

        $categories  = LoketbayarProduct::select('category')->distinct()->orderBy('category')->pluck('category');
        $totalProducts  = LoketbayarProduct::count();
        $activeProducts = LoketbayarProduct::where('is_active', true)->count();

        return view('admin.products.loketbayar', compact('products', 'categories', 'totalProducts', 'activeProducts'));
    }
}
