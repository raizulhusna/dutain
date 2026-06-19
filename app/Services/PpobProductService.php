<?php

namespace App\Services;

use App\Models\DigiflazzProduct;
use App\Models\LoketbayarProduct;
use Illuminate\Support\Collection;

class PpobProductService
{
    // ─── Normalize ───────────────────────────────────────────────────────────

    public function normalizeDigiflazz(DigiflazzProduct $p, ?object $user = null): array
    {
        $data = $p->toArray();
        $data["provider"] = "digiflazz";
        // Alias keys agar Flutter bisa membaca
        $data["coin_reward"] = $data["coins_reward"] ?? 0;
        $data["admin_fee"] = $data["admin"] ?? 0;

        if ($user) {
            $field = $user->getPriceField();
            $base  = $p->$field !== null ? (float) $p->$field : (float) $p->price;
            $data['price'] = $base;

            if ($p->isPromoActive()) {
                $data['is_promo']           = true;
                $data['original_price']     = $base;
                $data['price']              = (float) $p->promo_price;
                $data['promo_end_formatted'] = $p->promo_end?->format('Y-m-d H:i:s');
            } else {
                $data['is_promo']           = false;
                $data['original_price']     = null;
                $data['promo_end_formatted'] = null;
            }
        } else {
            $data['is_promo']           = false;
            $data['original_price']     = null;
            $data['promo_end_formatted'] = null;
        }

        return $data;
    }

    public function normalizeLoketbayar(LoketbayarProduct $p, ?object $user = null): array
    {
        return [
            'id'                    => $p->id,
            'provider'              => 'loketbayar',
            'buyer_sku_code'        => $p->product_code,
            'product_code'          => $p->product_code,
            'product_name'          => $p->custom_name ?? $p->product_name,
            'category'              => $p->category,
            'local_category'        => null,
            'local_subcategory'     => null,
            'brand'                 => $p->operator_name ?? $p->group_name,
            'operator_name'         => $p->operator_name,
            'type'                  => null,
            'seller_name'           => 'loketbayar',
            'price'                 => $p->priceForUser($user),
            'price_bronze'          => null,
            'price_gold'            => null,
            'price_platinum'        => null,
            'promo_price'           => $p->isPromoActive() ? (float) $p->promo_price : null,
            'promo_start'           => $p->promo_start_date,
            'promo_end'             => $p->promo_end_date,
            'coins_reward'          => 0,
            'coin_reward'           => 0,
            'admin'                 => (float) $p->admin,
            'admin_fee'             => (float) $p->admin,
            'commission'            => (float) $p->fee,
            'buyer_product_status'  => $p->is_active,
            'seller_product_status' => $p->is_active,
            'unlimited_stock'       => true,
            'stock'                 => 0,
            'multi'                 => false,
            'start_cut_off'         => null,
            'end_cut_off'           => null,
            'desc'                  => null,
            'cmd'                   => $p->cmd,
            'token_listrik'         => (bool) $p->token_listrik,
            'skip_inquiry'          => (bool) $p->skip_inquiry,
            'is_promo'              => $p->isPromoActive(),
            'original_price'        => $p->isPromoActive() ? ($user ? (function() use ($p, $user) {
                $level = $user->level ?? 'bronze';
                $tierMap = ['bronze' => 'price_level_1', 'gold' => 'price_level_2', 'platinum' => 'price_level_3', 'special' => 'price_specia'];
                $col = $tierMap[$level] ?? 'price_level_1';
                return (float) ($p->{$col} ?? $p->price);
            })() : (float) $p->price) : null,
            'promo_end_formatted'   => $p->promo_end_date?->format('Y-m-d H:i:s'),
            'created_at'            => $p->created_at,
            'updated_at'            => $p->updated_at,
        ];
    }

    // ─── Unified queries ─────────────────────────────────────────────────────

    public function getCategories(string $cmd): Collection
    {
        $df = DigiflazzProduct::active()->where('cmd', $cmd)
            ->selectRaw('COALESCE(local_category, category) as cat')
            ->pluck('cat');

        $lb = LoketbayarProduct::active()->where('cmd', $cmd)
            ->pluck('category');

        return $df->merge($lb)->filter()->unique()->sort()->values();
    }

    public function getBrands(string $cmd, ?string $categoryCode, ?string $legacyCategory, ?string $productTypeFilter = null): array
    {
        // Digiflazz brands
        $dfQuery = DigiflazzProduct::active()->where('cmd', $cmd);
        $dfQuery = $this->applyDigiflazzCategoryFilter($dfQuery, $categoryCode, $legacyCategory);
        $dfBrands = $dfQuery->select('brand')->distinct()->orderBy('brand')
            ->pluck('brand')->filter()->values();

        // Loket Bayar brands
        $lbQuery = LoketbayarProduct::active()->where('cmd', $cmd);
        $lbCategory = $this->resolveLbCategory($categoryCode, $legacyCategory);
        if ($lbCategory) {
            $lbQuery->where('category', $lbCategory);
            $this->applyLbGroupFilter($lbQuery, $lbCategory, $cmd);
            $this->applyLbProductTypeFilter($lbQuery, $productTypeFilter ?? $legacyCategory);
        }
        if (in_array(strtoupper($lbCategory), ['PULSA', 'PAKET DATA', 'PAKET TELPON', 'TOPUP GAME'])) {
            $lbBrands = $lbQuery->whereNotNull('operator_name')
                ->select('operator_name')->distinct()->orderBy('operator_name')
                ->pluck('operator_name')->filter()->values();
        } else {
            $lbBrands = $lbQuery->select('group_name')->distinct()->orderBy('group_name')
                ->pluck('group_name')->filter()->values();
        }

        return [
            'digiflazz'  => $dfBrands,
            'loketbayar' => $lbBrands,
            'merged'     => $dfBrands->merge($lbBrands)->unique()->sort()->values(),
        ];
    }

    public function getProducts(
        string $cmd,
        ?string $categoryCode,
        ?string $legacyCategory,
        ?string $brand,
        ?string $brandCode,
        ?string $search,
        ?object $user,
        ?string $productTypeFilter = null,
        bool $tokenListrik = false
    ): Collection {
        // ── Digiflazz ──
        $dfQuery = DigiflazzProduct::active()->where('cmd', $cmd);
        if ($tokenListrik) {
            $dfQuery->where('token_listrik', true);
        } else {
            $dfQuery = $this->applyDigiflazzCategoryFilter($dfQuery, $categoryCode, $legacyCategory);
        }

        $effectiveDfBrand = $brand;
        if (!$effectiveDfBrand && $brandCode) {
            $effectiveDfBrand = DigiflazzProduct::active()->where('cmd', $cmd)
                ->whereRaw("LOWER(REPLACE(REPLACE(REPLACE(brand,'&',' '),'/',' '),'+',' ')) = ?", [
                    str_replace('_', ' ', strtolower($brandCode))
                ])->value('brand');
        }
        if ($effectiveDfBrand) {
            $dfQuery->where('brand', $effectiveDfBrand);
        }
        if ($search) {
            $dfQuery->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('buyer_sku_code', 'like', "%{$search}%")
                  ->orWhere('desc', 'like', "%{$search}%");
            });
        }

        $dfProducts = collect($dfQuery->orderBy('price')->get()
            ->map(fn ($p) => $this->normalizeDigiflazz($p, $user))->all());

        // ── Loket Bayar ──
        $lbQuery    = LoketbayarProduct::active()->where('cmd', $cmd);
        if ($tokenListrik) {
            $lbQuery->where('token_listrik', true);
            $lbCategory = null;
        } else {
            $lbCategory = $this->resolveLbCategory($categoryCode, $legacyCategory);
            if ($lbCategory) {
                $lbQuery->where('category', $lbCategory);
                $this->applyLbGroupFilter($lbQuery, $lbCategory, $cmd);
                $this->applyLbProductTypeFilter($lbQuery, $productTypeFilter ?? $legacyCategory);
            }
        }

        $effectiveLbBrand = $brand;
        if (!$effectiveLbBrand && $brandCode) {
            $effectiveLbBrand = LoketbayarProduct::active()->where('cmd', $cmd)
                ->whereRaw("LOWER(REPLACE(REPLACE(REPLACE(group_name,'&',' '),'/',' '),'+',' ')) = ?", [
                    str_replace('_', ' ', strtolower($brandCode))
                ])->value('group_name');
        }
        if ($effectiveLbBrand) {
            if (in_array(strtoupper($lbCategory), ['PULSA', 'PAKET DATA', 'PAKET TELPON', 'TOPUP GAME'])) {
                $lbQuery->where('operator_name', $effectiveLbBrand);
            } else {
                $lbQuery->where('group_name', $effectiveLbBrand);
            }
        }
        if ($search) {
            $lbQuery->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        $lbProducts = collect($lbQuery->orderBy('price')->get()
            ->map(fn ($p) => $this->normalizeLoketbayar($p, $user))->all());

        return $dfProducts->merge($lbProducts)->sortBy('price')->values();
    }

    public function findByCode(string $code, ?string $provider = null): ?object
    {
        if ($provider === 'loketbayar') {
            return LoketbayarProduct::where('product_code', $code)->first();
        }

        if ($provider === 'digiflazz') {
            return DigiflazzProduct::where('buyer_sku_code', $code)->first();
        }

        // Auto-detect: try Digiflazz first, then Loket Bayar
        return DigiflazzProduct::where('buyer_sku_code', $code)->first()
            ?? LoketbayarProduct::where('product_code', $code)->first();
    }

    // ─── Category helpers ────────────────────────────────────────────────────

    public function applyDigiflazzCategoryFilter($query, ?string $categoryCode, ?string $legacyCategory)
    {
        $code = $this->normalizeCode($categoryCode);

        if (!$code && $legacyCategory) {
            $code = $this->mapLegacyCategoryToCode($legacyCategory);
        }

        switch ($code) {
            case 'etoll':
                return $query->where('category', 'E-Money')->where('local_category', 'E-Toll');
            case 'ojol':
                return $query->where('category', 'E-Money')->where('local_category', 'Saldo Ojol');
            case 'emoney':
                return $query->where('category', 'E-Money')
                             ->whereNotIn('local_category', ['E-Toll', 'Saldo Ojol']);
            default:
                if ($code) {
                    $query->where(function ($q) use ($legacyCategory, $code) {
                        $q->whereRaw("LOWER(REPLACE(COALESCE(local_category,category),' ','_')) = ?", [$code])
                          ->orWhere('local_category', $legacyCategory)
                          ->orWhere(function ($fb) use ($legacyCategory) {
                              $fb->whereNull('local_category')->where('category', $legacyCategory);
                          });
                    });
                }
                return $query;
        }
    }

    public function countProducts(string $cmd, ?string $categoryCode, ?string $legacyCategory): int
    {
        $dfQuery = DigiflazzProduct::active()->where('cmd', $cmd);
        $dfQuery = $this->applyDigiflazzCategoryFilter($dfQuery, $categoryCode, $legacyCategory);
        $dfCount = $dfQuery->count();

        $lbCount = 0;
        $lbCategory = $this->resolveLbCategory($categoryCode, $legacyCategory);
        if ($lbCategory) {
            $lbQuery = LoketbayarProduct::active()->where('cmd', $cmd);
            $lbQuery->where('category', $lbCategory);
            $this->applyLbGroupFilter($lbQuery, $lbCategory, $cmd);
            $lbCount = $lbQuery->count();
        }

        return $dfCount + $lbCount;
    }

        private function applyLbGroupFilter($query, ?string $lbCategory, string $cmd): void
    {
        if ($lbCategory === 'PLN' && $cmd === 'prepaid') {
            $query->where('group_name', 'PLNPREPAID');
        } elseif (in_array(strtoupper($lbCategory), ['PULSA', 'PAKET DATA', 'PAKET TELPON', 'TOPUP GAME'])) {
            $query->where('group_name', '!=', 'PLNPREPAID');
        }
    }

    private function applyLbProductTypeFilter($query, ?string $filter): void
    {
        // $filter is either a product_type_filter flag (e.g. 'pulsa_reguler')
        // or a legacy category name (e.g. 'Pulsa') for backwards compatibility.
        $legacyMap = [
            'Pulsa'       => 'pulsa_reguler',
            'Paket Data'  => 'paket_data',
            'Paket Telpon'=> 'paket_telfon',
            'Paket SMS'   => 'paket_sms',
            'Voucher'     => 'voucher',
            'Masa Aktif'  => 'masa_aktif',
        ];
        $resolved = $legacyMap[$filter] ?? null;
        if ($resolved) {
            $query->where('product_type', $resolved);
        }
    }

        private function resolveLbCategory(?string $categoryCode, ?string $legacyCategory): ?string
    {
        $map = [
            'PLN'                => 'PLN',
            'Token PLN'          => 'Token PLN',
            'Token Listrik'      => 'PLN',
            'PLN Prabayar'       => 'PLN',
            'PLN Pascabayar'     => 'PLN',
            'Pulsa'              => 'PULSA',
            'Paket Data'         => 'PAKET DATA',
            'Paket Telpon'       => 'Paket Telpon',
            'Paket SMS'          => 'PULSA',
            'Masa Aktif'         => 'PULSA',
            'Voucher'            => 'PULSA',
            'PDAM'               => 'PDAM',
            'Tagihan Listrik'    => 'TAGIHAN',
            'Tagihan Internet'   => 'TAGIHAN',
            'Telepon Pascabayar' => 'TAGIHAN',
            'TV Kabel'           => 'TAGIHAN',
            'BPJS'               => 'TAGIHAN',
            'Transfer Bank'      => 'TRANSFER',
            'TopUp Game'         => 'TOPUP GAME',
            'TOPUP GAME'         => 'TOPUP GAME',
            'Topup Game'         => 'TOPUP GAME',
            'E-Wallet'           => 'E-WALLET',
            'E-Money'            => 'EWALLET',
            'Saldo Ojol'         => 'EWALLET',
            'E-Toll'             => 'EWALLET',
        ];

        if ($legacyCategory && isset($map[$legacyCategory])) {
            return $map[$legacyCategory];
        }

        return $categoryCode ? strtoupper($categoryCode) : null;
    }

    // ─── Code helpers (kept public so controller can call them) ──────────────

    public function normalizeCode(?string $value): ?string
    {
        if ($value === null) return null;
        $value = strtolower(trim($value));
        if ($value === '') return null;
        $value = str_replace(['&', '/', '+'], ' ', $value);
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        return trim($value, '_') ?: null;
    }

    public function mapLegacyCategoryToCode(?string $category, ?string $brand = null, ?string $initialBrand = null): ?string
    {
        $cat  = strtoupper(trim((string) $category));
        $br   = strtoupper(trim((string) $brand));
        $init = strtoupper(trim((string) $initialBrand));

        if ($cat === 'E-WALLET')  return 'emoney';
        if ($cat === 'E-TOLL')     return 'etoll';
        if ($cat === 'SALDO OJOL') return 'ojol';

        if ($cat === 'E-MONEY') {
            foreach (['TOLL', 'TAPCASH', 'BRIZZI'] as $kw) {
                if (str_contains($br, $kw) || str_contains($init, $kw)) return 'etoll';
            }
            foreach (['GRAB', 'GO PAY', 'GOPAY'] as $kw) {
                if (str_contains($br, $kw) || str_contains($init, $kw)) return 'ojol';
            }
            return 'emoney';
        }

        return $this->normalizeCode($category);
    }
}
