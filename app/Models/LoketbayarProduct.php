<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoketbayarProduct extends Model
{
    protected $table = 'loketbayar_products';

    protected $fillable = [
        'product_code',
        'product_name',
        'category',
        'group_name',
        'operator_name',
        'product_type',
        'custom_name',
        'price',
        'price_level_1', 'price_level_2',
        'price_level_3',
        'price_specia',
        'custom_price',
        'admin',
        'fee',
        'promo_price',
        'promo_start_date',
        'promo_end_date',
        'is_active',
        'cmd',
        'token_listrik',
        'skip_inquiry',
    ];

    protected $casts = [
        'price'            => 'decimal:2',
        'price_level_1', 'price_level_1'    => 'decimal:2',
        'price_level_2'    => 'decimal:2',
        'price_level_3'    => 'decimal:2',
        'price_specia'     => 'decimal:2',
        'admin'            => 'decimal:2',
        'fee'              => 'decimal:2',
        'custom_price'     => 'decimal:2',
        'promo_price'      => 'decimal:2',
        'promo_start_date' => 'date:Y-m-d',
        'promo_end_date'   => 'date:Y-m-d',
        'is_active'        => 'boolean',
        'token_listrik'    => 'boolean',
        'skip_inquiry'     => 'boolean',
        'is_active'        => 'boolean',
        'token_listrik'    => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $product) {
            $category  = strtoupper((string) $product->category);
            $group     = strtoupper((string) $product->group_name);
            $isPlnLike = str_contains($category, 'PLN')
                          || str_contains($category, 'TOKEN LISTRIK')
                          || str_contains($group, 'PLN')
                          || str_contains($group, 'TOKEN LISTRIK');
            $product->token_listrik = $product->cmd === 'prepaid' && $isPlnLike;
        });
    }

    
    /**
     * Harga sesuai level user.
     * Precedence: custom_price > price_level_X (sesuai level) > price.
     */
    public function priceForUser(?object $user = null): float
    {
        // Promo aktif → pakai promo_price (override semua tier)
        if ($this->isPromoActive()) {
            return (float) $this->promo_price;
        }
        $level = $user?->level ?? 'bronze';
        $tierMap = [
            'bronze'   => 'price_level_1',
            'gold'     => 'price_level_2',
            'platinum' => 'price_level_3',
            'special'  => 'price_specia',
        ];
        $col = $tierMap[$level] ?? 'price_level_1';
        $tier = $this->{$col};
        if ($tier !== null && (float) $tier > 0) {
            return (float) $tier;
        }
        if ($this->custom_price !== null && (float) $this->custom_price > 0) {
            return (float) $this->custom_price;
        }
        return (float) $this->price;
    }

    public function isPromoActive(): bool
    {
        if ($this->promo_price === null || (float) $this->promo_price <= 0) {
            return false;
        }
        $now = now();
        if ($this->promo_start_date && $now->lt($this->promo_start_date)) return false;
        if ($this->promo_end_date && $now->gt($this->promo_end_date)) return false;
        return true;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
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
}
