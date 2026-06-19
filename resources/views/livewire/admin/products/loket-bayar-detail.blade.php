<div>
    @once
    <style>
        .det-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(0,0,0,.07), 0 0 0 1px rgba(0,0,0,.05);
            overflow: hidden;
        }
        .det-card-header {
            padding: 14px 20px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .det-card-title {
            font-size: 13px;
            font-weight: 700;
            color: #111827;
        }
        .det-card-body { padding: 20px; }
        .det-field { margin-bottom: 16px; }
        .det-field:last-child { margin-bottom: 0; }
        .det-label {
            font-size: 11px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: 5px;
        }
        .det-input {
            width: 100%;
            font-size: 13px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px 12px;
            color: #111827;
            background: #fff;
            box-sizing: border-box;
            outline: none;
            transition: border-color .15s;
        }
        .det-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.1); }
        .det-input-readonly {
            background: #f9fafb;
            color: #6b7280;
            cursor: default;
        }
        .det-select {
            width: 100%;
            font-size: 13px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 8px 12px;
            color: #111827;
            background: #fff;
            box-sizing: border-box;
            outline: none;
            cursor: pointer;
        }
        .det-select:focus { border-color: #6366f1; }
        .det-seg {
            display: flex;
            background: #f3f4f6;
            border-radius: 8px;
            padding: 3px;
            gap: 2px;
        }
        .det-seg-btn {
            flex: 1;
            border: none;
            border-radius: 6px;
            padding: 7px 0;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all .15s;
            background: transparent;
            color: #374151;
        }
        .det-seg-btn.active {
            background: #111827;
            color: #fff;
        }
        .det-price-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 12px;
        }
        .det-price-row:last-child { margin-bottom: 0; }
        .det-price-label {
            font-size: 12px;
            color: #6b7280;
            width: 110px;
            flex-shrink: 0;
        }
        .det-price-input-wrap {
            flex: 1;
            position: relative;
        }
        .det-price-prefix {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 11px;
            font-weight: 600;
            color: #9ca3af;
            pointer-events: none;
        }
        .det-price-input {
            width: 100%;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 7px 10px 7px 28px;
            color: #111827;
            background: #fff;
            box-sizing: border-box;
            outline: none;
            text-align: right;
            transition: border-color .15s;
        }
        .det-price-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.1); }
        .det-price-input.readonly {
            background: #f9fafb;
            color: #6b7280;
        }
        .det-divider {
            border: none;
            border-top: 1px solid #f1f5f9;
            margin: 16px 0;
        }
        .det-badge-code {
            display: inline-block;
            background: #f1f5f9;
            color: #475569;
            font-size: 11px;
            font-family: monospace;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 5px;
        }
        .det-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 20px;
            cursor: pointer;
            border: none;
            transition: all .15s;
        }
        .det-toast {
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
            box-shadow: 0 8px 30px rgba(0,0,0,.25);
            display: flex;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transform: translateY(12px);
            transition: opacity .3s ease, transform .3s ease;
            pointer-events: none;
        }
        .det-toast.show { opacity: 1; transform: translateY(0); }
        .det-preset-btn {
            background: #f3f4f6;
            color: #374151;
            border: none;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s;
        }
        .det-preset-btn:hover { background: #e5e7eb; }
        .det-promo-preview {
            background: #fefce8;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 12px;
            color: #92400e;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-top: 4px;
        }
        .det-active-promo {
            background: #f0fdf4;
            border-radius: 10px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
    </style>
    @endonce

    @section('breadcrumb')
        <li class="breadcrumb-item"><a href="{{ route('admin.products.loketbayar') }}" style="color:inherit; text-decoration:none;">Loket Bayar</a></li>
        <li class="breadcrumb-item active">{{ $product->product_code }}</li>
    @endsection

    {{-- Top header --}}
    <div class="det-card mb-4">
        <div style="padding:16px 20px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
            <div style="display:flex; align-items:center; gap:12px;">
                <a href="{{ route('admin.products.loketbayar') }}"
                   style="background:#f3f4f6; border:none; border-radius:8px; padding:7px 12px; font-size:12px; font-weight:600; color:#374151; text-decoration:none; display:inline-flex; align-items:center; gap:6px; transition:background .15s;"
                   onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
                    <i class="fas fa-arrow-left" style="font-size:10px;"></i> Kembali
                </a>
                <div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span class="det-badge-code">{{ $product->product_code }}</span>
                        <span style="font-size:14px; font-weight:700; color:#111827;">
                            {{ $product->custom_name ?? $product->product_name }}
                        </span>
                        @if($product->custom_name)
                            <span style="font-size:11px; color:#9ca3af;">· asli: {{ $product->product_name }}</span>
                        @endif
                    </div>
                    <div style="margin-top:3px; display:flex; align-items:center; gap:6px;">
                        @if($product->category)
                            <span style="font-size:11px; color:#6b7280;">{{ $product->category }}</span>
                        @endif
                        @if($product->operator_name)
                            <span style="font-size:11px; color:#9ca3af;">·</span>
                            <span style="font-size:11px; color:#6b7280;">{{ $product->operator_name }}</span>
                        @endif
                        <span style="font-size:11px; color:#9ca3af;">·</span>
                        <span style="font-size:11px; color:#6b7280;">{{ $product->cmd === 'prepaid' ? 'Prepaid' : 'Pascabayar' }}</span>
                    </div>
                </div>
            </div>
            <button type="button" wire:click="$toggle('isActive'); $nextTick(() => saveInfo())"
                class="det-status-pill"
                style="background:{{ $isActive ? '#dcfce7' : '#fee2e2' }}; color:{{ $isActive ? '#15803d' : '#dc2626' }};">
                <span style="width:7px; height:7px; border-radius:50%; background:{{ $isActive ? '#16a34a' : '#dc2626' }}; display:inline-block;"></span>
                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
            </button>
            <button type="button" wire:click="$toggle('skipInquiry'); $nextTick(() => saveInfo())"
                class="det-status-pill" style="margin-left:8px; background:{{ $skipInquiry ? '#dbeafe' : '#f3f4f6' }}; color:{{ $skipInquiry ? '#1d4ed8' : '#6b7280' }};">
                <span style="width:7px; height:7px; border-radius:50%; background:{{ $skipInquiry ? '#2563eb' : '#9ca3af' }}; display:inline-block;"></span>
                Skip Inquiry: {{ $skipInquiry ? 'Ya' : 'Tidak' }}
            </button>
        </div>
    </div>

    <div class="row g-3">

        {{-- ── Kolom kiri: Identitas ── --}}
        <div class="col-md-4">
            <div class="det-card h-100">
                <div class="det-card-header">
                    <span class="det-card-title"><i class="fas fa-info-circle me-2" style="color:#6366f1;"></i>Identitas Produk</span>
                </div>
                <div class="det-card-body">

                    <div class="det-field">
                        <div class="det-label">Kode Produk</div>
                        <input type="text" value="{{ $product->product_code }}" readonly class="det-input det-input-readonly">
                    </div>

                    <div class="det-field">
                        <div class="det-label">Nama Tampil</div>
                        <input wire:model="customName" type="text" placeholder="{{ $product->product_name }}" class="det-input">
                        @if($product->custom_name)
                            <div style="font-size:10.5px; color:#6b7280; margin-top:4px;">Nama asli: {{ $product->product_name }}</div>
                        @endif
                    </div>

                    <div class="det-field">
                        <div class="det-label">Kategori</div>
                        <select wire:model="category" class="det-select">
                            <option value="">— Kosong —</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat['value'] }}">{{ $cat['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="det-field">
                        <div class="det-label">Operator</div>
                        <select wire:model="operatorName" class="det-select">
                            <option value="">— Kosong —</option>
                            @foreach($operators as $op)
                                <option value="{{ $op }}">{{ $op }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="det-field">
                        <div class="det-label">Tipe</div>
                        <div class="det-seg">
                            <button type="button" class="det-seg-btn {{ $cmd === 'prepaid' ? 'active' : '' }}"
                                wire:click="$set('cmd','prepaid')">Prepaid</button>
                            <button type="button" class="det-seg-btn {{ $cmd === 'pasca' ? 'active' : '' }}"
                                wire:click="$set('cmd','pasca')">Pascabayar</button>
                        </div>
                    </div>

                    <hr class="det-divider">

                    <button wire:click="saveInfo()" wire:loading.attr="disabled" wire:target="saveInfo"
                        class="btn btn-sm btn-primary w-100" style="font-size:12px; font-weight:700; padding:8px;">
                        <span wire:loading.remove wire:target="saveInfo"><i class="fas fa-save me-1"></i>Simpan Identitas</span>
                        <span wire:loading wire:target="saveInfo"><i class="fas fa-circle-notch fa-spin me-1"></i>Menyimpan…</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- ── Kolom kanan: Harga + Promo ── --}}
        <div class="col-md-8 d-flex flex-column gap-3">

            {{-- Harga --}}
            <div class="det-card">
                <div class="det-card-header">
                    <span class="det-card-title"><i class="fas fa-tag me-2" style="color:#f59e0b;"></i>Harga</span>
                    <span style="font-size:11px; color:#9ca3af;">Level 2 & 3 untuk reseller</span>
                </div>
                <div class="det-card-body">

                    {{-- Harga dasar --}}
                    <div class="det-price-row">
                        <span class="det-price-label">Harga Dasar</span>
                        <div class="det-price-input-wrap">
                            <span class="det-price-prefix">Rp</span>
                            <input type="text" value="{{ number_format($product->price, 0, ',', '.') }}"
                                readonly class="det-price-input readonly">
                        </div>
                        <span style="font-size:10px; color:#9ca3af; white-space:nowrap;">dari provider</span>
                    </div>

                    {{-- Custom harga --}}
                    <div class="det-price-row">
                        <span class="det-price-label">Custom Harga</span>
                        <div class="det-price-input-wrap">
                            <span class="det-price-prefix">Rp</span>
                            <input wire:model="customPrice" type="text" placeholder="sama dengan dasar"
                                class="det-price-input" style="{{ $customPrice ? 'border-color:#6366f1;' : '' }}">
                        </div>
                        @if($customPrice)
                            <button type="button" wire:click="clearCustomPrice()"
                                style="background:#fee2e2; color:#dc2626; border:none; border-radius:6px; padding:5px 10px; font-size:11px; font-weight:600; cursor:pointer; white-space:nowrap;">
                                <i class="fas fa-times"></i> Reset
                            </button>
                        @else
                            <span style="font-size:10px; color:#9ca3af; white-space:nowrap;">opsional</span>
                        @endif
                    </div>

                    <hr class="det-divider">

                    {{-- Level 1 --}}
                    <div class="det-price-row">
                        <span class="det-price-label" style="color:#6366f1;">Level 1</span>
                        <div class="det-price-input-wrap">
                            <span class="det-price-prefix">Rp</span>
                            <input wire:model="priceLevel1" type="text" placeholder="0"
                                class="det-price-input">
                        </div>
                    </div>

                    {{-- Level 2 --}}
                    <div class="det-price-row">
                        <span class="det-price-label" style="color:#8b5cf6;">Level 2</span>
                        <div class="det-price-input-wrap">
                            <span class="det-price-prefix">Rp</span>
                            <input wire:model="priceLevel2" type="text" placeholder="0"
                                class="det-price-input">
                        </div>
                    </div>

                    {{-- Level 3 --}}
                    <div class="det-price-row">
                        <span class="det-price-label" style="color:#a78bfa;">Level 3</span>
                        <div class="det-price-input-wrap">
                            <span class="det-price-prefix">Rp</span>
                            <input wire:model="priceLevel3" type="text" placeholder="0"
                                class="det-price-input">
                        </div>
                    </div>

                    <hr class="det-divider">

                    {{-- Admin fee --}}
                    <div class="det-price-row">
                        <span class="det-price-label">Admin Fee</span>
                        <div class="det-price-input-wrap">
                            <span class="det-price-prefix">Rp</span>
                            <input wire:model="adminFee" type="text" placeholder="0" class="det-price-input">
                        </div>
                    </div>

                    {{-- Fee --}}
                    <div class="det-price-row">
                        <span class="det-price-label">Fee</span>
                        <div class="det-price-input-wrap">
                            <span class="det-price-prefix">Rp</span>
                            <input wire:model="fee" type="text" placeholder="0" class="det-price-input">
                        </div>
                    </div>

                    <hr class="det-divider">

                    <button wire:click="savePricing()" wire:loading.attr="disabled" wire:target="savePricing"
                        class="btn btn-sm btn-warning w-100" style="font-size:12px; font-weight:700; padding:8px; color:#fff;">
                        <span wire:loading.remove wire:target="savePricing"><i class="fas fa-save me-1"></i>Simpan Harga</span>
                        <span wire:loading wire:target="savePricing"><i class="fas fa-circle-notch fa-spin me-1"></i>Menyimpan…</span>
                    </button>
                </div>
            </div>

            {{-- Promo --}}
            <div class="det-card">
                <div class="det-card-header">
                    <span class="det-card-title"><i class="fas fa-fire me-2" style="color:#ef4444;"></i>Promo</span>
                    @if($product->promo_price)
                        <span style="font-size:11px; font-weight:700; color:#16a34a; background:#dcfce7; padding:3px 10px; border-radius:20px;">
                            Aktif · Rp {{ number_format($product->promo_price, 0, ',', '.') }}
                        </span>
                    @else
                        <span style="font-size:11px; color:#9ca3af;">Tidak ada promo aktif</span>
                    @endif
                </div>
                <div class="det-card-body">

                    @if($product->promo_price)
                    <div class="det-active-promo">
                        <div>
                            <div style="font-size:13px; font-weight:700; color:#15803d;">
                                Rp {{ number_format($product->promo_price, 0, ',', '.') }}
                            </div>
                            <div style="font-size:11px; color:#6b7280; margin-top:2px;">
                                @if($product->promo_start_date && $product->promo_end_date)
                                    {{ $product->promo_start_date->format('d M Y') }} → {{ $product->promo_end_date->format('d M Y') }}
                                @elseif($product->promo_end_date)
                                    Hingga {{ $product->promo_end_date->format('d M Y') }}
                                @else
                                    Berlaku tanpa batas
                                @endif
                            </div>
                        </div>
                        <button wire:click="clearPromo()" style="background:#fee2e2; color:#dc2626; border:none; border-radius:8px; padding:6px 14px; font-size:12px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-times me-1"></i>Hapus Promo
                        </button>
                    </div>
                    @endif

                    {{-- Nilai + toggle Rp/% --}}
                    <div class="det-field">
                        <div class="det-label">{{ $promoType === 'fixed' ? 'Harga Promo' : 'Persentase Diskon' }}</div>
                        <div style="display:flex; border:1px solid #e5e7eb; border-radius:8px; overflow:hidden;">
                            <input wire:model="promoValue" type="number" placeholder="0" min="0"
                                style="flex:1; border:none; padding:9px 12px; font-size:15px; font-weight:600; color:#111827; outline:none; background:#fff;">
                            <div style="display:flex; border-left:1px solid #e5e7eb;">
                                <button type="button" wire:click="$set('promoType','fixed')"
                                    style="background:{{ $promoType === 'fixed' ? '#111827' : '#f9fafb' }}; color:{{ $promoType === 'fixed' ? '#fff' : '#9ca3af' }}; border:none; padding:0 13px; font-size:11px; font-weight:700; cursor:pointer; transition:all .15s;">
                                    Rp
                                </button>
                                <button type="button" wire:click="$set('promoType','percentage')"
                                    style="background:{{ $promoType === 'percentage' ? '#111827' : '#f9fafb' }}; color:{{ $promoType === 'percentage' ? '#fff' : '#9ca3af' }}; border:none; border-left:1px solid #e5e7eb; padding:0 13px; font-size:14px; font-weight:700; cursor:pointer; transition:all .15s;">
                                    %
                                </button>
                            </div>
                        </div>
                        @if($promoType === 'percentage' && $promoValue !== '')
                            @php $base = (float)($product->custom_price ?? $product->price); $disc = $base * (1 - (float)$promoValue / 100); @endphp
                            <div style="font-size:11px; color:#6366f1; margin-top:5px;">
                                = Rp {{ number_format(max(0,$disc), 0, ',', '.') }} dari harga Rp {{ number_format($base, 0, ',', '.') }}
                            </div>
                        @endif
                    </div>

                    {{-- Periode --}}
                    <div class="det-field">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:5px;">
                            <span class="det-label" style="margin:0;">Periode</span>
                            <div style="display:flex; gap:4px;">
                                <button type="button" class="det-preset-btn" wire:click="setPromoPreset(7)">+7 hari</button>
                                <button type="button" class="det-preset-btn" wire:click="setPromoPreset(30)">+30 hari</button>
                                <button type="button" class="det-preset-btn" wire:click="setPromoPreset(90)">+90 hari</button>
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <input wire:model="promoStartDate" type="date"
                                style="flex:1; font-size:12px; border:1px solid #e5e7eb; border-radius:8px; padding:8px 10px; color:#111827; outline:none; box-sizing:border-box;">
                            <span style="color:#9ca3af; font-size:13px; flex-shrink:0;">→</span>
                            <input wire:model="promoEndDate" type="date"
                                style="flex:1; font-size:12px; border:1px solid #e5e7eb; border-radius:8px; padding:8px 10px; color:#111827; outline:none; box-sizing:border-box;">
                        </div>
                    </div>

                    {{-- Preview --}}
                    @if($promoValue !== '')
                    <div class="det-promo-preview">
                        <i class="fas fa-tag" style="margin-top:1px; opacity:.7;"></i>
                        <span>
                            @if($promoType === 'fixed')
                                Harga promo <strong>Rp {{ number_format((float)str_replace(['.', ','], ['', '.'], $promoValue), 0, ',', '.') }}</strong>
                            @else
                                Diskon <strong>{{ $promoValue }}%</strong> dari harga asli
                            @endif
                            @if($promoEndDate)
                                · berakhir <strong>{{ \Carbon\Carbon::parse($promoEndDate)->format('d M Y') }}</strong>
                            @endif
                        </span>
                    </div>
                    @endif

                    <div style="display:flex; gap:8px; margin-top:16px;">
                        @if($product->promo_price)
                            <button wire:click="clearPromo()" class="btn btn-sm btn-danger" style="font-size:12px; font-weight:600; padding:8px 16px;">
                                <i class="fas fa-times me-1"></i>Hapus
                            </button>
                        @endif
                        <button wire:click="savePromo()" wire:loading.attr="disabled" wire:target="savePromo"
                            class="btn btn-sm btn-success flex-fill" style="font-size:12px; font-weight:700; padding:8px;">
                            <span wire:loading.remove wire:target="savePromo"><i class="fas fa-save me-1"></i>Simpan Promo</span>
                            <span wire:loading wire:target="savePromo"><i class="fas fa-circle-notch fa-spin me-1"></i>Menyimpan…</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- Toast --}}
    <div id="det-toast" class="det-toast">
        <i class="fas fa-check-circle" style="color:#34d399;"></i>
        <span id="det-toast-msg"></span>
    </div>

    @script
    <script>
        Livewire.on('toast', ({ message }) => {
            const t = document.getElementById('det-toast');
            const m = document.getElementById('det-toast-msg');
            if (!t || !m) return;
            m.textContent = message;
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3000);
        });
    </script>
    @endscript
</div>
