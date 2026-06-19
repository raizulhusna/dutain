@extends('admin.layouts.app')
@section('title', 'Produk')
@section('breadcrumb')
<li class="breadcrumb-item active">Produk</li>
@endsection

@section('content')
@php
    $defaultTabCategories = [
        'Pulsa', 'Paket Data', 'Token Listrik', 'Pulsa Transfer', 'Paket Telpon', 'Voucher Game', 'Voucher TV',
        'Tagihan Listrik', 'BPJS', 'PDAM', 'Tagihan Internet', 'Telepon Pascabayar', 'TV Kabel',
        'E-Money', 'Saldo Ojol', 'E-Toll', 'Google Play', 'Spotify', 'Netflix', 'Telegram', 'TikTok', 'Voucher Lainnya', 'Lainnya',
    ];

    $tabCategories = collect($defaultTabCategories)->merge($categories)->filter()->unique()->values();
@endphp

<div class="card mb-3">
    <div class="card-body py-2">
        <div class="d-flex align-items-center justify-content-between flex-wrap">
            <div class="mb-2 mb-md-0">
                <div class="h5 mb-0">Produk</div>
                <small class="text-muted">Kelola produk per kategori dari tab di bawah.</small>
            </div>
            <div class="d-flex align-items-center" style="gap:8px;">
                <span class="badge badge-light border px-2 py-1">Total: {{ number_format($totalProducts) }}</span>
                <span class="badge badge-light border px-2 py-1">Aktif: {{ number_format($activeProducts) }}</span>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalSyncProducts">
                    <i class="fas fa-sync-alt mr-1"></i> Sinkronisasi Digiflazz
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header pb-2">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
            <h3 class="card-title mb-0">Manajemen Produk</h3>
            <div class="d-flex align-items-center" style="gap:8px;">
                <div class="input-group input-group-sm" style="min-width:220px;">
                    <input id="tableSearch" type="text" class="form-control" placeholder="Cari SKU / produk / brand">
                    <div class="input-group-append">
                        <button id="btnResetTable" class="btn btn-default" type="button"><i class="fas fa-undo"></i></button>
                    </div>
                </div>
                <select id="filterBrand" class="form-control form-control-sm" style="min-width:150px;">
                    <option value="">Semua Brand</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand }}">{{ $brand }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="category-pills-wrap">
            <button type="button" class="btn btn-sm btn-outline-primary category-tab-btn active" data-category="">Semua</button>
            @foreach($tabCategories as $cat)
                <button type="button" class="btn btn-sm btn-light border category-tab-btn" data-category="{{ $cat }}">{{ $cat }}</button>
            @endforeach
        </div>

        <div class="selected-category-toolbar mt-2 p-2">
            <div class="d-flex align-items-center justify-content-between flex-wrap">
                <div class="mb-2 mb-md-0">
                    <small class="text-muted">Kategori aktif:</small>
                    <span id="activeCategoryLabel" class="badge badge-primary ml-1">Semua</span>
                </div>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <button type="button" id="btnMoveSelectedProducts" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalMoveSelectedProducts" disabled>
                        Pindahkan Produk Terpilih
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning btn-action-by-tab" data-bs-toggle="modal" data-bs-target="#modalMoveCategory">
                        Pindahkan Kategori
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary btn-action-by-tab" data-bs-toggle="modal" data-bs-target="#modalLevelPricing">
                        Update Harga Level
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-action-by-tab" data-bs-toggle="modal" data-bs-target="#modalStatus">
                        Update Status
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-action-by-tab" data-bs-toggle="modal" data-bs-target="#modalDeleteCategory">
                        Hapus Data
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card-body p-3">
        <div class="table-responsive">
            <table id="productsTable" class="table table-sm table-hover table-striped w-100">
                <thead>
                    <tr>
                        <th class="text-center" style="width:36px;"><input type="checkbox" id="checkAllProducts"></th>
                        <th>SKU</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Brand</th>
                        <th>Harga Beli</th>
                        <th>Bronze</th>
                        <th>Gold</th>
                        <th>Platinum</th>
                        <th>Coins</th>
                        <th>Promo</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="product-checkbox" value="{{ $product->id }}">
                        </td>
                        <td><code>{{ $product->buyer_sku_code }}</code></td>
                        <td>{{ Str::limit($product->product_name, 42) }}</td>
                        <td data-search="{{ $product->local_category ?? $product->category }}" data-order="{{ $product->local_category ?? $product->category }}">
                            {{ $product->local_category ?? $product->category }}
                            @if(($product->local_category ?? null) && $product->local_category !== $product->category)
                                <small class="text-muted d-block">Provider: {{ $product->category }}</small>
                            @endif
                        </td>
                        <td>{{ $product->brand }}</td>
                        <td>Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                        <td>{{ $product->price_bronze ? 'Rp ' . number_format($product->price_bronze, 0, ',', '.') : '-' }}</td>
                        <td>{{ $product->price_gold ? 'Rp ' . number_format($product->price_gold, 0, ',', '.') : '-' }}</td>
                        <td>{{ $product->price_platinum ? 'Rp ' . number_format($product->price_platinum, 0, ',', '.') : '-' }}</td>
                        <td>{{ $product->coins_reward ?? 0 }}</td>
                        <td>
                            @if($product->isPromoActive())
                                <span class="badge badge-danger">Rp {{ number_format($product->promo_price, 0, ',', '.') }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="text-center">
                            <label class="switch-toggle toggle-df-status mb-0" title="{{ $product->buyer_product_status ? 'Nonaktifkan' : 'Aktifkan' }}">
                                <input type="checkbox" data-id="{{ $product->id }}" {{ $product->buyer_product_status ? 'checked' : '' }}>
                                <span class="switch-slider"></span>
                            </label>
                        </td>
                        <td>
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-xs btn-outline-secondary"><i class="fas fa-edit"></i></a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMoveSelectedProducts" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formMoveSelectedProducts" action="{{ route('admin.products.move-selected') }}" method="POST">
                @csrf
                <div id="selectedProductIdsContainer"></div>
                <div class="modal-header">
                    <h5 class="modal-title">Pindahkan Produk Terpilih</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small class="text-muted d-block mb-3">Jumlah produk dipilih: <strong id="selectedProductsCount">0</strong></small>
                    <div class="form-group mb-0">
                        <label for="selectedTargetCategory">Pindah ke kategori</label>
                        <input type="text" name="target_category" id="selectedTargetCategory" class="form-control" list="moveCategoryOptions" placeholder="Contoh: PLN Prabayar" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Pindahkan Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalLevelPricing" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formBulkLevelPricing" action="{{ route('admin.products.bulk-level-pricing') }}" method="POST">
                @csrf
                <input type="hidden" name="category" class="input-active-category" value="">
                <div class="modal-header">
                    <h5 class="modal-title">Update Harga Level</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small class="text-muted d-block mb-2">Kategori: <strong class="active-category-modal-label">-</strong></small>
                    <div class="form-row">
                        <div class="col-4">
                            <label>Bronze +Rp</label>
                            <input type="number" name="bronze_markup" class="form-control" min="0" value="0" required>
                        </div>
                        <div class="col-4">
                            <label>Gold +Rp</label>
                            <input type="number" name="gold_markup" class="form-control" min="0" value="0" required>
                        </div>
                        <div class="col-4">
                            <label>Platinum +Rp</label>
                            <input type="number" name="platinum_markup" class="form-control" min="0" value="0" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-action-submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalStatus" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formBulkStatus" action="{{ route('admin.products.bulk-status') }}" method="POST">
                @csrf
                <input type="hidden" name="category" class="input-active-category" value="">
                <div class="modal-header">
                    <h5 class="modal-title">Update Status Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small class="text-muted d-block mb-2">Kategori: <strong class="active-category-modal-label">-</strong></small>
                    <select name="buyer_product_status" class="form-control" required>
                        <option value="1">Aktifkan semua produk kategori ini</option>
                        <option value="0">Nonaktifkan semua produk kategori ini</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-action-submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMoveCategory" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formBulkMoveCategory" action="{{ route('admin.products.bulk-move-category') }}" method="POST">
                @csrf
                <input type="hidden" name="source_category" class="input-active-category" value="">
                <div class="modal-header">
                    <h5 class="modal-title">Pindahkan Kategori Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small class="text-muted d-block mb-2">Kategori asal: <strong class="active-category-modal-label">-</strong></small>
                    <div class="form-group mb-0">
                        <label for="targetCategory">Pindah ke kategori</label>
                        <input type="text" name="target_category" id="targetCategory" class="form-control" list="moveCategoryOptions" placeholder="Contoh: PLN Prabayar" required>
                        <small class="text-muted">Produk pada tab aktif akan dipindahkan ke kategori lokal ini.</small>
                    </div>
                    <datalist id="moveCategoryOptions">
                        @foreach($categoryOptions as $categoryOption)
                            <option value="{{ $categoryOption }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-action-submit">Pindahkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDeleteCategory" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formBulkDelete" action="{{ route('admin.products.bulk-delete-category') }}" method="POST">
                @csrf
                @method('DELETE')
                <input type="hidden" name="category" class="input-active-category" value="">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">Hapus Data Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1">Kamu akan menghapus semua produk kategori:</p>
                    <p class="font-weight-bold mb-0 active-category-modal-label">-</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-action-submit">Hapus Permanen</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalSyncProducts" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formSyncProducts" action="{{ route('admin.products.sync') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Sinkronisasi Produk Digiflazz</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="syncCmd">Jenis Produk</label>
                        <select name="cmd" id="syncCmd" class="form-control">
                            <option value="prepaid">Prepaid</option>
                            <option value="pasca">Pascabayar</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="syncCategory">Kategori</label>
                        <input type="text" name="category" id="syncCategory" class="form-control" placeholder="Contoh: Pulsa">
                        <small class="text-muted">Otomatis mengikuti tab aktif. Kosongkan untuk sinkronisasi semua kategori.</small>
                    </div>
                    <div class="form-group">
                        <label for="syncBrand">Brand</label>
                        <input type="text" name="brand" id="syncBrand" class="form-control" placeholder="Contoh: TELKOMSEL">
                        <small class="text-muted">Opsional. Bisa dipakai untuk mempersempit hasil sync.</small>
                    </div>

                    {{-- Payload preview --}}
                    <div style="background:#111827; border-radius:8px; padding:12px 14px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:8px;">
                            <span style="font-size:10.5px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:.05em;">
                                <i class="fas fa-paper-plane mr-1"></i> Payload → api.digiflazz.com/v1/price-list
                            </span>
                            <span id="syncEndpoint" style="font-size:10px; color:#6b7280;">POST</span>
                        </div>
                        <pre id="syncPayloadPreview" style="margin:0; font-size:12px; color:#e2e8f0; font-family:monospace; line-height:1.6; white-space:pre-wrap; word-break:break-all;"></pre>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Mulai Sinkronisasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('css')
<style>
    .category-pills-wrap {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding: 2px 0 4px;
        white-space: nowrap;
    }
    .category-tab-btn {
        border-radius: 10px !important;
        font-weight: 600;
        font-size: 12px;
        line-height: 1.2;
        padding: 7px 12px;
        background: #ffffff;
        border: 1px solid #d7dee8 !important;
        color: #334155;
        transition: all .15s ease;
    }
    .category-tab-btn:hover {
        background: #f8fafc;
        border-color: #c5d0dd !important;
        color: #0f172a;
    }
    .category-tab-btn.active {
        background: #eaf2ff !important;
        border-color: #93c5fd !important;
        color: #1d4ed8 !important;
    }
    .selected-category-toolbar {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 6px;
    }
    #productsTable {
        border: 1px solid #e5e7eb;
        margin-bottom: 0 !important;
    }
    #productsTable thead th {
        background: #f8fafc;
        border-bottom: 1px solid #dbe2ea;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        white-space: nowrap;
        padding: 10px 12px;
    }
    #productsTable tbody td {
        padding: 9px 12px;
        vertical-align: middle;
    }
    #productsTable_wrapper .row:first-child {
        margin-bottom: 10px;
    }
    #productsTable_wrapper .row:last-child {
        margin-top: 12px;
    }
    #productsTable_wrapper .dataTables_info,
    #productsTable_wrapper .dataTables_paginate {
        padding-top: 0.5rem;
    }
    .btn-action-by-tab:disabled,
    .btn-action-submit:disabled {
        opacity: .55;
        cursor: not-allowed;
    }
    .product-checkbox,
    #checkAllProducts {
        width: 15px;
        height: 15px;
    }
    /* Switch toggle (iOS-style) */
    .switch-toggle {
        position: relative;
        display: inline-block;
        width: 40px;
        height: 22px;
        vertical-align: middle;
        cursor: pointer;
        user-select: none;
    }
    .switch-toggle input {
        opacity: 0;
        width: 0;
        height: 0;
        position: absolute;
    }
    .switch-toggle .switch-slider {
        position: absolute;
        inset: 0;
        background-color: #cfd4da;
        border-radius: 22px;
        transition: background-color .2s ease;
        box-shadow: inset 0 1px 2px rgba(0,0,0,.08);
    }
    .switch-toggle .switch-slider::before {
        content: "";
        position: absolute;
        height: 18px;
        width: 18px;
        left: 2px;
        top: 2px;
        background: #fff;
        border-radius: 50%;
        box-shadow: 0 1px 3px rgba(0,0,0,.25);
        transition: transform .2s ease;
    }
    .switch-toggle input:checked + .switch-slider {
        background-color: #28a745;
    }
    .switch-toggle input:checked + .switch-slider::before {
        transform: translateX(18px);
    }
    .switch-toggle input:focus-visible + .switch-slider {
        box-shadow: 0 0 0 3px rgba(40,167,69,.25);
    }
    .switch-toggle.is-loading,
    .switch-toggle input:disabled + .switch-slider {
        opacity: .6;
        cursor: wait;
    }
</style>
@endpush

@push('js')
<script>
$(function () {
    var selectedProductIds = [];

    var localToProviderCategory = {
        'Paket Data': 'Data',
        'Token Listrik': 'PLN',
        'Tagihan Listrik': 'PLN',
        'Paket Telpon': 'Paket SMS & Telpon',
        'Voucher Game': 'Games',
        'Voucher TV': 'TV',
        'Voucher Lainnya': 'Voucher'
    };

    function escapeRegex(text) {
        return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function getCategoryTargets(category) {
        if (!category) {
            return [];
        }

        var targets = [category];
        var providerCategory = localToProviderCategory[category];
        if (providerCategory) {
            targets.push(providerCategory);
        }

        return Array.from(new Set(targets.filter(Boolean)));
    }

    function getSyncCategoryValue(category) {
        if (!category) {
            return '';
        }

        return localToProviderCategory[category] || category;
    }

    function setActiveCategory(category) {
        var value = category || '';
        var label = value ? value : 'Semua';
        var syncValue = getSyncCategoryValue(value);

        $('#activeCategoryLabel').text(label);
        $('.active-category-modal-label').text(label);
        $('.input-active-category').val(value);
        $('#syncCategory').val(syncValue);

        var enabled = value !== '';
        $('.btn-action-by-tab').prop('disabled', !enabled);
        $('.btn-action-submit').prop('disabled', !enabled);
    }

    function syncCheckboxState() {
        $('.product-checkbox').each(function () {
            var id = String($(this).val());
            $(this).prop('checked', selectedProductIds.indexOf(id) !== -1);
        });

        var visibleCheckboxes = $('.product-checkbox');
        var checkedVisible = visibleCheckboxes.filter(':checked').length;

        $('#checkAllProducts').prop('checked', visibleCheckboxes.length > 0 && checkedVisible === visibleCheckboxes.length);
        $('#btnMoveSelectedProducts').prop('disabled', selectedProductIds.length === 0);
        $('#selectedProductsCount').text(selectedProductIds.length);
    }

    function rebuildSelectedProductInputs() {
        var container = $('#selectedProductIdsContainer');
        container.empty();

        selectedProductIds.forEach(function (id) {
            container.append('<input type="hidden" name="product_ids[]" value="' + id + '">');
        });
    }

    if ($.fn.DataTable.isDataTable('#productsTable')) {
        $('#productsTable').DataTable().destroy();
    }
    var table = $('#productsTable').DataTable({
        pageLength: 15,
        lengthMenu: [15, 25, 50, 100],
        order: [[3, 'asc'], [4, 'asc'], [2, 'asc']],
        responsive: true,
        pagingType: 'full_numbers',
        language: {
            search: 'Cari:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            emptyTable: 'Tidak ada produk ditemukan',
            zeroRecords: 'Data tidak ditemukan',
            paginate: {
                first: 'Awal',
                last: 'Akhir',
                next: 'Berikutnya',
                previous: 'Sebelumnya'
            }
        },
        columnDefs: [
            { targets: [0, 12], orderable: false, searchable: false }
        ]
    });

    table.on('draw', function () {
        syncCheckboxState();
    });

    $('#productsTable_filter').hide();

    $('#tableSearch').on('keyup', function () {
        table.search(this.value).draw();
    });

    $('#filterBrand').on('change', function () {
        table.column(4).search(this.value).draw();
    });

    $('#productsTable').on('change', '.product-checkbox', function () {
        var id = String($(this).val());

        if ($(this).is(':checked')) {
            if (selectedProductIds.indexOf(id) === -1) {
                selectedProductIds.push(id);
            }
        } else {
            selectedProductIds = selectedProductIds.filter(function (item) {
                return item !== id;
            });
        }

        syncCheckboxState();
    });

    $('#checkAllProducts').on('change', function () {
        var shouldCheck = $(this).is(':checked');

        $('.product-checkbox').each(function () {
            var id = String($(this).val());

            if (shouldCheck) {
                if (selectedProductIds.indexOf(id) === -1) {
                    selectedProductIds.push(id);
                }
            } else {
                selectedProductIds = selectedProductIds.filter(function (item) {
                    return item !== id;
                });
            }

            $(this).prop('checked', shouldCheck);
        });

        syncCheckboxState();
    });

    $('#btnMoveSelectedProducts').on('click', function () {
        rebuildSelectedProductInputs();
        $('#selectedProductsCount').text(selectedProductIds.length);
        $('#selectedTargetCategory').val('');
    });

    $('.category-tab-btn').on('click', function () {
        $('.category-tab-btn').removeClass('active');
        $(this).addClass('active');

        var selectedCategory = $(this).data('category') || '';
        if (selectedCategory) {
            var categoryTargets = getCategoryTargets(selectedCategory);
            var categoryPattern = categoryTargets.map(function (item) {
                return '^' + escapeRegex(item) + '$';
            }).join('|');

            table.column(3).search(categoryPattern, true, false).draw();
        } else {
            table.column(3).search('').draw();
        }

        setActiveCategory(selectedCategory);
    });

    $('#btnResetTable').on('click', function () {
        $('#tableSearch').val('');
        $('#filterBrand').val('');
        $('.category-tab-btn').removeClass('active');
        $('.category-tab-btn[data-category=""]').addClass('active');
        table.search('').column(3).search('').column(4).search('').draw();
        setActiveCategory('');
    });

    $('#formBulkLevelPricing, #formBulkStatus, #formBulkDelete, #formBulkMoveCategory').on('submit', function (e) {
        var category = $('.input-active-category').first().val();
        if (!category) {
            e.preventDefault();
            alert('Pilih kategori tab terlebih dahulu.');
            return;
        }

        if (this.id === 'formBulkMoveCategory') {
            var targetCategory = $('#targetCategory').val().trim();

            if (!targetCategory) {
                e.preventDefault();
                alert('Masukkan kategori tujuan terlebih dahulu.');
                return;
            }

            if (targetCategory === category) {
                e.preventDefault();
                alert('Kategori tujuan harus berbeda dari kategori asal.');
                return;
            }

            if (!confirm('Pindahkan semua produk dari kategori "' + category + '" ke "' + targetCategory + '"?')) {
                e.preventDefault();
            }
            return;
        }

        if (this.id === 'formBulkDelete' && !confirm('Yakin hapus semua produk kategori "' + category + '"?')) {
            e.preventDefault();
        }
    });

    function updateSyncPayloadPreview() {
        var cmd      = $('#syncCmd').val();
        var category = $('#syncCategory').val().trim();
        var brand    = $('#syncBrand').val().trim();

        var payload = {
            cmd:      cmd,
            username: '{{ config("services.digiflazz.username") }}',
            sign:     '{{ md5(config("services.digiflazz.username") . config("services.digiflazz.api_key") . "pricelist") }}'
        };
        if (category && cmd !== 'pasca') payload.category = category;
        if (brand)    payload.brand    = brand;

        $('#syncPayloadPreview').text(JSON.stringify(payload, null, 2));
    }

    $('#syncCmd, #syncCategory, #syncBrand').on('change input', updateSyncPayloadPreview);

    $('#modalSyncProducts').on('shown.bs.modal', function () {
        updateSyncPayloadPreview();
    });

    $('#syncCmd').on('change', function () {
        if (this.value === 'pasca') {
            $('#syncCategory').prop('readonly', true).attr('placeholder', 'Kategori tidak digunakan untuk pascabayar');
            $('#syncCategory').val('');
        } else {
            $('#syncCategory').prop('readonly', false).attr('placeholder', 'Contoh: Pulsa');
            $('#syncCategory').val(getSyncCategoryValue($('.input-active-category').first().val()));
        }
        updateSyncPayloadPreview();
    });

    $('#formSyncProducts').on('submit', function () {
        var cmd = $('#syncCmd').val();
        var category = $('#syncCategory').val();
        var brand = $('#syncBrand').val();
        var target = cmd.toUpperCase();

        if (category) target += ' | kategori ' + category;
        if (brand)    target += ' | brand ' + brand;

        return confirm('Mulai sinkronisasi ' + target + '?');
    });

    $('#formMoveSelectedProducts').on('submit', function (e) {
        var targetCategory = $('#selectedTargetCategory').val().trim();

        rebuildSelectedProductInputs();

        if (selectedProductIds.length === 0) {
            e.preventDefault();
            alert('Pilih minimal satu produk terlebih dahulu.');
            return;
        }

        if (!targetCategory) {
            e.preventDefault();
            alert('Masukkan kategori tujuan terlebih dahulu.');
            return;
        }

        if (!confirm('Pindahkan ' + selectedProductIds.length + ' produk terpilih ke kategori "' + targetCategory + '"?')) {
            e.preventDefault();
        }
    });

    setActiveCategory('');
    syncCheckboxState();
});

// Toggle status Digiflazz per produk
document.querySelector('#productsTable tbody').addEventListener('change', function (e) {
    const input = e.target.closest('.toggle-df-status input[type=checkbox]');
    if (!input) return;
    const label = input.closest('.toggle-df-status');
    const previous = !input.checked;
    input.disabled = true;
    label.classList.add('is-loading');
    fetch(`/admin/products/${input.dataset.id}/toggle-status`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
    })
    .then(r => r.json())
    .then(data => {
        const active = !!data.status;
        input.checked = active;
        label.title = active ? 'Nonaktifkan' : 'Aktifkan';
    })
    .catch(() => {
        input.checked = previous;
        alert('Gagal mengubah status');
    })
    .finally(() => {
        input.disabled = false;
        label.classList.remove('is-loading');
    });
});
</script>
@endpush
