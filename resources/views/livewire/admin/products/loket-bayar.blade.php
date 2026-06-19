<div>

    @once
        <style>
            .lb-toast {
                position: fixed;
                bottom: 28px;
                right: 28px;
                z-index: 9999;
                background: #111827;
                color: #fff;
                font-size: 13px;
                font-weight: 500;
                padding: 12px 20px;
                border-radius: 10px;
                box-shadow: 0 8px 30px rgba(0, 0, 0, .25);
                display: flex;
                align-items: center;
                gap: 8px;
                opacity: 0;
                transform: translateY(12px);
                transition: opacity .3s ease, transform .3s ease;
                pointer-events: none;
                max-width: 360px;
            }

            .lb-toast .fa-check-circle {
                color: #34d399;
            }

            .lb-toast--show {
                opacity: 1;
                transform: translateY(0);
            }

            /* Hide Livewire global loading bar/progress indicator */
            [wire\:loading]:not([wire\:target]),
            .livewire-loading,
            [aria-label="Livewire loading"],
            [role="progressbar"] { display: none !important; }
            
            /* Hide Livewire progress bar element */
            .livewire-progress-bar,
            [data-component="livewire-progress-bar"] { display: none !important; }

        </style>
    @endonce

    @section('breadcrumb')
        <li class="breadcrumb-item">Produk</li>
        <li class="breadcrumb-item active">Loket Bayar</li>
    @endsection

    {{-- ── Toolbar: Import & Delete ── --}}
    <div class="card mb-3 border-0 shadow-sm">
        <div class="card-body py-3 px-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:10px;">

                {{-- Left: Import --}}
                <div class="d-flex align-items-center flex-wrap" style="gap:8px;">
                    <span style="font-size:12px; font-weight:700; color:#374151; white-space:nowrap;">
                        <i class="fas fa-file-import me-1 text-primary"></i> Import Produk
                    </span>
                    <div style="width:1px; height:20px; background:#e5e7eb;"></div>
                    <button type="button" wire:click="openAddModal()" class="btn btn-sm btn-success"
                        style="font-size:11.5px; padding:4px 12px;">
                        <i class="fas fa-plus me-1"></i> Tambah Produk
                    </button>
                    <div style="width:1px; height:20px; background:#e5e7eb;"></div>
                    <a href="{{ route('admin.products.loketbayar.template') }}" class="btn btn-sm btn-secondary"
                        style="font-size:11.5px; padding:4px 12px;">
                        <i class="fas fa-download me-1"></i> Template CSV
                    </a>
                    <label class="btn btn-sm btn-primary"
                        style="font-size:11.5px; padding:4px 12px; margin:0; cursor:pointer;">
                        <i class="fas fa-upload me-1"></i>
                        @if($importReady)
                            Ganti File
                        @else
                            Pilih File CSV
                        @endif
                        <input type="file" wire:model="csvFile" accept=".csv" style="display:none;">
                    </label>
                    <div wire:loading wire:target="csvFile" style="font-size:11px; color:#6b7280;">
                        <i class="fas fa-circle-notch fa-spin me-1"></i> Membaca…
                    </div>
                    @if($importReady)
                        <span class="badge bg-success" style="font-size:11px; padding:5px 10px;">
                            <i class="fas fa-check me-1"></i> {{ count($importRows) }} baris siap
                        </span>
                    @endif
                </div>

                {{-- Right: Delete All --}}
                <div class="d-flex align-items-center" style="gap:8px;">
                    @if(!$confirmDeleteAll)
                        <span style="font-size:11px; color:#9ca3af;">
                            {{ number_format($totalProducts) }} produk
                        </span>
                        <button wire:click="toggleAllStatus()"
                                wire:loading.attr="disabled" wire:target="toggleAllStatus"
                                class="btn btn-sm {{ ($allActive ?? false) ? 'btn-warning' : 'btn-success' }}"
                                style="font-size:11.5px; padding:4px 12px;">
                            @if($allActive ?? false)
                                <i class="fas fa-toggle-off me-1"></i> Nonaktifkan Semua
                            @else
                                <i class="fas fa-toggle-on me-1"></i> Aktifkan Semua
                            @endif
                        </button>
                        <button wire:click="requestDeleteAll()" class="btn btn-sm btn-danger"
                            style="font-size:11.5px; padding:4px 12px;">
                            <i class="fas fa-trash me-1"></i> Hapus Semua
                        </button>
                    @else
                        <span style="font-size:11.5px; color:#dc2626; font-weight:600;">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Hapus {{ number_format($totalProducts) }} produk?
                        </span>
                        <button wire:click="deleteAllProducts()" wire:loading.attr="disabled"
                            wire:target="deleteAllProducts" class="btn btn-sm btn-danger"
                            style="font-size:11.5px; padding:4px 12px;">
                            <span wire:loading.remove wire:target="deleteAllProducts">Ya, Hapus</span>
                            <span wire:loading wire:target="deleteAllProducts">
                                <i class="fas fa-circle-notch fa-spin"></i>
                            </span>
                        </button>
                        <button wire:click="cancelDeleteAll()" class="btn btn-sm btn-secondary"
                            style="font-size:11.5px; padding:4px 12px;">
                            Batal
                        </button>
                    @endif
                </div>
            </div>

            {{-- Errors --}}
            @if(!empty($importErrors))
                <div class="mt-2 p-2" style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px;
                                          font-size:11px; color:#991b1b; max-height:80px; overflow-y:auto;">
                    @foreach($importErrors as $err)
                        <div><i class="fas fa-exclamation-triangle me-1"></i>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Preview table --}}
            @if($importReady)
                @php
                    $warnDuplikat = collect($importRows)->filter(fn($r) => in_array('duplikat', $r['_warnings'] ?? []))->count();
                    $warnKategori = collect($importRows)->filter(fn($r) => in_array('kategori_tidak_cocok', $r['_warnings'] ?? []))->count();
                    $warnOperator = collect($importRows)->filter(fn($r) => in_array('operator_kosong', $r['_warnings'] ?? []))->count();
                    $totalWarnings = collect($importRows)->filter(fn($r) => !empty($r['_warnings']))->count();
                    $previewRows = array_slice($importRows, 0, 50);
                    $previewLabel = count($importRows) . ' baris' . ($totalWarnings > 0 ? ', <span style="color:#b45309;">' . $totalWarnings . ' peringatan</span>' : '');
                @endphp
                <div class="mt-3">
                    {{-- Warning badges --}}
                    @if($totalWarnings > 0)
                        <div class="d-flex align-items-center flex-wrap mb-2" style="gap:6px;">
                            <span style="font-size:11px; font-weight:700; color:#92400e;">
                                <i class="fas fa-exclamation-triangle me-1" style="color:#f59e0b;"></i>
                                {{ $totalWarnings }} baris perlu dicek:
                            </span>
                            @if($warnDuplikat > 0)
                                <span class="badge" style="background:#fef3c7; color:#92400e; font-weight:600; font-size:10.5px;">
                                    🔁 {{ $warnDuplikat }} duplikat kode
                                </span>
                            @endif
                            @if($warnKategori > 0)
                                <span class="badge" style="background:#fce7f3; color:#9d174d; font-weight:600; font-size:10.5px;">
                                    ❓ {{ $warnKategori }} kategori tidak cocok
                                </span>
                            @endif
                            @if($warnOperator > 0)
                                <span class="badge" style="background:#ede9fe; color:#5b21b6; font-weight:600; font-size:10.5px;">
                                    👤 {{ $warnOperator }} operator kosong
                                </span>
                            @endif
                        </div>
                    @endif

                    <div style="font-size:11px; color:#374151; font-weight:600; margin-bottom:6px;">
                        Preview ({!! $previewLabel !!}):
                    </div>

                    <div style="overflow-x:auto; border:1px solid #e5e7eb; border-radius:6px;
                            max-height:260px; overflow-y:auto;">
                        <table style="width:100%; font-size:10.5px; border-collapse:collapse;">
                            <thead>
                                <tr style="background:#f9fafb; position:sticky; top:0; z-index:1;">
                                    <th style="padding:5px 8px; border-bottom:1px solid #e5e7eb; white-space:nowrap;">Kode
                                    </th>
                                    <th style="padding:5px 8px; border-bottom:1px solid #e5e7eb;">Nama</th>
                                    <th style="padding:5px 8px; border-bottom:1px solid #e5e7eb;">Operator</th>
                                    <th style="padding:5px 8px; border-bottom:1px solid #e5e7eb;">Kategori</th>
                                    <th style="padding:5px 8px; border-bottom:1px solid #e5e7eb; text-align:right;">Harga
                                    </th>
                                    <th style="padding:5px 8px; border-bottom:1px solid #e5e7eb; text-align:right;">Admin
                                    </th>
                                    <th style="padding:5px 8px; border-bottom:1px solid #e5e7eb; text-align:center;">⚠</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($previewRows as $row)
                                    @php
                                        $warns = $row['_warnings'] ?? [];
                                        $isDup = in_array('duplikat', $warns);
                                        $noKat = in_array('kategori_tidak_cocok', $warns);
                                        $noOp = in_array('operator_kosong', $warns);
                                        $rowBg = !empty($warns) ? 'background:#fffbeb;' : '';
                                    @endphp
                                    <tr style="border-bottom:1px solid #f3f4f6; {{ $rowBg }}">
                                        <td
                                            style="padding:3px 8px; font-family:monospace; color:{{ $isDup ? '#b45309' : '#374151' }}; white-space:nowrap;">
                                            {{ $row['product_code'] }}
                                            @if($isDup) <span style="color:#f59e0b; font-size:9px;">🔁</span> @endif
                                        </td>
                                        <td style="padding:3px 8px;">{{ $row['product_name'] }}</td>
                                        <td style="padding:3px 8px;">
                                            @if($noOp)
                                                <span style="color:#a78bfa; font-style:italic; font-size:10px;">— kosong —</span>
                                            @else
                                                {{ $row['operator_name'] }}
                                            @endif
                                        </td>
                                        <td style="padding:3px 8px;">
                                            @if($noKat)
                                                <span style="color:#f472b6; font-style:italic; font-size:10px;"
                                                    title="product_type tidak cocok dengan flag">{{ $row['product_type'] ?? '—' }}?</span>
                                            @else
                                                <span style="color:#6b7280;">{{ $row['category'] }}</span>
                                            @endif
                                        </td>
                                        <td style="padding:3px 8px; text-align:right;">
                                            {{ number_format($row['price'], 0, ',', '.') }}</td>
                                        <td style="padding:3px 8px; text-align:right;">
                                            {{ number_format($row['admin'], 0, ',', '.') }}</td>
                                        <td style="padding:3px 8px; text-align:center; font-size:11px;">
                                            @if($isDup) 🔁 @endif
                                            @if($noKat) ❓ @endif
                                            @if($noOp) 👤 @endif
                                        </td>
                                    </tr>
                                @endforeach
                                @if(count($importRows) > 50)
                                    <tr>
                                        <td colspan="7"
                                            style="padding:5px 8px; text-align:center; color:#9ca3af; font-style:italic;">
                                            … dan {{ count($importRows) - 50 }} baris lainnya
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex align-items-center mt-2" style="gap:8px; flex-wrap:wrap;">
                        <button wire:click="confirmImport()" wire:loading.attr="disabled" wire:target="confirmImport"
                            class="btn btn-sm btn-success" style="font-size:12px; font-weight:700; padding:5px 16px;">
                            <span wire:loading.remove wire:target="confirmImport">
                                <i class="fas fa-check me-1"></i> Import Sekarang
                            </span>
                            <span wire:loading wire:target="confirmImport">
                                <i class="fas fa-circle-notch fa-spin me-1"></i> Mengimport…
                            </span>
                        </button>
                        <button wire:click="cancelImport()" class="btn btn-sm btn-secondary"
                            style="font-size:12px; padding:5px 14px;">
                            Batal
                        </button>
                        @if($totalWarnings > 0)
                            <span style="font-size:10.5px; color:#92400e;">
                                <i class="fas fa-info-circle me-1"></i> Baris dengan ⚠ tetap diimport.
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-admin.data-table title="Manajemen Produk Loket Bayar" :paginator="$products" :col-count="14"
        no-results-text="Tidak ada produk ditemukan." search-placeholder="Cari kode, nama, group…">

        {{-- Stats bar --}}
        <x-slot:stats>
            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
                <div>
                    <div class="fw-semibold" style="font-size:13px;">Produk Loket Bayar</div>
                    <div class="text-muted" style="font-size:11px;">Daftar produk dari provider Loket Bayar</div>
                </div>
                <div class="d-flex align-items-center" style="gap:6px;">
                    <span class="dt-badge">Total: {{ number_format($totalProducts) }}</span>
                    <span class="dt-badge">Aktif: {{ number_format($activeProducts) }}</span>
                    <span class="dt-badge">Nonaktif: {{ number_format($totalProducts - $activeProducts) }}</span>
                    @if($duplicateProductCount > 0)
                        <span wire:click="toggleDuplicates()" class="dt-badge" style="background:{{ $showDuplicates ? '#fbbf24' : '#fef3c7' }}; color:#92400e;
                            cursor:pointer; border:1px solid {{ $showDuplicates ? '#f59e0b' : '#fde68a' }};
                            transition: all .15s ease;"
                            title="Klik untuk {{ $showDuplicates ? 'tampilkan semua' : 'filter duplikat' }}">
                            🔁 Duplikat: {{ number_format($duplicateProductCount) }}
                            <span style="font-size:9px; opacity:.7; margin-left:2px;">({{ $duplicateCodeCount }} kode)</span>
                        </span>
                    @else
                        <span class="dt-badge" style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0;">
                             Tidak ada duplikat
                        </span>
                    @endif
                </div>
            </div>
        </x-slot:stats>

        {{-- Duplicate alert bar --}}
        @if($showDuplicates && $duplicateProductCount > 0)
            <div class="mb-2 mx-3 px-3 py-2" style="background:linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
                border:1px solid #fde68a; border-radius:8px; display:flex; align-items:center;
                justify-content:space-between; flex-wrap:wrap; gap:8px;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <span style="font-size:20px;">🔁</span>
                    <div>
                        <div style="font-size:12px; font-weight:700; color:#92400e;">
                            {{ number_format($duplicateProductCount) }} produk duplikat ditemukan
                        </div>
                        <div style="font-size:10.5px; color:#a16207;">
                            {{ $duplicateCodeCount }} kode produk memiliki entri ganda. Produk pertama (ID terkecil) akan dipertahankan jika dihapus.
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap:6px;">
                    @if(!$confirmDeleteDuplicates)
                        <button wire:click="requestDeleteDuplicates()" class="btn btn-sm"
                            style="font-size:11px; padding:4px 12px; background:#dc2626; color:#fff; border:none; border-radius:6px; font-weight:600;">
                            <i class="fas fa-trash me-1"></i> Hapus Duplikat
                        </button>
                        <button wire:click="toggleDuplicates()" class="btn btn-sm"
                            style="font-size:11px; padding:4px 12px; background:#fff; color:#92400e; border:1px solid #fde68a; border-radius:6px;">
                            <i class="fas fa-times me-1"></i> Tutup Filter
                        </button>
                    @else
                        <span style="font-size:11.5px; color:#dc2626; font-weight:600;">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Hapus {{ number_format($duplicateProductCount) }} produk duplikat?
                        </span>
                        <button wire:click="deleteDuplicates()" wire:loading.attr="disabled"
                            wire:target="deleteDuplicates" class="btn btn-sm"
                            style="font-size:11px; padding:4px 12px; background:#dc2626; color:#fff; border:none; border-radius:6px; font-weight:600;">
                            <span wire:loading.remove wire:target="deleteDuplicates">Ya, Hapus</span>
                            <span wire:loading wire:target="deleteDuplicates">
                                <i class="fas fa-circle-notch fa-spin"></i>
                            </span>
                        </button>
                        <button wire:click="cancelDeleteDuplicates()" class="btn btn-sm"
                            style="font-size:11px; padding:4px 12px; background:#fff; color:#374151; border:1px solid #d1d5db; border-radius:6px;">
                            Batal
                        </button>
                    @endif
                </div>
            </div>
        @endif

        {{-- Extra filters --}}
        <x-slot:filters>
            <div class="col-auto">
                <select wire:model.live="category" class="form-select form-select-sm"
                    style="font-size:11.5px; min-width:130px; max-width:160px;">
                    <option value="">Semua Kategori</option>
                    @foreach($bulkCategories as $cat)
                        <option value="{{ $cat['value'] }}">{{ $cat['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select wire:model.live="operator" class="form-select form-select-sm"
                    style="font-size:11.5px; min-width:120px; max-width:150px;">
                    <option value="">Semua Operator</option>
                    @foreach($operators as $op)
                        <option value="{{ $op }}">{{ $op }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select wire:model.live="cmd" class="form-select form-select-sm"
                    style="font-size:11.5px; min-width:110px;">
                    <option value="">Semua Tipe</option>
                    <option value="prepaid">Prepaid</option>
                    <option value="pasca">Pascabayar</option>
                </select>
            </div>
            <div class="col-auto">
                <select wire:model.live="status" class="form-select form-select-sm"
                    style="font-size:11.5px; min-width:110px;">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
        </x-slot:filters>

        {{-- Reset link --}}
        @if($search || $category || $cmd || $operator || $status || $showDuplicates)
            <x-slot:resetLink>
                <a href="#" wire:click.prevent="$set('search',''); $set('category',''); $set('cmd',''); $set('operator',''); $set('status',''); $set('showDuplicates', false)"
                    style="font-size:11px; color:#ef4444; text-decoration:none;">
                    <i class="fas fa-times me-1"></i> Reset filter
                </a>
            </x-slot:resetLink>
        @endif

        {{-- Table header --}}
        <x-slot:thead>
            <tr>
                <th style="width:36px; text-align:center; padding:7px 8px;">
                    <input type="checkbox" wire:click="toggleSelectAll()" {{ $selectAll ? 'checked' : '' }}
                        title="{{ $selectAll ? 'Batalkan semua' : 'Pilih semua halaman ini' }}"
                        style="cursor:pointer; accent-color:#fff; width:13px; height:13px;">
                </th>
                <th style="width:36px;">#</th>
                <th>Kode Produk</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th style="min-width:110px;">Operator</th>
                <th class="text-end">Modal</th>
                <th class="text-end" style="min-width:90px;">Bronze</th>
                <th class="text-end" style="min-width:90px;">Gold</th>
                <th class="text-end" style="min-width:90px;">Platinum</th>
                <th class="text-end" style="min-width:90px;">Special</th>
                <th style="min-width:120px;">Promo</th>
                <th class="text-end">Admin</th>
                <th class="text-center">Status</th>
                <th class="text-center">Skip Inq</th>
                <th class="text-center" style="width:50px;">Aksi</th>
            </tr>
        </x-slot:thead>

        {{-- Table body --}}
        <x-slot:tbody>
            @forelse($products as $i => $product)
                @php $isSelected = in_array((string) $product->id, $selected); @endphp
                <tr wire:key="lb-{{ $product->id }}" style="{{ $isSelected ? 'background:#f0f4ff !important;' : '' }}">
                    <td class="text-center" style="padding:5px 8px;">
                        <input type="checkbox" wire:model.live="selected" value="{{ $product->id }}"
                            data-row-cb="{{ $product->id }}"
                            style="cursor:pointer; accent-color:#111827; width:13px; height:13px;">
                    </td>
                    <td class="text-muted">{{ $products->firstItem() + $i }}</td>
                    <td>
                        <input type="text"
                            value="{{ $product->product_code }}"
                            x-data
                            x-on:focus="$el.select()"
                            x-on:keydown.enter.prevent="$el.blur()"
                            x-on:change="$wire.updateProductCode({{ $product->id }}, $el.value)"
                            class="dt-code"
                            style="width:120px; font-size:11px; font-weight:600;
                                   border:1px solid #d1d5db; border-radius:4px;
                                   padding:3px 6px; color:#1e293b; background:#fff;
                                   font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;">
                    </td>
                    <td style="max-width:240px;">
                        <input type="text" value="{{ $product->custom_name ?? $product->product_name }}"
                            onblur="if(this.value.trim() !== this.dataset.orig) $wire.call('updateProductName', {{ $product->id }}, this.value.trim())"
                            onfocus="this.dataset.orig = this.value" style="width:100%; font-size:11px; border:1px solid #d1d5db; border-radius:4px;
                                   padding:3px 6px; color:#1e293b; background:#fff; box-sizing:border-box;"
                            title="{{ $product->product_name }}">
                        @if($product->custom_name)
                            <span style="font-size:9px; color:#6b7280;" title="Nama asli: {{ $product->product_name }}">asli:
                                {{ $product->product_name }}</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $catMatched = collect($bulkCategories)->contains(fn($c) => strtolower($c['value']) === strtolower($product->category ?? ''));
                        @endphp
                        <select wire:change="updateCategory({{ $product->id }}, $event.target.value)" style="font-size:11px; border:1px solid #d1d5db; border-radius:4px;
                                   padding:2px 6px; color:#374151; background:#fff;
                                   cursor:pointer; min-width:105px;">
                            <option value="" {{ !$product->category ? 'selected' : '' }}>— kosong —</option>
                            @if($product->category && !$catMatched)
                                <option value="{{ $product->category }}" selected style="color:#92400e;">
                                    {{ $product->category }} (lama)
                                </option>
                            @endif
                            @foreach($bulkCategories as $cat)
                                <option value="{{ $cat['value'] }}" {{ strtolower($product->category ?? '') === strtolower($cat['value']) ? 'selected' : '' }}>
                                    {{ $cat['label'] }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select wire:change="updateOperator({{ $product->id }}, $event.target.value)" style="font-size:11px; border:1px solid #d1d5db; border-radius:4px;
                                   padding:2px 6px; color:#374151; background:#fff; cursor:pointer; min-width:105px;">
                            <option value="" {{ !$product->operator_name ? 'selected' : '' }}>— kosong —</option>
                            @foreach($operators as $op)
                                <option value="{{ $op }}" {{ $product->operator_name === $op ? 'selected' : '' }}>{{ $op }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td class="text-end" style="white-space:nowrap;">
                        <input type="text"
                            value="{{ number_format($product->custom_price ?? $product->price, 0, ',', '.') }}"
                            x-data
                            x-on:focus="$el.select()"
                            x-on:keydown.enter.prevent="$el.blur()"
                            x-on:change="$wire.updateCustomPrice({{ $product->id }}, $el.value)"
                            style="width:90px; text-align:right; font-size:11px; font-weight:600;
                                   border:1px solid #d1d5db; border-radius:4px;
                                   padding:3px 6px; color:#1e293b; background:#fff;">
                    </td>
                    <td class="text-end" style="white-space:nowrap;">
                        <input type="text"
                            value="{{ number_format($product->price_level_1 ?? 0, 0, ',', '.') }}"
                            x-data
                            x-on:focus="$el.select()"
                            x-on:keydown.enter.prevent="$el.blur()"
                            x-on:change="$wire.updatePriceLevel1({{ $product->id }}, $el.value)"
                            style="width:90px; text-align:right; font-size:11px;
                                   border:1px solid #d1d5db; border-radius:4px;
                                   padding:3px 6px; color:#1e293b; background:#fff;">
                    </td>
                    <td class="text-end" style="white-space:nowrap;">
                        <input type="text"
                            value="{{ number_format($product->price_level_2 ?? 0, 0, ',', '.') }}"
                            x-data
                            x-on:focus="$el.select()"
                            x-on:keydown.enter.prevent="$el.blur()"
                            x-on:change="$wire.updatePriceLevel2({{ $product->id }}, $el.value)"
                            style="width:90px; text-align:right; font-size:11px;
                                   border:1px solid #d1d5db; border-radius:4px;
                                   padding:3px 6px; color:#1e293b; background:#fff;">
                    </td>
                    <td class="text-end" style="white-space:nowrap;">
                        <input type="text"
                            value="{{ number_format($product->price_level_3 ?? 0, 0, ',', '.') }}"
                            x-data
                            x-on:focus="$el.select()"
                            x-on:keydown.enter.prevent="$el.blur()"
                            x-on:change="$wire.updatePriceLevel3({{ $product->id }}, $el.value)"
                            style="width:90px; text-align:right; font-size:11px;
                                   border:1px solid #d1d5db; border-radius:4px;
                                   padding:3px 6px; color:#1e293b; background:#fff;">
                    </td>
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
                    <td style="white-space:nowrap; font-size:11px;">
                        @if($product->promo_price)
                            <div style="font-weight:600; color:#16a34a;">
                                Rp {{ number_format((float) $product->promo_price, 0, ',', '.') }}
                            </div>
                            <div style="font-size:10px; color:#6b7280;">
                                {{ $product->promo_start_date ? $product->promo_start_date->format('d M') : '' }} - {{ $product->promo_end_date ? $product->promo_end_date->format('d M') : '' }}
                            </div>
                            <button type="button" wire:click="clearPromo({{ $product->id }})" class="btn btn-sm btn-danger" style="font-size:10px; padding:1px 6px; margin-top:2px;">
                                Hapus
                            </button>
                        @else
                            <span style="color:#d1d5db;">—</span>
                        @endif
                    </td>
                    <td class="text-end text-muted" style="white-space:nowrap;">
                        {{ number_format($product->admin, 0, ',', '.') }}</td>
                    <td class="text-center">
                        <label class="dt-switch" title="{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                            <input type="checkbox" {{ $product->is_active ? 'checked' : '' }}
                                wire:click="toggleStatus({{ $product->id }})" wire:loading.attr="disabled">
                            <span class="dt-slider"></span>
                        </label>
                    </td>
                    <td class="text-center">
                        <label class="dt-switch" title="{{ $product->skip_inquiry ? 'Disable Skip' : 'Enable Skip' }}">
                            <input type="checkbox" {{ $product->skip_inquiry ? 'checked' : '' }}
                                wire:click="toggleSkipInquiry({{ $product->id }})" wire:loading.attr="disabled">
                            <span class="dt-slider"></span>
                        </label>
                    </td>
                    <td class="text-center">
                        <div style="display:flex; gap:4px; justify-content:center;">
                            <a href="{{ route('admin.products.loketbayar.detail', $product) }}"
                               class="btn btn-sm btn-primary" style="font-size:11px; padding:2px 8px;">
                                Detail
                            </a>
                            <button type="button" wire:click="confirmDelete({{ $product->id }})" class="btn btn-sm btn-danger" style="font-size:11px; padding:3px 7px;" title="Hapus">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="15" class="text-center text-muted py-5" style="font-size:12px;">
                        <i class="fas fa-box-open mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                        Tidak ada produk ditemukan.
                    </td>
                </tr>
            @endforelse
        </x-slot:tbody>

    </x-admin.data-table>

    {{-- ── Bulk Action Bar ── --}}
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

            <span style="font-size:11.5px; color:#9ca3af; white-space:nowrap;">Operator:</span>
            <select wire:model.live="bulkOperator" style="font-size:12px; border:1px solid #374151; background:#1f2937; color:#fff;
                       padding:4px 10px; border-radius:4px; cursor:pointer; min-width:130px; outline:none;">
                <option value="">— Pilih —</option>
                @foreach($operators as $op)
                    <option value="{{ $op }}">{{ $op }}</option>
                @endforeach
            </select>
            <button wire:click="bulkAssignOperator()" wire:loading.attr="disabled" wire:target="bulkAssignOperator"
                @disabled(empty($bulkOperator)) style="background:#3b82f6; color:#fff; border:none;
                       padding:5px 14px; border-radius:4px;
                       font-size:12px; font-weight:700; cursor:pointer;
                       opacity:{{ empty($bulkOperator) ? '0.35' : '1' }};
                       transition:opacity .15s; white-space:nowrap;">
                <i class="fas fa-tag me-1"></i> Assign
            </button>

            <div style="width:1px; height:20px; background:#374151; flex-shrink:0;"></div>

            <span style="font-size:11.5px; color:#9ca3af; white-space:nowrap;">Pindah ke kategori:</span>
            <select wire:model.live="bulkCategory" style="font-size:12px; border:1px solid #374151; background:#1f2937; color:#fff;
                       padding:4px 10px; border-radius:4px; cursor:pointer; min-width:170px; outline:none;">
                <option value="">— Pilih Kategori —</option>
                @foreach($bulkCategories as $cat)
                    <option value="{{ $cat['value'] }}">{{ $cat['label'] }}</option>
                @endforeach
            </select>

            <button wire:click="bulkMoveCategory()" wire:loading.attr="disabled" wire:target="bulkMoveCategory"
                @disabled(empty($bulkCategory)) style="background:#fff; color:#111827; border:none;
                       padding:5px 16px; border-radius:4px;
                       font-size:12px; font-weight:700; cursor:pointer;
                       opacity:{{ empty($bulkCategory) ? '0.35' : '1' }};
                       transition:opacity .15s; white-space:nowrap;">
                <span wire:loading.remove wire:target="bulkMoveCategory">
                    <i class="fas fa-exchange-alt me-1"></i> Pindahkan
                </span>
                <span wire:loading wire:target="bulkMoveCategory">
                    <i class="fas fa-circle-notch fa-spin me-1"></i> Memproses…
                </span>
            </button>


            <div style="width:1px; height:20px; background:#374151; flex-shrink:0;"></div>

            <button type="button" wire:click="openBulkPricingModal()" class="btn btn-sm btn-primary" style="font-size:11.5px; padding:4px 12px;">
                Set Harga
            </button>

            <button type="button" wire:click="openPromoModal()" class="btn btn-sm btn-warning" style="font-size:11.5px; padding:4px 12px;">
                Set Promo
            </button>

            <button type="button" wire:click="bulkSetStatus(true)"
                    style="background:#22c55e; color:#fff; border:none;
                           padding:5px 12px; border-radius:4px;
                           font-size:11.5px; cursor:pointer; white-space:nowrap;">
                <i class="fas fa-check me-1"></i> Aktifkan
            </button>

            <button type="button" wire:click="bulkSetStatus(false)"
                    style="background:#6b7280; color:#fff; border:none;
                           padding:5px 12px; border-radius:4px;
                           font-size:11.5px; cursor:pointer; white-space:nowrap;">
                <i class="fas fa-ban me-1"></i> Nonaktifkan
            </button>

            <button type="button" wire:click="bulkDeleteSelected()"
                    wire:confirm="Hapus {{ count($selected) }} produk? Tindakan ini tidak dapat dibatalkan."
                    class="btn btn-sm btn-danger" style="font-size:11.5px; padding:4px 12px;">
                Hapus ({{ count($selected) }})
            </button>

            <button wire:click="clearSelected()" style="background:transparent; color:#9ca3af; border:1px solid #374151;
                       padding:5px 12px; border-radius:4px; font-size:12px; cursor:pointer;
                       margin-left:auto; white-space:nowrap; transition:color .15s;"
                onmouseover="this.style.color='#fff'; this.style.borderColor='#6b7280';"
                onmouseout="this.style.color='#9ca3af'; this.style.borderColor='#374151';">
                <i class="fas fa-times me-1"></i> Batalkan
            </button>
        </div>
    @endif


    {{-- ── Add Product Modal ── --}}
    {{-- -- Delete Confirmation Modal -- --}}
    @if($confirmDeleteId)
    <div style="position:fixed; inset:0; z-index:1060; display:flex; align-items:center; justify-content:center;">
        <div wire:click="$set('confirmDeleteId', null)" style="position:absolute; inset:0; background:rgba(0,0,0,.45);"></div>
        <div style="position:relative; background:#fff; border-radius:12px; width:100%; max-width:400px; box-shadow:0 20px 60px rgba(0,0,0,.2); margin:16px; z-index:1;">
            <div style="padding:18px 24px 14px; border-bottom:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between;">
                <span style="font-size:14px; font-weight:700; color:#111827;">Konfirmasi Hapus</span>
                <button wire:click="$set('confirmDeleteId', null)" style="background:none; border:none; font-size:20px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">×</button>
            </div>
            <div style="padding:20px 24px;">
                <p style="margin:0; font-size:13px; color:#374151;">
                    Apakah Anda yakin ingin menghapus produk ini? Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div style="padding:14px 24px 18px; border-top:1px solid #f3f4f6; display:flex; justify-content:flex-end; gap:8px;">
                <button wire:click="cancelDelete()" class="btn btn-sm btn-secondary" style="font-size:12px; padding:6px 16px;">Batal</button>
                <button wire:click="deleteProduct()" wire:loading.attr="disabled" wire:target="deleteProduct" class="btn btn-sm btn-danger" style="font-size:12px; font-weight:700; padding:6px 18px;">
                    <span wire:loading.remove wire:target="deleteProduct">Hapus</span>
                    <span wire:loading wire:target="deleteProduct"><i class="fas fa-circle-notch fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- -- Bulk Pricing Modal -- --}}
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
                <button wire:click="closeBulkPricingModal()" style="background:none; border:none; font-size:22px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">×</button>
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
                    @php
                        $unit = $bulkPricingMode === 'percentage' ? '%' : 'Rp';
                    @endphp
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

    {{-- -- Bulk Promo Modal -- --}}
    @if($showPromoModal)
    <div style="position:fixed; inset:0; z-index:1060; display:flex; align-items:center; justify-content:center;">
        <div wire:click="closePromoModal()" style="position:absolute; inset:0; background:rgba(0,0,0,.5);"></div>
        <div style="position:relative; background:#fff; border-radius:14px; width:100%; max-width:440px; box-shadow:0 24px 64px rgba(0,0,0,.18); margin:16px; z-index:1;">

            {{-- Header --}}
            <div style="padding:18px 24px 14px; border-bottom:1px solid #f1f5f9; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <div style="font-size:14px; font-weight:700; color:#111827;">Set Promo</div>
                    <div style="font-size:11px; color:#6b7280; margin-top:1px;">{{ count($selected) }} produk dipilih</div>
                </div>
                <button wire:click="closePromoModal()" style="background:none; border:none; font-size:22px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">×</button>
            </div>

            {{-- Body --}}
            <div style="padding:20px 24px; display:flex; flex-direction:column; gap:18px;">

                {{-- Nilai promo + toggle Rp/% --}}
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

                {{-- Periode promo sejajar --}}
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

                {{-- Preview info --}}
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

            {{-- Footer --}}
            <div style="padding:14px 24px 18px; border-top:1px solid #f1f5f9; display:flex; justify-content:flex-end; gap:8px;">
                <button wire:click="closePromoModal()" class="btn btn-sm btn-secondary" style="font-size:12px; padding:7px 18px;">Batal</button>
                <button wire:click="savePromo()" wire:loading.attr="disabled" wire:target="savePromo"
                    class="btn btn-sm btn-success" style="font-size:12px; font-weight:700; padding:7px 20px;">
                    <span wire:loading.remove wire:target="savePromo">Set Promo ke {{ count($selected) }} produk</span>
                    <span wire:loading wire:target="savePromo"><i class="fas fa-circle-notch fa-spin"></i></span>
                </button>
            </div>
        </div>
    </div>
    @endif

    @if($showAddModal)
        <div style="position:fixed; inset:0; z-index:1060; display:flex; align-items:center; justify-content:center;">
            <div wire:click="$set('showAddModal', false)" style="position:absolute; inset:0; background:rgba(0,0,0,.45);">
            </div>
            <div style="position:relative; background:#fff; border-radius:12px; width:100%; max-width:540px;
                    box-shadow:0 20px 60px rgba(0,0,0,.2); margin:16px; z-index:1;">
                <div style="padding:18px 24px 14px; border-bottom:1px solid #e5e7eb;
                        display:flex; align-items:center; justify-content:space-between;">
                    <span style="font-size:14px; font-weight:700; color:#111827;">
                        <i class="fas fa-plus-circle me-2 text-success"></i> Tambah Produk
                    </span>
                    <button wire:click="$set('showAddModal', false)"
                        style="background:none; border:none; font-size:20px; color:#9ca3af; cursor:pointer; line-height:1; padding:0;">×</button>
                </div>
                <div style="padding:20px 24px; display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div>
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Kode
                            Produk <span style="color:#ef4444;">*</span></label>
                        <input wire:model="newCode" type="text" placeholder="mis. TELKOMSEL10000"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box; font-family:monospace;">
                        @error('newCode') <span style="font-size:10.5px; color:#ef4444;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Tipe</label>
                        <select wire:model="newCmd"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; background:#fff; box-sizing:border-box;">
                            <option value="prepaid">Prepaid</option>
                            <option value="pasca">Pascabayar</option>
                        </select>
                    </div>
                    <div style="grid-column:1/-1;">
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Nama
                            Produk <span style="color:#ef4444;">*</span></label>
                        <input wire:model="newName" type="text" placeholder="mis. Telkomsel 10.000"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                        @error('newName') <span style="font-size:10.5px; color:#ef4444;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Kategori</label>
                        <select wire:model="newCategory"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; background:#fff; box-sizing:border-box;">
                            <option value="">— Pilih Kategori —</option>
                            @foreach($bulkCategories as $cat)
                                <option value="{{ $cat['value'] }}">{{ $cat['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Operator</label>
                        <select wire:model="newOperator"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; background:#fff; box-sizing:border-box;">
                            <option value="">— Pilih Operator —</option>
                            @foreach($operators as $op)
                                <option value="{{ $op }}">{{ $op }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Harga
                            <span style="color:#ef4444;">*</span></label>
                        <input wire:model="newPrice" type="number" min="0" placeholder="0"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                        @error('newPrice') <span style="font-size:10.5px; color:#ef4444;">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Harga Level 1</label>
                        <input wire:model="newPriceLevel1" type="number" min="0" placeholder="0"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div>
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Admin
                            Fee</label>
                        <input wire:model="newAdmin" type="number" min="0" placeholder="0"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div>
                        <label
                            style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Fee</label>
                        <input wire:model="newFee" type="number" min="0" placeholder="0"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Harga Level 2</label>
                        <input wire:model="newPriceLevel2" type="number" min="0" placeholder="0"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Harga Level 3</label>
                        <input wire:model="newPriceLevel3" type="number" min="0" placeholder="0"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Harga Specia</label>
                        <input wire:model="newPriceSpecia" type="number" min="0" placeholder="Sama dengan Harga"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div style="grid-column:1/-1;">
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Promo</label>
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Harga Promo</label>
                        <input wire:model="newPromoPrice" type="number" min="0" placeholder="0"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Mulai</label>
                        <input wire:model="newPromoStart" type="date"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="font-size:11px; font-weight:600; color:#374151; display:block; margin-bottom:4px;">Berakhir</label>
                        <input wire:model="newPromoEnd" type="date"
                            style="width:100%; font-size:12px; border:1px solid #d1d5db; border-radius:6px; padding:6px 10px; color:#111827; box-sizing:border-box;">
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; padding-top:4px;">
                        <label class="dt-switch" style="margin:0;">
                            <input type="checkbox" wire:model="newIsActive">
                            <span class="dt-slider"></span>
                        </label>
                        <span style="font-size:11.5px; color:#374151; font-weight:600;">Aktif</span>
                    </div>
                </div>
                <div
                    style="padding:14px 24px 18px; border-top:1px solid #f3f4f6; display:flex; justify-content:flex-end; gap:8px;">
                    <button wire:click="$set('showAddModal', false)" class="btn btn-sm btn-secondary"
                        style="font-size:12px; padding:6px 16px;">Batal</button>
                    <button wire:click="saveNewProduct()" wire:loading.attr="disabled" wire:target="saveNewProduct"
                        class="btn btn-sm btn-success" style="font-size:12px; font-weight:700; padding:6px 18px;">
                        <span wire:loading.remove wire:target="saveNewProduct"><i class="fas fa-save me-1"></i>
                            Simpan</span>
                        <span wire:loading wire:target="saveNewProduct"><i class="fas fa-circle-notch fa-spin me-1"></i>
                            Menyimpan…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @script
    <script>
        document.addEventListener('livewire:navigating', () => {
            document.querySelectorAll('[data-progress], .livewire-progress-bar, [role="progressbar"]').forEach(el => {
                el.style.display = 'none';
            });
        });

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