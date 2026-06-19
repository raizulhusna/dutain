<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PpobCategory;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $pembelian = PpobCategory::where('type', 'pembelian')->ordered()->get();
        $pembayaran = PpobCategory::where('type', 'pembayaran')->ordered()->get();

        return view('admin.categories.index', compact('pembelian', 'pembayaran'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'icon' => 'nullable|string|max:50',
            'color' => 'required|string|max:7',
            'type' => 'required|in:pembelian,pembayaran',
            'category' => 'nullable|string|max:100',
            'brand' => 'nullable|string|max:100',
            'cmd' => 'required|string|max:20',
            'inquiry_type' => 'nullable|string|max:20',
            'initial_brand' => 'nullable|string|max:100',
            'is_postpaid' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_postpaid'] = $request->boolean('is_postpaid');
        $data['is_active'] = $request->boolean('is_active', true);

        $maxSort = PpobCategory::where('type', $data['type'])->max('sort_order') ?? 0;
        $data['sort_order'] = $maxSort + 1;

        PpobCategory::create($data);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(PpobCategory $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, PpobCategory $category)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'icon' => 'nullable|string|max:50',
            'color' => 'required|string|max:7',
            'type' => 'required|in:pembelian,pembayaran',
            'category' => 'nullable|string|max:100',
            'brand' => 'nullable|string|max:100',
            'cmd' => 'required|string|max:20',
            'inquiry_type' => 'nullable|string|max:20',
            'initial_brand' => 'nullable|string|max:100',
            'is_postpaid' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $data['is_postpaid'] = $request->boolean('is_postpaid');
        $data['is_active'] = $request->boolean('is_active', true);

        $category->update($data);

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(PpobCategory $category)
    {
        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:ppob_categories,id',
        ]);

        foreach ($request->ids as $index => $id) {
            PpobCategory::where('id', $id)->update(['sort_order' => $index + 1]);
        }

        return response()->json(['message' => 'Urutan berhasil diperbarui']);
    }
}
