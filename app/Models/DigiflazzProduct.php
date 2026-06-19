<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DigiflazzProduct extends Model
{
    protected $fillable = [
        'buyer_sku_code',
        'product_name',
        'category',
        'local_category',
        'local_subcategory',
        'brand',
        'type',
        'seller_name',
        'price',
        'price_bronze',
        'price_gold',
        'price_platinum',
        'price_specia',
        'promo_price',
        'promo_start',
        'promo_end',
        'coins_reward',
        'admin',
        'commission',
        'buyer_product_status',
        'seller_product_status',
        'unlimited_stock',
        'stock',
        'multi',
        'start_cut_off',
        'end_cut_off',
        'desc',
        'cmd',
        'token_listrik',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'price_bronze' => 'decimal:2',
        'price_gold' => 'decimal:2',
        'price_platinum' => 'decimal:2',
        'price_specia' => 'decimal:2',
        'promo_price' => 'decimal:2',
        'promo_start' => 'datetime',
        'promo_end' => 'datetime',
        'admin' => 'decimal:2',
        'commission' => 'decimal:2',
        'buyer_product_status' => 'boolean',
        'seller_product_status' => 'boolean',
        'unlimited_stock' => 'boolean',
        'multi' => 'boolean',
        'stock' => 'integer',
        'coins_reward' => 'integer',
        'token_listrik' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $product) {
            $product->token_listrik = $product->cmd === 'prepaid'
                && (strtoupper((string) $product->category) === 'PLN'
                    || strtoupper((string) $product->brand) === 'PLN');
        });
    }

    /**
     * Check if promo is currently active for this product
     */
    public function isPromoActive(): bool
    {
        if ($this->promo_price === null) return false;
        $now = now();
        if ($this->promo_start && $now->lt($this->promo_start)) return false;
        if ($this->promo_end && $now->gt($this->promo_end)) return false;
        return true;
    }

    public function scopeActive($query)
    {
        return $query->where('buyer_product_status', true)
                     ->where('seller_product_status', true);
    }

    public function scopePrepaid($query)
    {
        return $query->where('cmd', 'prepaid');
    }

    public function scopePasca($query)
    {
        return $query->where('cmd', 'pasca');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByBrand($query, string $brand)
    {
        return $query->where('brand', $brand);
    }
}
