<div>

@section('breadcrumb')
<li class="breadcrumb-item active">Kategori</li>
@endsection

<style>
    .cd-card { border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; margin-bottom: 16px; }
    .cd-header {
        padding: 9px 14px;
        background: #111827;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        border-radius: 5px 5px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .cd-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 3px;
        font-size: 10.5px;
        font-weight: 600;
        background: #374151;
        color: #e5e7eb;
        border: 1px solid #4b5563;
        text-transform: none;
        letter-spacing: 0;
    }
    .cd-table { font-size: 11.5px; width: 100%; }
    .cd-table thead th {
        background: #f9fafb;
        color: #374151;
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        padding: 6px 12px;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }
    .cd-table tbody td {
        padding: 6px 12px;
        border-bottom: 1px solid #f3f4f6;
        vertical-align: middle;
    }
    .cd-table tbody tr:last-child td { border-bottom: none; }
    .cd-table tbody tr:hover { background: #f9fafb; }
    .cd-color-dot {
        display: inline-block;
        width: 14px; height: 14px;
        border-radius: 3px;
        border: 1px solid rgba(0,0,0,.1);
        vertical-align: middle;
        margin-right: 5px;
        flex-shrink: 0;
    }
    .cd-status {
        display: inline-block;
        padding: 1px 7px;
        border-radius: 3px;
        font-size: 10.5px;
        font-weight: 600;
        border: 1px solid;
    }
    .cd-status.aktif  { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
    .cd-status.nonaktif { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
    .cd-sort-handle { cursor: grab; color: #9ca3af; }
    .cd-sort-handle:active { cursor: grabbing; }
    .sort-ghost { opacity: .4; background: #f3f4f6; }
    .cd-btn {
        display: inline-flex; align-items: center; gap: 3px;
        padding: 3px 9px; font-size: 11px; font-weight: 600;
        border-radius: 4px; cursor: pointer; border: 1px solid;
        text-decoration: none; transition: background .15s;
    }
    .cd-btn-dark  { background: #111827; color: #fff; border-color: #111827; }
    .cd-btn-dark:hover { background: #1f2937; color: #fff; }
    .cd-btn-edit  { background: #fff; color: #374151; border-color: #d1d5db; }
    .cd-btn-edit:hover  { background: #f3f4f6; color: #111827; }
    .cd-btn-del   { background: #fff; color: #991b1b; border-color: #fecaca; }
    .cd-btn-del:hover   { background: #fef2f2; }
    .cd-btn-sm    { padding: 2px 7px; font-size: 10.5px; }
    .cd-modal-overlay {
        position: fixed; inset: 0; z-index: 1050;
        background: rgba(0,0,0,.45);
        display: flex; align-items: center; justify-content: center;
        padding: 16px;
    }
    .cd-modal {
        background: #fff; border-radius: 8px;
        width: 100%; max-width: 680px;
        max-height: 90vh; display: flex; flex-direction: column;
        box-shadow: 0 8px 30px rgba(0,0,0,.2);
    }
    .cd-modal-header {
        padding: 14px 18px;
        background: #111827; color: #fff;
        border-radius: 8px 8px 0 0;
        display: flex; align-items: center; justify-content: space-between;
        flex-shrink: 0;
    }
    .cd-modal-header h6 { margin: 0; font-size: 13px; font-weight: 700; }
    .cd-modal-close {
        background: none; border: none; color: #9ca3af;
        font-size: 18px; cursor: pointer; line-height: 1;
        padding: 0; transition: color .15s;
    }
    .cd-modal-close:hover { color: #fff; }
    .cd-modal-body { padding: 18px; overflow-y: auto; flex: 1; }
    .cd-modal-footer {
        padding: 12px 18px;
        border-top: 1px solid #e5e7eb;
        display: flex; justify-content: flex-end; gap: 8px;
        flex-shrink: 0;
    }
    .cd-form label { font-size: 11.5px; font-weight: 600; color: #374151; margin-bottom: 3px; display: block; }
    .cd-form .cd-input {
        font-size: 12px; border: 1px solid #d1d5db; border-radius: 4px;
        padding: 5px 9px; width: 100%; outline: none;
        transition: border-color .15s;
    }
    .cd-form .cd-input:focus { border-color: #111827; box-shadow: 0 0 0 2px rgba(17,24,39,.1); }
    .cd-form .cd-input.is-invalid { border-color: #f87171; }
    .cd-form .cd-hint { font-size: 10.5px; color: #9ca3af; margin-top: 2px; }
    .cd-form .cd-err { font-size: 10.5px; color: #dc2626; margin-top: 2px; }
    .cd-switch-row { display: flex; align-items: center; gap: 8px; font-size: 12px; }
    .cd-switch {
        position: relative; display: inline-block;
        width: 36px; height: 20px; flex-shrink: 0;
    }
    .cd-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
    .cd-switch-slider {
        position: absolute; inset: 0;
        background: #d1d5db; border-radius: 20px;
        cursor: pointer; transition: background .2s;
    }
    .cd-switch-slider::before {
        content: "";
        position: absolute; width: 14px; height: 14px;
        left: 3px; top: 3px;
        background: #fff; border-radius: 50%;
        box-shadow: 0 1px 2px rgba(0,0,0,.2);
        transition: transform .2s;
    }
    .cd-switch input:checked + .cd-switch-slider { background: #111827; }
    .cd-switch input:checked + .cd-switch-slider::before { transform: translateX(16px); }

    /* Icon upload area */
    .icon-upload-area {
        border: 2px dashed #d1d5db;
        border-radius: 8px;
        padding: 12px;
        text-align: center;
        cursor: pointer;
        transition: border-color .2s, background .2s;
        position: relative;
    }
    .icon-upload-area:hover { border-color: #111827; background: #f9fafb; }
    .icon-upload-area input[type=file] {
        position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
    }
    .icon-current-preview {
        display: flex; align-items: center; gap: 10px;
        background: #f9fafb; border: 1px solid #e5e7eb;
        border-radius: 6px; padding: 8px 10px; margin-bottom: 8px;
    }
    .icon-current-preview img {
        width: 40px; height: 40px; object-fit: contain;
        border-radius: 4px; background: #fff;
        border: 1px solid #e5e7eb; padding: 3px;
    }
</style>

{{-- Top bar --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <span style="font-size:13px; font-weight:700; color:#111827;">Manajemen Kategori</span>
        <span style="font-size:11.5px; color:#6b7280; margin-left:8px;">Kategori untuk aplikasi mobile</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        @if($flashMessage)
        <div style="font-size:11.5px; background:#f0fdf4; border:1px solid #bbf7d0; color:#166534;
                    padding:5px 12px; border-radius:4px;">
            <i class="fas fa-check-circle me-1"></i> {{ $flashMessage }}
        </div>
        @endif
        <button wire:click="openCreate()" class="cd-btn cd-btn-dark">
            <i class="fas fa-plus"></i> Tambah Kategori
        </button>
    </div>
</div>

{{-- Groups --}}
@forelse($groups as $type => $items)
<div class="cd-card">
    <div class="cd-header">
        <span>{{ $typeLabels[$type] ?? ucfirst($type) }}</span>
        <span class="cd-badge">{{ $items->count() }} item</span>
    </div>
    <div class="table-responsive">
        <table class="cd-table">
            <thead>
                <tr>
                    <th style="width:32px;"></th>
                    <th>Nama</th>
                    <th>Icon</th>
                    <th>Warna</th>
                    <th>Kategori / Brand</th>
                    <th>CMD</th>
                    <th>Flag</th>
                    <th class="text-center">Total Produk</th>
                    <th class="text-center">Status</th>
                    <th class="text-center" style="width:100px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="sortable-{{ $type }}" data-type="{{ $type }}">
                @foreach($items as $cat)
                <tr data-id="{{ $cat->id }}" wire:key="cat-{{ $cat->id }}">
                    <td class="text-center" style="padding:6px 8px;">
                        <i class="fas fa-grip-vertical cd-sort-handle"></i>
                    </td>
                    <td style="font-weight:600; color:#111827;">{{ $cat->name }}</td>
                    <td>
                        @if($cat->icon_url)
                            <img src="{{ $cat->icon_url }}" alt="{{ $cat->name }}"
                                 style="width:32px; height:32px; object-fit:contain;
                                        border:1px solid #e5e7eb; border-radius:6px; padding:3px; background:#f9fafb;">
                        @else
                            <span style="color:#9ca3af; font-size:10.5px;">Belum ada</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:5px;">
                            <span class="cd-color-dot" style="background:{{ $cat->color }};"></span>
                            <span style="font-family:monospace; font-size:10.5px; color:#6b7280;">{{ $cat->color }}</span>
                        </div>
                    </td>
                    <td style="color:#374151;">
                        {{ $cat->category ?? $cat->brand ?? $cat->initial_brand ?? '—' }}
                    </td>
                    <td>
                        <span style="font-family:monospace; font-size:10.5px; background:#f3f4f6;
                                     border:1px solid #e5e7eb; padding:1px 5px; border-radius:3px;">
                            {{ $cat->cmd }}
                        </span>
                    </td>
                    <td>
                        <input type="text"
                               value="{{ $cat->product_type_filter ?? '' }}"
                               placeholder="— kosong —"
                               x-data="{ orig: '{{ $cat->product_type_filter ?? '' }}' }"
                               x-on:focus="orig = $el.value"
                               x-on:blur="if ($el.value.trim() !== orig) $wire.call('updateFlag', {{ $cat->id }}, $el.value.trim())"
                               x-on:keydown.enter="$el.blur()"
                               style="font-size:11px; font-family:monospace; color:#1d4ed8;
                                      border:1px solid #d1d5db; border-radius:4px;
                                      padding:2px 7px; width:130px; background:#eff6ff;
                                      outline:none;">
                    </td>
                    <td class="text-center">
                        @php($cnt = $productCounts[$cat->id] ?? 0)
                        <span style="font-weight:600; color:{{ $cnt > 0 ? '#059669' : '#9ca3af' }};
                                     background:{{ $cnt > 0 ? '#d1fae5' : '#f3f4f6' }};
                                     padding:2px 8px; border-radius:10px; font-size:10.5px;">
                            {{ number_format($cnt, 0, ',', '.') }}
                        </span>
                    </td>
                    <td class="text-center">
                        <span class="cd-status {{ $cat->is_active ? 'aktif' : 'nonaktif' }}">
                            {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="text-center" style="white-space:nowrap;">
                        <button wire:click="openEdit({{ $cat->id }})" class="cd-btn cd-btn-edit">
                            <i class="fas fa-pencil-alt"></i>
                        </button>
                        <button wire:click="delete({{ $cat->id }})"
                                wire:confirm="Hapus kategori '{{ addslashes($cat->name) }}'?"
                                class="cd-btn cd-btn-del">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@empty
<div style="text-align:center; padding:40px; color:#9ca3af; font-size:13px;">
    <i class="fas fa-tags" style="font-size:28px; display:block; margin-bottom:10px; opacity:.3;"></i>
    Belum ada kategori. Klik <strong>Tambah Kategori</strong> untuk mulai.
</div>
@endforelse

{{-- ── Modal ── --}}
@if($showModal)
<div class="cd-modal-overlay" wire:click.self="closeModal()">
    <div class="cd-modal">

        <div class="cd-modal-header">
            <h6>{{ $editingId ? 'Edit Kategori' : 'Tambah Kategori Baru' }}</h6>
            <button class="cd-modal-close" wire:click="closeModal()">&times;</button>
        </div>

        <div class="cd-modal-body cd-form">
            <div class="row g-2 mb-2">
                {{-- Nama --}}
                <div class="col-md-5">
                    <label>Nama <span style="color:#ef4444;">*</span></label>
                    <input type="text" wire:model="name"
                           class="cd-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                           placeholder="cth: Pulsa, Paket Data">
                    @error('name') <div class="cd-err">{{ $message }}</div> @enderror
                    <div class="cd-hint">Ditampilkan di aplikasi mobile</div>
                </div>
                {{-- Tipe --}}
                <div class="col-md-4">
                    <label>Tipe <span style="color:#ef4444;">*</span></label>
                    <select wire:model="type" class="cd-input">
                        <option value="pembelian">Pembelian</option>
                        <option value="pembayaran">Pembayaran</option>
                        <option value="keuangan">Keuangan</option>
                        <option value="topup_game">Top Up Game</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                    @error('type') <div class="cd-err">{{ $message }}</div> @enderror
                </div>
                {{-- Warna --}}
                <div class="col-md-3">
                    <label>Warna</label>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <input type="color" wire:model="color"
                               style="width:38px; height:33px; padding:2px; border:1px solid #d1d5db;
                                      border-radius:4px; cursor:pointer; flex-shrink:0;">
                        <input type="text" wire:model="color"
                               class="cd-input"
                               style="font-family:monospace; font-size:11.5px;"
                               placeholder="#1E88E5" maxlength="7">
                    </div>
                </div>
            </div>

            {{-- Icon Upload --}}
            <div class="mb-2">
                <label>Icon <span style="color:#9ca3af; font-weight:400;">(SVG atau WebP, maks 50 KB)</span></label>

                {{-- Preview icon yg sudah ada --}}
                @if($currentIconUrl && !$icon_image)
                <div class="icon-current-preview">
                    <img src="{{ $currentIconUrl }}" alt="icon saat ini">
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151;">Icon saat ini</div>
                        <div style="font-size:10.5px; color:#9ca3af;">Upload file baru untuk mengganti</div>
                    </div>
                    <button type="button" wire:click="removeIcon()"
                            class="cd-btn cd-btn-del cd-btn-sm"
                            wire:confirm="Hapus icon ini?">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </div>
                @endif

                {{-- Preview setelah pilih file baru --}}
                @if($icon_image)
                <div class="icon-current-preview mb-1">
                    <img src="{{ $icon_image->temporaryUrl() }}" alt="preview">
                    <div style="flex:1;">
                        <div style="font-size:11px; font-weight:600; color:#374151;">{{ $icon_image->getClientOriginalName() }}</div>
                        <div style="font-size:10.5px; color:#9ca3af;">{{ number_format($icon_image->getSize() / 1024, 1) }} KB</div>
                    </div>
                </div>
                @endif

                <div class="icon-upload-area">
                    <input type="file" wire:model="icon_image" accept=".svg,.webp,image/svg+xml,image/webp">
                    <i class="fas fa-cloud-upload-alt" style="font-size:22px; color:#9ca3af; margin-bottom:4px; display:block;"></i>
                    <div style="font-size:11.5px; color:#6b7280; font-weight:600;">Klik atau drag & drop</div>
                    <div style="font-size:10.5px; color:#9ca3af;">SVG atau WebP · Maks 50 KB</div>
                    <div wire:loading wire:target="icon_image"
                         style="font-size:11px; color:#6b7280; margin-top:4px;">
                        <i class="fas fa-circle-notch fa-spin"></i> Mengunggah...
                    </div>
                </div>
                @error('icon_image') <div class="cd-err mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="row g-2 mb-2">
                {{-- Kategori Produk --}}
                <div class="col-md-4">
                    <label>Kategori Produk</label>
                    <input type="text" wire:model="category" class="cd-input"
                           placeholder="Pulsa">
                    <div class="cd-hint">Maps ke kategori di Loket/Digiflazz</div>
                </div>
                {{-- CMD --}}
                <div class="col-md-4">
                    <label>CMD <span style="color:#ef4444;">*</span></label>
                    <select wire:model="cmd" class="cd-input">
                        <option value="prepaid">Prepaid</option>
                        <option value="pasca">Pascabayar</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>
                {{-- Inquiry Type --}}
                <div class="col-md-4">
                    <label>Inquiry Type</label>
                    <select wire:model="inquiry_type" class="cd-input">
                        <option value="">Tidak ada</option>
                        <option value="pln">PLN</option>
                        <option value="emoney">E-Money</option>
                    </select>
                </div>
            </div>

            <div class="row g-2 mb-3">
                {{-- Brand --}}
                <div class="col-md-6">
                    <label>Brand (Pascabayar)</label>
                    <input type="text" wire:model="brand" class="cd-input"
                           placeholder="PLN PASCABAYAR">
                    <div class="cd-hint">Untuk item pascabayar</div>
                </div>
                {{-- Initial Brand --}}
                <div class="col-md-6">
                    <label>Initial Brand</label>
                    <input type="text" wire:model="initial_brand" class="cd-input"
                           placeholder="TELKOMSEL">
                    <div class="cd-hint">Auto-select brand saat masuk</div>
                </div>
            </div>

            <div class="row g-2 mb-3">
                {{-- Product Type Filter --}}
                <div class="col-md-6">
                    <label>Flag <span style="color:#9ca3af; font-weight:400;">(product_type_filter)</span></label>
                    <select wire:model="product_type_filter" class="cd-input">
                        <option value="">— Tidak ada —</option>
                        <option value="pulsa_reguler">pulsa_reguler</option>
                        <option value="paket_data">paket_data</option>
                        <option value="paket_telpon">paket_telpon</option>
                        <option value="paket_sms">paket_sms</option>
                        <option value="masa_aktif">masa_aktif</option>
                        <option value="voucher">voucher</option>
                    </select>
                    <div class="cd-hint">Filter produk berdasarkan tipe di Loket Bayar</div>
                </div>
            </div>

            {{-- Produk Inquiry --}}
            <div class="row g-2 mb-3">
                <div class="col-md-8">
                    <label>Produk Inquiry <span style="color:#9ca3af; font-weight:400;">(SKU)</span></label>
                    <input type="text" wire:model="inquiry_sku" class="cd-input"
                           placeholder="cth: PLNPRE300020">
                    <div class="cd-hint">SKU yang dipakai untuk cek nama pelanggan (override produk yang dipilih user).</div>
                </div>
                <div class="col-md-4">
                    <label>Provider Inquiry</label>
                    <select wire:model="inquiry_provider" class="cd-input">
                        <option value="">— Auto —</option>
                        <option value="loketbayar">Loket Bayar</option>
                        <option value="digiflazz">Digiflazz</option>
                    </select>
                    <div class="cd-hint">Provider tujuan inquiry.</div>
                </div>
            </div>


            {{-- ════════════════ UI CONFIG (Mobile) ════════════════ --}}
            <div style="padding-top:8px; border-top:1px solid #f3f4f6;">
                <div style="font-size:11px; font-weight:700; color:#374151; text-transform:uppercase; letter-spacing:.5px; margin-bottom:8px;">
                    Konfigurasi Tampilan Mobile
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:12px;">
                <div>
                    <label>Tipe Halaman</label>
                    <select wire:model="screen_type" class="cd-input">
                        <option value="generic">Generic (produk biasa)</option>
                        <option value="inquiry">Inquiry (cek tagihan dulu)</option>
                        <option value="emoney_picker">E-Wallet picker</option>
                        <option value="topup_game_list">TopUp Game list</option>
                        <option value="bank_transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                        <option value="nfc_toll">NFC E-Toll</option>
                    </select>
                    <div class="cd-hint">Alur utama halaman di mobile.</div>
                </div>
                <div>
                    <label>Layout Produk</label>
                    <select wire:model="product_layout" class="cd-input">
                        <option value="grid">Grid</option>
                        <option value="list">List</option>
                    </select>
                    <div class="cd-hint">Tampilan produk (grid/list).</div>
                </div>
                <div>
                    <label>Jumlah Kolom</label>
                    <select wire:model="product_columns" class="cd-input">
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                    </select>
                    <div class="cd-hint">Khusus grid.</div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px; padding-top:8px;">
                <div>
                    <label>Label Input</label>
                    <input type="text" wire:model="input_label" class="cd-input" placeholder="Nomor HP / IDPEL / ID Player">
                    <div class="cd-hint">Teks label di atas input field.</div>
                </div>
                <div>
                    <label>Placeholder / Hint</label>
                    <input type="text" wire:model="input_hint" class="cd-input" placeholder="08xxxxxxxxxx">
                    <div class="cd-hint">Hint text di dalam input field.</div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap:12px; padding-top:8px;">
                <div>
                    <label>Tipe Keyboard</label>
                    <select wire:model="input_keyboard" class="cd-input">
                        <option value="number">Number</option>
                        <option value="text">Text</option>
                    </select>
                </div>
                <div>
                    <label>Min Karakter</label>
                    <input type="number" wire:model="input_min_length" class="cd-input" placeholder="10" min="1" max="30">
                </div>
                <div>
                    <label>Max Karakter</label>
                    <input type="number" wire:model="input_max_length" class="cd-input" placeholder="13" min="1" max="30">
                </div>
            </div>

            <div style="display:flex; gap:24px; padding-top:8px;">
                <label class="cd-switch-row" style="cursor:pointer;">
                    <span class="cd-switch">
                        <input type="checkbox" wire:model="show_brand_tabs">
                        <span class="cd-switch-slider"></span>
                    </span>
                    <span style="color:#374151; font-weight:600;">Tampilkan Brand Tabs</span>
                </label>
                <label class="cd-switch-row" style="cursor:pointer;">
                    <span class="cd-switch">
                        <input type="checkbox" wire:model="auto_detect_brand">
                        <span class="cd-switch-slider"></span>
                    </span>
                    <span style="color:#374151; font-weight:600;">Auto-detect Brand dari Input (prefix)</span>
                </label>
            </div>

            <div style="display:flex; gap:24px; padding-top:4px; border-top:1px solid #f3f4f6;">
                <label class="cd-switch-row" style="cursor:pointer;">
                    <span class="cd-switch">
                        <input type="checkbox" wire:model="is_postpaid">
                        <span class="cd-switch-slider"></span>
                    </span>
                    <span style="color:#374151; font-weight:600;">Pascabayar</span>
                </label>
                <label class="cd-switch-row" style="cursor:pointer;">
                    <span class="cd-switch">
                        <input type="checkbox" wire:model="is_active">
                        <span class="cd-switch-slider"></span>
                    </span>
                    <span style="color:#374151; font-weight:600;">Aktif</span>
                </label>
            </div>
        </div>

        <div class="cd-modal-footer">
            <button wire:click="closeModal()" class="cd-btn cd-btn-edit">Batal</button>
            <button wire:click="save()" wire:loading.attr="disabled" wire:target="save"
                    class="cd-btn cd-btn-dark">
                <span wire:loading.remove wire:target="save">
                    <i class="fas fa-save me-1"></i>
                    {{ $editingId ? 'Simpan Perubahan' : 'Tambah Kategori' }}
                </span>
                <span wire:loading wire:target="save">
                    <i class="fas fa-circle-notch fa-spin me-1"></i> Menyimpan…
                </span>
            </button>
        </div>

    </div>
</div>
@endif

{{-- SortableJS --}}
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
(function() {
    function initSortables() {
        document.querySelectorAll('[id^="sortable-"]').forEach(function(el) {
            if (el._sortable) return;
            el._sortable = new Sortable(el, {
                handle: '.cd-sort-handle',
                animation: 150,
                ghostClass: 'sort-ghost',
                onEnd: function() {
                    var ids = [...el.querySelectorAll('tr[data-id]')]
                        .map(function(r) { return parseInt(r.dataset.id); });
                    var wire = window.Livewire && window.Livewire.find(
                        document.querySelector('[wire\\:id]')?.getAttribute('wire:id')
                    );
                    if (wire) wire.call('reorder', ids);
                }
            });
        });
    }
    document.addEventListener('livewire:navigated', initSortables);
    document.addEventListener('livewire:update', initSortables);
    initSortables();
})();
</script>

</div>
