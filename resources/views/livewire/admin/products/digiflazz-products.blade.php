<div>

    @once
    <style>
        .lb-toast {
            position: fixed; bottom: 28px; right: 28px; z-index: 9999;
            background: #111827; color: #fff; font-size: 13px; font-weight: 500;
            padding: 12px 20px; border-radius: 10px; box-shadow: 0 8px 30px rgba(0,0,0,.25);
            display: flex; align-items: center; gap: 8px;
            opacity: 0; transform: translateY(12px);
            transition: opacity .3s ease, transform .3s ease;
            pointer-events: none; max-width: 360px;
        }
        .lb-toast .fa-check-circle { color: #34d399; }
        .lb-toast--show { opacity: 1; transform: translateY(0); }
    </style>
    @endonce

    {{-- ── Stats / Sync toolbar ── --}}
    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-body py-3 px-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:10px;">

                <div class="d-flex align-items-center" style="gap:8px;">
                    <span style="font-size:12px; font-weight:700; color:#374151; white-space:nowrap;">
                        <i class="fas fa-sync me-1 text-primary"></i> Produk Digiflazz
                    </span>
                    <div style="width:1px; height:20px; background:#e5e7eb;"></div>
                    <span class="dt-badge">Total: {{ number_format($totalProducts) }}</span>
                    <span class="dt-badge">Aktif: {{ number_format($activeProducts) }}</span>
                    <span class="dt-badge">Nonaktif: {{ number_format($totalProducts - $activeProducts) }}</span>
                </div>

                <div class="d-flex" style="gap:8px;">
                    <button wire:click="openAddModal()"
                            class="btn btn-sm btn-success" style="font-size:11.5px; padding:4px 14px;">
                        <i class="fas fa-plus me-1"></i> Tambah Produk
                    </button>
                    <button wire:click="toggleAllStatus()"
                            wire:loading.attr="disabled" wire:target="toggleAllStatus"
                            class="btn btn-sm {{ ($allActive ?? false) ? 'btn-warning' : 'btn-outline-success' }}"
                            style="font-size:11.5px; padding:4px 14px;">
                        @if($allActive ?? false)
                            <i class="fas fa-toggle-off me-1"></i> Nonaktifkan Semua
                        @else
                            <i class="fas fa-toggle-on me-1"></i> Aktifkan Semua
                        @endif
                    </button>
                    <button wire:click="openSyncModal()"
                            class="btn btn-sm btn-dark" style="font-size:11.5px; padding:4px 14px;">
                        <i class="fas fa-sync me-1"></i> Sinkronisasi Digiflazz
                    </button>
                </div>

            </div>
        </div>
    </div>

    {{-- ── Data Table ── --}}
    <x-admin.data-table
        title="Manajemen Produk Digiflazz"
        :paginator="$products"
        :col-count="12"
        no-results-text="Tidak ada produk ditemukan."
        search-placeholder="Cari SKU, nama, brand…"
    >

        {{-- Filters --}}
        <x-slot:filters>
            <div class="col-auto">
                <select wire:model.live="filterCategory"
                        class="form-select form-select-sm" style="font-size:11.5px; min-width:145px; max-width:170px;">
                    <option value="">Semua Kategori</option>
                    @foreach($bulkCategories as $cat)
                        <option value="{{ $cat['value'] }}">{{ $cat['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select wire:model.live="filterBrand"
                        class="form-select form-select-sm" style="font-size:11.5px; min-width:120px; max-width:150px;">
                    <option value="">Semua Brand</option>
                    @foreach($brands as $b)
                        <option value="{{ $b }}">{{ $b }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select wire:model.live="filterCmd"
                        class="form-select form-select-sm" style="font-size:11.5px; min-width:110px;">
                    <option value="">Semua Tipe</option>
                    <option value="prepaid">Prepaid</option>
                    <option value="pasca">Pascabayar</option>
                </select>
            </div>
            <div class="col-auto">
                <select wire:model.live="filterStatus"
                        class="form-select form-select-sm" style="font-size:11.5px; min-width:110px;">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
        </x-slot:filters>

        {{-- Reset link --}}
        @if($search || $filterCategory || $filterBrand || $filterCmd || $filterStatus)
            <x-slot:resetLink>
                <a href="#"
                   wire:click.prevent="$set('search',''); $set('filterCategory',''); $set('filterBrand',''); $set('filterCmd',''); $set('filterStatus','');"
                   style="font-size:11px; color:#ef4444; text-decoration:none;">
                    <i class="fas fa-times me-1"></i> Reset filter
                </a>
            </x-slot:resetLink>
        @endif

        {{-- Table head --}}
        <x-slot:thead>
            <tr>
                <th style="width:36px; text-align:center; padding:7px 8px;">
                    <input type="checkbox"
                           wire:click="toggleSelectAll()"
                           {{ $selectAll ? 'checked' : '' }}
                           title="{{ $selectAll ? 'Batalkan semua' : 'Pilih semua halaman ini' }}"
                           style="cursor:pointer; accent-color:#fff; width:13px; height:13px;">
                </th>
                <th style="width:36px;">#</th>
                <th>SKU</th>
                <th>Produk</th>
                <th>Kategori</th>
                <th>Brand</th>
                <th class="text-end">Modal</th>
                <th class="text-end">Bronze</th>
                <th class="text-end">Gold</th>
                <th class="text-end">Platinum</th>
                <th class="text-end">Special</th>
                <th class="text-center">Status</th>
                <th class="text-center">Aksi</th>
            </tr>
        </x-slot:thead>

        {{-- Table body --}}
        <x-slot:tbody>
            @forelse($products as $i => $product)
            @php $isSelected = in_array((string) $product->id, $selected); @endphp
            <tr wire:key="dg-{{ $product->id }}"
                style="{{ $isSelected ? 'background:#f0f4ff !important;' : '' }}">

                {{-- Checkbox --}}
                <td class="text-center" style="padding:5px 8px;">
                    <input type="checkbox"
                           wire:model.live="selected"
                           value="{{ $product->id }}"
                           data-row-cb="{{ $product->id }}"
                           style="cursor:pointer; accent-color:#111827; width:13px; height:13px;">
                </td>

                {{-- # --}}
                <td class="text-muted">{{ $products->firstItem() + $i }}</td>

                {{-- SKU --}}
                <td><span class="dt-code">{{ $product->buyer_sku_code }}</span></td>

                {{-- Produk --}}
                <td style="max-width:230px;">
                    <div style="font-size:11.5px; font-weight:500; line-height:1.3;">
                        {{ $product->product_name }}
                    </div>
                    @if($product->cmd === 'pasca')
                        <span class="dt-badge" style="font-size:10px; margin-top:2px;">pasca</span>
                    @endif
                </td>

                {{-- Kategori --}}
                <td>
                    @php $cat = $product->local_category ?: $product->category; @endphp
                    @if($cat)
                        <span class="dt-badge">{{ $cat }}</span>
                    @else
                        <span class="text-muted" style="font-size:11px;">—</span>
                    @endif
                </td>

                {{-- Brand --}}
                <td style="font-size:11.5px;">{{ $product->brand ?: '—' }}</td>

                {{-- Modal --}}
                @php $hp = $product->cmd === 'pasca' ? (float)$product->admin : (float)$product->price; @endphp
                <td class="text-end" style="white-space:nowrap;">
                    <input type="text"
                        value="{{ number_format($hp, 0, ',', '.') }}"
                        x-data
                        x-on:focus="$el.select()"
                        x-on:keydown.enter.prevent="$el.blur()"
                        x-on:change="$wire.updateModal({{ $product->id }}, $el.value)"
                        style="width:90px; text-align:right; font-size:11px; font-weight:600;
                               border:1px solid #d1d5db; border-radius:4px;
                               padding:3px 6px; color:#1e293b; background:#fff;">
                </td>

                {{-- Bronze --}}
                <td class="text-end" style="white-space:nowrap;">
                    <input type="text"
                        value="{{ number_format($product->price_bronze ?? 0, 0, ',', '.') }}"
                        x-data
                        x-on:focus="$el.select()"
                        x-on:keydown.enter.prevent="$el.blur()"
                        x-on:change="$wire.updatePriceBronze({{ $product->id }}, $el.value)"
                        style="width:90px; text-align:right; font-size:11px;
                               border:1px solid #d1d5db; border-radius:4px;
                               padding:3px 6px; color:#1e293b; background:#fff;">
                </td>

                {{-- Gold --}}
                <td class="text-end" style="white-space:nowrap;">
                    <input type="text"
                        value="{{ number_format($product->price_gold ?? 0, 0, ',', '.') }}"
                        x-data
                        x-on:focus="$el.select()"
                        x-on:keydown.enter.prevent="$el.blur()"
                        x-on:change="$wire.updatePriceGold({{ $product->id }}, $el.value)"
                        style="width:90px; text-align:right; font-size:11px;
                               border:1px solid #d1d5db; border-radius:4px;
                               padding:3px 6px; color:#1e293b; background:#fff;">
                </td>

                {{-- Platinum --}}
                <td class="text-end" style="white-space:nowrap;">
                    <input type="text"
                        value="{{ number_format($product->price_platinum ?? 0, 0, ',', '.') }}"
                        x-data
                        x-on:focus="$el.select()"
                        x-on:keydown.enter.prevent="$el.blur()"
                        x-on:change="$wire.updatePricePlatinum({{ $product->id }}, $el.value)"
                        style="width:90px; text-align:right; font-size:11px;
                               border:1px solid #d1d5db; border-radius:4px;
                               padding:3px 6px; color:#1e293b; background:#fff;">
                </td>

                {{-- Special --}}
                <td class="text-end" style="white-space:nowrap;">
                    <input type="text"
                        value="{{ number_format($product->price_specia ?? 0, 0, ',', '.') }}"
                        x-data
                        x-on:focus="$el.select()"
                        x-on:keydown.enter.prevent="$el.blur()"
                        x-on:change="$wire.updatePriceSpecia({{ $product->id }}, $el.value)"
                        style="width:90px; text-align:right; font-size:11px;
                               border:1px solid #d1d5db; border-radius:4px;
                               padding:3px 6px; color:#1e293b; background:#fff;">
                </td>

                {{-- Status toggle --}}
                <td class="text-center">
                    <label class="dt-switch"
                           title="{{ $product->buyer_product_status ? 'Nonaktifkan' : 'Aktifkan' }}">
                        <input type="checkbox"
                               {{ $product->buyer_product_status ? 'checked' : '' }}
                               wire:click="toggleStatus({{ $product->id }})"
                               wire:loading.attr="disabled">
                        <span class="dt-slider"></span>
                    </label>
                </td>

                {{-- Aksi --}}
                <td class="text-center">
                    <a href="{{ route('admin.products.edit', $product) }}"
                       class="btn btn-sm btn-primary"
                       style="font-size:11px; padding:2px 8px;">
                        Edit
                    </a>
                </td>

            </tr>
            @empty
            <tr>
                <td colspan="13" class="text-center text-muted py-5" style="font-size:12px;">
                    <i class="fas fa-box-open mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                    Tidak ada produk ditemukan.
                </td>
            </tr>
            @endforelse
        </x-slot:tbody>

    </x-admin.data-table>

    {{-- ── Fixed bulk action bar (sama persis dengan Loket Bayar) ── --}}
    @if(count($selected) > 0)
    <div style="position:fixed; bottom:0; left:0; right:0; z-index:1050;
                background:#111827; color:#fff;
                padding:10px 20px;
                display:flex; align-items:center; gap:10px; flex-wrap:wrap;
                box-shadow:0 -3px 12px rgba(0,0,0,.3);">

        <span style="font-size:12px; font-weight:700; white-space:nowrap; color:#fff;">
            <i class="fas fa-check-square me-1" style="color:#9ca3af;"></i>
            {{ count($selected) }} produk dipilih
        </span>

        <div style="width:1px; height:20px; background:#374151; flex-shrink:0;"></div>

        {{-- Pindah Kategori --}}
        <span style="font-size:11.5px; color:#9ca3af; white-space:nowrap;">Pindah ke kategori:</span>
        <select wire:model.live="bulkTargetCategory"
                style="font-size:12px; border:1px solid #374151; background:#1f2937; color:#fff;
                       padding:4px 10px; border-radius:4px; cursor:pointer; min-width:170px; outline:none;">
            <option value="">— Pilih Kategori —</option>
            @foreach($bulkCategories as $cat)
                <option value="{{ $cat['value'] }}">{{ $cat['label'] }}</option>
            @endforeach
        </select>

        <button wire:click="bulkMoveCategory()"
                wire:loading.attr="disabled" wire:target="bulkMoveCategory"
                @disabled(empty($bulkTargetCategory))
                style="background:#fff; color:#111827; border:none;
                       padding:5px 16px; border-radius:4px;
                       font-size:12px; font-weight:700; cursor:pointer;
                       opacity:{{ empty($bulkTargetCategory) ? '0.35' : '1' }};
                       transition:opacity .15s; white-space:nowrap;">
            <span wire:loading.remove wire:target="bulkMoveCategory">
                <i class="fas fa-exchange-alt me-1"></i> Pindahkan
            </span>
            <span wire:loading wire:target="bulkMoveCategory">
                <i class="fas fa-circle-notch fa-spin me-1"></i> Memproses…
            </span>
        </button>

        <div style="width:1px; height:20px; background:#374151; flex-shrink:0;"></div>

        {{-- Pindah Operator (Brand) --}}
        <span style="font-size:11.5px; color:#9ca3af; white-space:nowrap;">Pindah ke operator:</span>
        <select wire:model.live="bulkTargetBrand"
                style="font-size:12px; border:1px solid #374151; background:#1f2937; color:#fff;
                       padding:4px 10px; border-radius:4px; cursor:pointer; min-width:150px; outline:none;">
            <option value="">— Pilih Operator —</option>
            @foreach($brands as $b)
                <option value="{{ $b }}">{{ $b }}</option>
            @endforeach
        </select>

        <button wire:click="bulkMoveBrand()"
                wire:loading.attr="disabled" wire:target="bulkMoveBrand"
                @disabled(empty($bulkTargetBrand))
                style="background:#fff; color:#111827; border:none;
                       padding:5px 16px; border-radius:4px;
                       font-size:12px; font-weight:700; cursor:pointer;
                       opacity:{{ empty($bulkTargetBrand) ? '0.35' : '1' }};
                       transition:opacity .15s; white-space:nowrap;">
            <span wire:loading.remove wire:target="bulkMoveBrand">
                <i class="fas fa-exchange-alt me-1"></i> Pindahkan
            </span>
            <span wire:loading wire:target="bulkMoveBrand">
                <i class="fas fa-circle-notch fa-spin me-1"></i> Memproses…
            </span>
        </button>

        <div style="width:1px; height:20px; background:#374151; flex-shrink:0;"></div>

        <button wire:click="openBulkPricingModal()"
                class="btn btn-sm btn-primary" style="font-size:11.5px; padding:4px 12px;">
            Set Harga
        </button>

        <button wire:click="openPromoModal()"
                class="btn btn-sm btn-warning" style="font-size:11.5px; padding:4px 12px;">
            Set Promo
        </button>

        <button wire:click="bulkSetStatus(true)"
                style="background:#22c55e; color:#fff; border:none;
                       padding:5px 12px; border-radius:4px;
                       font-size:11.5px; cursor:pointer; white-space:nowrap;">
            <i class="fas fa-check me-1"></i> Aktifkan
        </button>

        <button wire:click="bulkSetStatus(false)"
                style="background:#6b7280; color:#fff; border:none;
                       padding:5px 12px; border-radius:4px;
                       font-size:11.5px; cursor:pointer; white-space:nowrap;">
            <i class="fas fa-ban me-1"></i> Nonaktifkan
        </button>

        <button wire:click="bulkDeleteSelected()"
                wire:confirm="Hapus {{ count($selected) }} produk? Tindakan ini tidak dapat dibatalkan."
                class="btn btn-sm btn-danger" style="font-size:11.5px; padding:4px 12px;">
            Hapus ({{ count($selected) }})
        </button>

        <button wire:click="clearSelected()"
                style="background:transparent; color:#9ca3af; border:1px solid #374151;
                       padding:5px 12px; border-radius:4px; font-size:12px; cursor:pointer;
                       margin-left:auto; white-space:nowrap; transition:color .15s;"
                onmouseover="this.style.color='#fff'; this.style.borderColor='#6b7280';"
                onmouseout="this.style.color='#9ca3af'; this.style.borderColor='#374151';">
            <i class="fas fa-times me-1"></i> Batalkan
        </button>

    </div>
    @endif

    {{-- ─────────── Modals ─────────── --}}

    {{-- Set Harga Modal --}}
    @if($showBulkPricingModal)
    <div style="position:fixed; inset:0; z-index:1060; display:flex; align-items:center; justify-content:center;">
        <div wire:click="closeBulkPricingModal()" style="position:absolute; inset:0; background:rgba(0,0,0,.5);"></div>
        <div style="position:relative; background:#fff; border-radius:14px; width:100%; max-width:460px; box-shadow:0 24px 64px rgba(0,0,0,.18); margin:16px; z-index:1;">

            {{-- Header --}}
            <div style="padding:18px 24px 14px; border-bottom:1px solid #f1f5f9; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <div style="font-size:14px; font-weight:700; color:#111827;">Set Harga Bulk</div>
                    <div style="font-size:11px; color:#6b7280; margin-top:1px;">{{ count($selected) }} produk dipilih</div>
                </div>
                <button wire:click="closeBulkPricingModal()" style="background:none; border:none; font-size:22px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">&times;</button>
            </div>

            {{-- Body --}}
            <div style="padding:20px 24px; display:flex; flex-direction:column; gap:18px;">

                {{-- Formula info --}}
                <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 14px; font-size:12px; color:#1d4ed8; display:flex; align-items:center; gap:8px;">
                    <i class="fas fa-info-circle" style="opacity:.8;"></i>
                    <span>Harga Jual = <strong>Harga Modal</strong> + <strong>Margin</strong></span>
                </div>

                {{-- Satuan margin --}}
                <div>
                    <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:8px;">Satuan Margin</div>
                    <div style="display:inline-flex; border:1px solid #e5e7eb; border-radius:8px; overflow:hidden;">
                        <button type="button" wire:click="$set('bulkPricingMode','percentage')"
                            style="background:{{ $bulkPricingMode === 'percentage' ? '#111827' : '#f9fafb' }}; color:{{ $bulkPricingMode === 'percentage' ? '#fff' : '#9ca3af' }}; border:none; padding:7px 18px; font-size:13px; font-weight:700; cursor:pointer; transition:all .15s;">
                            %
                        </button>
                        <button type="button" wire:click="$set('bulkPricingMode','fixed')"
                            style="background:{{ $bulkPricingMode === 'fixed' ? '#111827' : '#f9fafb' }}; color:{{ $bulkPricingMode === 'fixed' ? '#fff' : '#9ca3af' }}; border:none; border-left:1px solid #e5e7eb; padding:7px 16px; font-size:11px; font-weight:700; cursor:pointer; transition:all .15s;">
                            Rp
                        </button>
                    </div>
                </div>

                {{-- Margin per level --}}
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <div style="font-size:11px; font-weight:600; color:#374151;">Margin per Level <span style="color:#9ca3af; font-weight:500;">(kosongkan untuk lewati level)</span></div>

                    @foreach([1 => 'Bronze', 2 => 'Gold', 3 => 'Platinum'] as $lvl => $label)
                        @php $field = 'bulkPricingValue' . $lvl; @endphp
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:64px; font-size:12px; font-weight:600; color:#374151;">{{ $label }}</div>
                            <div style="flex:1; display:flex; border:1px solid #d1d5db; border-radius:8px; overflow:hidden; background:#fff;">
                                <span style="display:flex; align-items:center; padding:0 10px; background:#f9fafb; color:#6b7280; font-size:11px; border-right:1px solid #e5e7eb; white-space:nowrap;">
                                    Modal +
                                </span>
                                <input wire:model.live="{{ $field }}" type="number" placeholder="0" min="0" step="any"
                                    style="flex:1; border:none; padding:8px 12px; font-size:14px; font-weight:600; color:#111827; outline:none; background:transparent;">
                                <span style="display:flex; align-items:center; padding:0 12px; background:#f9fafb; color:#6b7280; font-size:12px; font-weight:700; border-left:1px solid #e5e7eb;">
                                    {{ $bulkPricingMode === 'percentage' ? '%' : 'Rp' }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div style="width:64px; font-size:12px; font-weight:600; color:#374151;">Specia</div>
                        <div style="flex:1; display:flex; border:1px solid #d1d5db; border-radius:8px; overflow:hidden; background:#fff;">
                            <span style="display:flex; align-items:center; padding:0 10px; background:#f9fafb; color:#6b7280; font-size:11px; border-right:1px solid #e5e7eb; white-space:nowrap;">
                                Modal +
                            </span>
                            <input wire:model.live="bulkPricingValueSpecia" type="number" placeholder="0" min="0" step="any"
                                style="flex:1; border:none; padding:8px 12px; font-size:14px; font-weight:600; color:#111827; outline:none; background:transparent;">
                            <span style="display:flex; align-items:center; padding:0 12px; background:#f9fafb; color:#6b7280; font-size:12px; font-weight:700; border-left:1px solid #e5e7eb;">
                                {{ $bulkPricingMode === 'percentage' ? '%' : 'Rp' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Preview formula --}}
                @if($bulkPricingValue1 !== '' || $bulkPricingValue2 !== '' || $bulkPricingValue3 !== '' || $bulkPricingValueSpecia !== '')
                <div style="background:#f0fdf4; border-radius:8px; padding:10px 14px; font-size:12px; color:#15803d; display:flex; flex-direction:column; gap:4px;">
                    @php $unit = $bulkPricingMode === 'percentage' ? '%' : 'Rp'; @endphp
                    @foreach([1 => ['label' => 'Bronze', 'val' => $bulkPricingValue1], 2 => ['label' => 'Gold', 'val' => $bulkPricingValue2], 3 => ['label' => 'Platinum', 'val' => $bulkPricingValue3], 4 => ['label' => 'Specia', 'val' => $bulkPricingValueSpecia]] as $item)
                        @if($item['val'] !== '')
                            <div style="display:flex; align-items:center; gap:8px;">
                                <i class="fas fa-calculator" style="opacity:.7;"></i>
                                <span>
                                    {{ $item['label'] }}: Harga Modal +
                                    @if($bulkPricingMode === 'percentage')
                                        <strong>{{ $item['val'] }}%</strong> dari Modal
                                    @else
                                        <strong>Rp {{ number_format((float)$item['val'], 0, ',', '.') }}</strong>
                                    @endif
                                </span>
                            </div>
                        @endif
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Footer --}}
            <div style="padding:14px 24px 18px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:8px;">
                <button wire:click="closeBulkPricingModal()" class="btn btn-sm btn-secondary" style="font-size:12px; padding:7px 18px;">Batal</button>
                <button wire:click="saveBulkPricing()" wire:loading.attr="disabled" wire:target="saveBulkPricing"
                    class="btn btn-sm btn-primary" style="font-size:12px; font-weight:700; padding:7px 20px;">
                    <span wire:loading.remove wire:target="saveBulkPricing">Terapkan ke {{ count($selected) }} produk</span>
                    <span wire:loading wire:target="saveBulkPricing"><i class="fas fa-circle-notch fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Set Promo Modal --}}
    @if($showPromoModal)
    <div style="position:fixed; inset:0; z-index:1060; display:flex; align-items:center; justify-content:center;">
        <div wire:click="closePromoModal()"
             style="position:absolute; inset:0; background:rgba(0,0,0,.5);"></div>
        <div style="position:relative; background:#fff; border-radius:14px; width:100%; max-width:440px;
                    box-shadow:0 24px 64px rgba(0,0,0,.18); margin:16px; z-index:1;">

            <div style="padding:18px 24px 14px; border-bottom:1px solid #f1f5f9;
                        display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <div style="font-size:14px; font-weight:700; color:#111827;">Set Promo</div>
                    <div style="font-size:11px; color:#6b7280; margin-top:1px;">{{ count($selected) }} produk dipilih</div>
                </div>
                <button wire:click="closePromoModal()"
                        style="background:none; border:none; font-size:22px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">×</button>
            </div>

            <div style="padding:20px 24px; display:flex; flex-direction:column; gap:18px;">

                {{-- Nilai + Rp/% toggle --}}
                <div>
                    <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:8px;">
                        {{ $bulkPromoType === 'fixed' ? 'Harga Promo' : 'Persentase Diskon' }}
                    </div>
                    <div style="display:flex; border:1px solid #d1d5db; border-radius:8px; overflow:hidden; background:#fff;">
                        <input wire:model="bulkPromoValue" type="number" placeholder="0" min="0"
                               style="flex:1; border:none; padding:9px 12px; font-size:15px; font-weight:600; color:#111827; outline:none; background:transparent;">
                        <div style="display:flex; border-left:1px solid #e5e7eb;">
                            <button type="button" wire:click="$set('bulkPromoType','fixed')"
                                style="background:{{ $bulkPromoType === 'fixed' ? '#111827' : '#f9fafb' }}; color:{{ $bulkPromoType === 'fixed' ? '#fff' : '#9ca3af' }}; border:none; padding:0 13px; font-size:11px; font-weight:700; cursor:pointer; transition:all .15s;">
                                Rp
                            </button>
                            <button type="button" wire:click="$set('bulkPromoType','percentage')"
                                style="background:{{ $bulkPromoType === 'percentage' ? '#111827' : '#f9fafb' }}; color:{{ $bulkPromoType === 'percentage' ? '#fff' : '#9ca3af' }}; border:none; border-left:1px solid #e5e7eb; padding:0 13px; font-size:14px; font-weight:700; cursor:pointer; transition:all .15s;">
                                %
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Periode --}}
                <div>
                    <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:8px;">Periode Promo</div>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <input wire:model="bulkPromoStart" type="date"
                               style="flex:1; font-size:12px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                        <span style="color:#9ca3af; font-size:13px; flex-shrink:0;">→</span>
                        <input wire:model="bulkPromoEnd" type="date"
                               style="flex:1; font-size:12px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                    </div>
                </div>

                {{-- Preview --}}
                @if($bulkPromoValue !== '')
                <div style="background:#fefce8; border-radius:8px; padding:10px 14px; font-size:12px; color:#92400e; display:flex; align-items:flex-start; gap:8px;">
                    <i class="fas fa-tag" style="margin-top:1px; opacity:.7;"></i>
                    <span>
                        @if($bulkPromoType === 'fixed')
                            Harga promo <strong>Rp {{ number_format((float)$bulkPromoValue, 0, ',', '.') }}</strong>
                        @else
                            Diskon <strong>{{ $bulkPromoValue }}%</strong> dari harga asli masing-masing produk
                        @endif
                        @if($bulkPromoEnd)
                            · berlaku hingga <strong>{{ \Carbon\Carbon::parse($bulkPromoEnd)->format('d M Y') }}</strong>
                        @endif
                    </span>
                </div>
                @endif

            </div>

            <div style="padding:14px 24px 18px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:8px;">
                <button wire:click="closePromoModal()"
                        class="btn btn-sm btn-secondary" style="font-size:12px; padding:7px 18px;">
                    Batal
                </button>
                <button wire:click="savePromo()"
                        wire:loading.attr="disabled" wire:target="savePromo"
                        class="btn btn-sm btn-success" style="font-size:12px; font-weight:700; padding:7px 20px;">
                    <span wire:loading.remove wire:target="savePromo">
                        Set Promo ke {{ count($selected) }} produk
                    </span>
                    <span wire:loading wire:target="savePromo">
                        <i class="fas fa-circle-notch fa-spin"></i>
                    </span>
                </button>
            </div>

        </div>
    </div>
    @endif

    {{-- Add Product Modal --}}
    @if($showAddModal)
    <div style="position:fixed; inset:0; z-index:1060; display:flex; align-items:center; justify-content:center;">
        <div wire:click="$set('showAddModal', false)"
             style="position:absolute; inset:0; background:rgba(0,0,0,.5);"></div>
        <div style="position:relative; background:#fff; border-radius:14px; width:100%; max-width:520px;
                    box-shadow:0 24px 64px rgba(0,0,0,.18); margin:16px; z-index:1; max-height:90vh; overflow-y:auto;">

            <div style="padding:18px 24px 14px; border-bottom:1px solid #f1f5f9;
                        display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; background:#fff; z-index:2;">
                <div>
                    <div style="font-size:14px; font-weight:700; color:#111827;">Tambah Produk Digiflazz</div>
                    <div style="font-size:11px; color:#6b7280; margin-top:1px;">Produk manual (tidak melalui sinkronisasi)</div>
                </div>
                <button wire:click="$set('showAddModal', false)"
                        style="background:none; border:none; font-size:22px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">×</button>
            </div>

            <div style="padding:20px 24px; display:flex; flex-direction:column; gap:16px;">

                {{-- Tipe --}}
                <div>
                    <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">Tipe Produk</div>
                    <div style="display:flex; background:#f3f4f6; border-radius:8px; padding:3px; gap:2px;">
                        <button type="button" wire:click="$set('newCmd','prepaid')"
                            style="flex:1; background:{{ $newCmd === 'prepaid' ? '#111827' : 'transparent' }}; color:{{ $newCmd === 'prepaid' ? '#fff' : '#374151' }}; border:none; border-radius:6px; padding:7px 0; font-size:12px; font-weight:600; cursor:pointer; transition:all .15s;">
                            Prepaid
                        </button>
                        <button type="button" wire:click="$set('newCmd','pasca')"
                            style="flex:1; background:{{ $newCmd === 'pasca' ? '#111827' : 'transparent' }}; color:{{ $newCmd === 'pasca' ? '#fff' : '#374151' }}; border:none; border-radius:6px; padding:7px 0; font-size:12px; font-weight:600; cursor:pointer; transition:all .15s;">
                            Pascabayar
                        </button>
                    </div>
                </div>

                {{-- SKU & Nama --}}
                <div style="display:flex; gap:12px;">
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">
                            Buyer SKU Code <span style="color:#ef4444;">*</span>
                        </div>
                        <input wire:model.live="newSku" type="text" placeholder="cth: xld10"
                               style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                        @error('newSku') <div style="font-size:11px; color:#ef4444; margin-top:3px;">{{ $message }}</div> @enderror
                    </div>
                    <div style="flex:2;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">
                            Nama Produk <span style="color:#ef4444;">*</span>
                        </div>
                        <input wire:model="newName" type="text" placeholder="cth: XL Direct 10.000"
                               style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                        @error('newName') <div style="font-size:11px; color:#ef4444; margin-top:3px;">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Kategori & Brand --}}
                <div style="display:flex; gap:12px;">
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">
                            Kategori Digiflazz <span style="color:#ef4444;">*</span>
                        </div>
                        <input wire:model="newCategory" type="text" placeholder="cth: Pulsa"
                               style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                        @error('newCategory') <div style="font-size:11px; color:#ef4444; margin-top:3px;">{{ $message }}</div> @enderror
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">
                            Brand / Operator <span style="color:#ef4444;">*</span>
                        </div>
                        <input wire:model="newBrand" type="text" placeholder="cth: XL"
                               style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                        @error('newBrand') <div style="font-size:11px; color:#ef4444; margin-top:3px;">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Local Category --}}
                <div>
                    <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">
                        Kategori Lokal <span style="color:#9ca3af; font-weight:400;">(opsional)</span>
                    </div>
                    <select wire:model="newLocalCategory"
                            style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; background:#fff; outline:none;">
                        <option value="">— Pilih kategori lokal —</option>
                        @foreach($bulkCategories as $cat)
                            <option value="{{ $cat['value'] }}">{{ $cat['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Harga --}}
                <div style="display:flex; gap:12px;">
                    @if($newCmd === 'prepaid')
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">Harga Dasar (Rp)</div>
                        <input wire:model.live="newPrice" type="number" placeholder="0" min="0"
                               style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                    </div>
                    @else
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">Biaya Admin (Rp)</div>
                        <input wire:model.live="newAdmin" type="number" placeholder="0" min="0"
                               style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                    </div>
                    @endif
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:6px;">Coins Reward</div>
                        <input wire:model="newCoinsReward" type="number" placeholder="Auto" min="0"
                               style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;">
                    </div>
                </div>

                {{-- Harga Per Tier --}}
                <div>
                    <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:8px;">
                        Harga Tier <span style="color:#9ca3af; font-weight:400;">(kosongkan = otomatis dari harga dasar)</span>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <div style="flex:1; text-align:center;">
                            <div style="font-size:10px; color:#9ca3af; margin-bottom:4px; font-weight:600;">BRONZE +5%</div>
                            <input wire:model="newPriceBronze" type="number" placeholder="Auto" min="0"
                                   style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:7px 8px; color:#111827; box-sizing:border-box; outline:none; text-align:center;">
                        </div>
                        <div style="flex:1; text-align:center;">
                            <div style="font-size:10px; color:#9ca3af; margin-bottom:4px; font-weight:600;">GOLD +3%</div>
                            <input wire:model="newPriceGold" type="number" placeholder="Auto" min="0"
                                   style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:7px 8px; color:#111827; box-sizing:border-box; outline:none; text-align:center;">
                        </div>
                        <div style="flex:1; text-align:center;">
                            <div style="font-size:10px; color:#9ca3af; margin-bottom:4px; font-weight:600;">PLATINUM +0%</div>
                            <input wire:model="newPricePlatinum" type="number" placeholder="Auto" min="0"
                                   style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:7px 8px; color:#111827; box-sizing:border-box; outline:none; text-align:center;">
                        </div>
                        <div style="flex:1; text-align:center;">
                            <div style="font-size:10px; color:#9ca3af; margin-bottom:4px; font-weight:600;">SPECIA =Harga</div>
                            <input wire:model="newPriceSpecia" type="number" placeholder="Auto" min="0"
                                   style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:7px 8px; color:#111827; box-sizing:border-box; outline:none; text-align:center;">
                        </div>
                    </div>
                </div>

                {{-- Status --}}
                <div style="display:flex; align-items:center; gap:10px; padding:10px 14px; background:#f9fafb; border-radius:8px;">
                    <input type="checkbox" wire:model="newIsActive" id="newIsActiveDf"
                           style="width:16px; height:16px; cursor:pointer; accent-color:#111827;">
                    <label for="newIsActiveDf" style="font-size:13px; font-weight:600; color:#374151; cursor:pointer; margin:0;">
                        Produk aktif
                    </label>
                    <span style="font-size:11px; color:#9ca3af;">(buyer & seller status)</span>
                </div>

            </div>

            <div style="padding:14px 24px 18px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:8px; position:sticky; bottom:0; background:#fff; z-index:2;">
                <button wire:click="$set('showAddModal', false)"
                        class="btn btn-sm btn-secondary" style="font-size:12px; padding:7px 18px;">
                    Batal
                </button>
                <button wire:click="saveNewProduct()"
                        wire:loading.attr="disabled" wire:target="saveNewProduct"
                        class="btn btn-sm btn-success" style="font-size:12px; font-weight:700; padding:7px 20px;">
                    <span wire:loading.remove wire:target="saveNewProduct">
                        <i class="fas fa-plus me-1"></i> Simpan Produk
                    </span>
                    <span wire:loading wire:target="saveNewProduct">
                        <i class="fas fa-circle-notch fa-spin"></i>
                    </span>
                </button>
            </div>

        </div>
    </div>
    @endif

    {{-- Sync Modal --}}
    @if($showSyncModal)
    <div style="position:fixed; inset:0; z-index:1060; display:flex; align-items:center; justify-content:center;">
        <div wire:click="$set('showSyncModal', false)"
             style="position:absolute; inset:0; background:rgba(0,0,0,.5);"></div>
        <div style="position:relative; background:#fff; border-radius:14px; width:100%; max-width:500px;
                    box-shadow:0 24px 64px rgba(0,0,0,.18); margin:16px; z-index:1;">

            <div style="padding:18px 24px 14px; border-bottom:1px solid #f1f5f9;
                        display:flex; align-items:center; justify-content:space-between;">
                <div style="font-size:14px; font-weight:700; color:#111827;">Sinkronisasi Digiflazz</div>
                <button wire:click="$set('showSyncModal', false)"
                        style="background:none; border:none; font-size:22px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">×</button>
            </div>

            <div style="padding:20px 24px; display:flex; flex-direction:column; gap:16px;">

                <div>
                    <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:8px;">Tipe Produk</div>
                    <select wire:model.live="syncCmd"
                            style="width:100%; font-size:13px; border:1px solid #d1d5db; border-radius:8px; padding:8px 12px; color:#111827; background:#fff; outline:none;">
                        <option value="prepaid">Prepaid</option>
                        <option value="pasca">Pasca</option>
                        <option value="all">Semua (Prepaid + Pasca)</option>
                    </select>
                </div>

                @if($syncCmd !== 'all')
                <div style="display:flex; gap:12px;">
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:8px;">
                            Kategori <span style="font-weight:400; color:#9ca3af;">(opsional)</span>
                        </div>
                        <input type="text" wire:model.live="syncCategory"
                               style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;"
                               placeholder="cth: pulsa">
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151; margin-bottom:8px;">
                            Brand <span style="font-weight:400; color:#9ca3af;">(opsional)</span>
                        </div>
                        <input type="text" wire:model.live="syncBrand"
                               style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:8px; padding:8px 10px; color:#111827; box-sizing:border-box; outline:none;"
                               placeholder="cth: TELKOMSEL">
                    </div>
                </div>
                @endif

                {{-- Payload preview --}}
                @php
                    $preview = ['cmd' => $syncCmd, 'username' => config('services.digiflazz.username')];
                    if ($syncCmd !== 'all' && filled($syncCategory)) $preview['category'] = $syncCategory;
                    if (filled($syncBrand))                          $preview['brand']    = $syncBrand;
                @endphp
                <div>
                    <div style="font-size:11px; color:#9ca3af; margin-bottom:4px;">Preview Payload</div>
                    <pre style="background:#f3f4f6; border:1px solid #e5e7eb; border-radius:6px; padding:10px 12px; font-size:11px; margin:0; color:#374151;">{{ json_encode($preview, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>

                @if($syncResult)
                <div style="background:{{ str_starts_with($syncResult, 'Error') ? '#fef2f2' : '#f0fdf4' }};
                            border:1px solid {{ str_starts_with($syncResult, 'Error') ? '#fecaca' : '#bbf7d0' }};
                            border-radius:8px; padding:10px 14px; font-size:12px;
                            color:{{ str_starts_with($syncResult, 'Error') ? '#991b1b' : '#15803d' }};">
                    <i class="fas {{ str_starts_with($syncResult, 'Error') ? 'fa-exclamation-triangle' : 'fa-check-circle' }} me-1"></i>
                    {{ $syncResult }}
                </div>
                @endif

            </div>

            <div style="padding:14px 24px 18px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:8px;">
                <button wire:click="$set('showSyncModal', false)"
                        class="btn btn-sm btn-secondary" style="font-size:12px; padding:7px 18px;">
                    Tutup
                </button>
                <button wire:click="runSync()"
                        wire:loading.attr="disabled" wire:target="runSync"
                        style="background:#111827; color:#fff; border:none;
                               padding:7px 20px; border-radius:6px;
                               font-size:12px; font-weight:700; cursor:pointer;">
                    <span wire:loading.remove wire:target="runSync">
                        <i class="fas fa-sync me-1"></i> Mulai Sinkronisasi
                    </span>
                    <span wire:loading wire:target="runSync">
                        <i class="fas fa-circle-notch fa-spin me-1"></i> Menyinkronkan…
                    </span>
                </button>
            </div>

        </div>
    </div>
    @endif

    @script
    <script>
        Livewire.on('toast', ({ message }) => {
            if (!message) return;
            const t = document.createElement('div');
            t.className = 'lb-toast';
            t.innerHTML = '<i class="fas fa-check-circle me-2"></i>' + message;
            document.body.appendChild(t);
            requestAnimationFrame(() => t.classList.add('lb-toast--show'));
            setTimeout(() => {
                t.classList.remove('lb-toast--show');
                setTimeout(() => t.remove(), 400);
            }, 3500);
        });

        let lastCheckedId = null;
        document.addEventListener('click', function (e) {
            const cb = e.target;
            if (!cb.matches('input[type="checkbox"][data-row-cb]')) return;
            const id = cb.dataset.rowCb;
            if (e.shiftKey && lastCheckedId !== null && lastCheckedId !== id) {
                e.preventDefault();
                e.stopImmediatePropagation();
                const allCbs = [...document.querySelectorAll('input[type="checkbox"][data-row-cb]')];
                const lastIdx = allCbs.findIndex(c => c.dataset.rowCb === lastCheckedId);
                const currIdx = allCbs.findIndex(c => c.dataset.rowCb === id);
                if (lastIdx === -1 || currIdx === -1) { lastCheckedId = id; return; }
                const [from, to] = lastIdx < currIdx ? [lastIdx, currIdx] : [currIdx, lastIdx];
                const rangeIds = allCbs.slice(from, to + 1).map(c => c.dataset.rowCb);
                $wire.call('shiftSelect', rangeIds);
            } else {
                lastCheckedId = id;
            }
        }, true);
    </script>
    @endscript

</div>
