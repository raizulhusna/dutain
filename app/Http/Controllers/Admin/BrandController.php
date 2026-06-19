<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DigiflazzProduct;

class BrandController extends Controller
{
    public function index()
    {
        $brands = DigiflazzProduct::query()
            ->selectRaw('brand')
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('SUM(CASE WHEN buyer_product_status = 1 AND seller_product_status = 1 THEN 1 ELSE 0 END) as active_products')
            ->selectRaw('COUNT(DISTINCT category) as total_categories')
            ->whereNotNull('brand')
            ->where('brand', '!=', '')
            ->groupBy('brand')
            ->orderBy('brand')
            ->get();

        return view('admin.brands.index', compact('brands'));
    }
}
