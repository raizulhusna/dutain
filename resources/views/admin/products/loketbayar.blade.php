@extends('admin.layouts.app')
@section('title', 'Produk Loket Bayar')
@section('breadcrumb')
    <li class="breadcrumb-item">Produk</li>
    <li class="breadcrumb-item active">Loket Bayar</li>
@endsection

@section('content')

    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex align-items-center justify-content-between flex-wrap">
                <div class="mb-2 mb-md-0">
                    <div class="h5 mb-0">Produk Loket Bayar</div>
                    <small class="text-muted">Daftar produk dari provider Loket Bayar.</small>
                </div>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <span class="badge badge-light border px-2 py-1">Total: {{ number_format($totalProducts) }}</span>
                    <span class="badge badge-success border px-2 py-1">Aktif: {{ number_format($activeProducts) }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header pb-2">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
                <h3 class="card-title mb-0">Manajemen Produk Loket Bayar</h3>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <select id="filterCategory" class="form-control form-control-sm" style="min-width:150px;">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <select id="filterCmd" class="form-control form-control-sm" style="min-width:130px;">
                        <option value="">Semua Tipe</option>
                        <option value="prepaid">Prepaid</option>
                        <option value="pasca">Pascabayar</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" id="productsTable">
                    <thead class="thead-light">
                        <tr>
                            <th>Kode Produk</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Group</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">Admin</th>
                            <th class="text-right">Fee</th>
                            <th class="text-center">Tipe</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td><code class="text-sm">{{ $product->product_code }}</code></td>
                                <td>{{ $product->product_name }}</td>
                                <td><span class="badge badge-secondary">{{ $product->category }}</span></td>
                                <td class="text-muted small">{{ $product->group_name }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($product->price, 0, ',', '.') }}</td>
                                <td class="text-right text-muted small">{{ number_format($product->admin, 0, ',', '.') }}</td>
                                <td class="text-right text-muted small">{{ number_format($product->fee, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    @if($product->cmd === 'prepaid')
                                        <span class="badge badge-info">Prepaid</span>
                                    @else
                                        <span class="badge badge-warning">Pasca</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <label class="switch-toggle toggle-lb-status mb-0"
                                        title="{{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <input type="checkbox" data-id="{{ $product->id }}" {{ $product->is_active ? 'checked' : '' }}>
                                        <span class="switch-slider"></span>
                                    </label>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">Tidak ada produk ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
    <style>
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
            box-shadow: inset 0 1px 2px rgba(0, 0, 0, .08);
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
            box-shadow: 0 1px 3px rgba(0, 0, 0, .25);
            transition: transform .2s ease;
        }

        .switch-toggle input:checked+.switch-slider {
            background-color: #28a745;
        }

        .switch-toggle input:checked+.switch-slider::before {
            transform: translateX(18px);
        }

        .switch-toggle input:focus-visible+.switch-slider {
            box-shadow: 0 0 0 3px rgba(40, 167, 69, .25);
        }

        .switch-toggle.is-loading,
        .switch-toggle input:disabled+.switch-slider {
            opacity: .6;
            cursor: wait;
        }
    </style>
@endpush

@push('js')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(function () {
            if ($.fn.DataTable.isDataTable('#productsTable')) {
                $('#productsTable').DataTable().destroy();
            }
            var table = $('#productsTable').DataTable({
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                order: [[0, 'asc']],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ produk',
                    infoEmpty: 'Tidak ada produk',
                    zeroRecords: 'Produk tidak ditemukan',
                    paginate: { previous: 'Sebelumnya', next: 'Berikutnya' },
                },
                columnDefs: [
                    { orderable: false, targets: [8] },
                ],
            });

            // Filter kategori
            $('#filterCategory').on('change', function () {
                table.column(2).search(this.value).draw();
            });

            // Filter tipe
            $('#filterCmd').on('change', function () {
                table.column(7).search(this.value).draw();
            });

            // Toggle status — switch toggle
            $('#productsTable tbody').on('change', '.toggle-lb-status input[type=checkbox]', function () {
                var input = $(this);
                var label = input.closest('.toggle-lb-status');
                var id = input.data('id');
                var previous = !input.prop('checked');
                input.prop('disabled', true);
                label.addClass('is-loading');

                $.ajax({
                    url: '/admin/products/loketbayar/' + id + '/toggle-status',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json',
                    },
                    success: function (data) {
                        var active = !!data.status;
                        input.prop('checked', active);
                        label.attr('title', active ? 'Nonaktifkan' : 'Aktifkan');
                    },
                    error: function () {
                        input.prop('checked', previous);
                        alert('Gagal mengubah status');
                    },
                    complete: function () {
                        input.prop('disabled', false);
                        label.removeClass('is-loading');
                    },
                });
            });
        });
    </script>
@endpush