<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpobCategory extends Model
{
    protected $fillable = [
        'name', 'icon', 'icon_url', 'color', 'type', 'category', 'product_type_filter', 'brand',
        'cmd', 'inquiry_type', 'inquiry_sku', 'inquiry_provider', 'initial_brand', 'is_postpaid',
        'sort_order', 'is_active',
        'screen_type', 'input_label', 'input_hint', 'input_keyboard',
        'input_min_length', 'input_max_length',
        'product_layout', 'product_columns', 'show_brand_tabs', 'auto_detect_brand',
    ];

    protected function casts(): array
    {
        return [
            'is_postpaid' => 'boolean',
            'is_active'   => 'boolean',
            'sort_order'  => 'integer',
            'input_min_length'  => 'integer',
            'input_max_length'  => 'integer',
            'product_columns'   => 'integer',
            'show_brand_tabs'   => 'boolean',
            'auto_detect_brand' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePembelian($query)
    {
        return $query->where('type', 'pembelian');
    }

    public function scopePembayaran($query)
    {
        return $query->where('type', 'pembayaran');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }
}
