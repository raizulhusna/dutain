@extends('admin.layouts.app')
@section('title', 'Brand')
@section('breadcrumb')
<li class='breadcrumb-item active'>Brand</li>
@endsection

@section('content')
<div class='card'>
    <div class='card-header d-flex align-items-center justify-content-between flex-wrap'>
        <h3 class='card-title mb-2 mb-md-0'>Master Brand Provider PPOB</h3>
        <span class='badge badge-light border px-2 py-1'>Total Brand: {{ number_format($brands->count()) }}</span>
    </div>
    <div class='card-body'>
        <div class='alert alert-info py-2 mb-3'>
            Brand di halaman ini diambil langsung dari produk provider (contoh: Telkomsel, Tri, Indosat, OVO, BRIZZI) dan akan berubah mengikuti hasil sinkronisasi produk.
        </div>
        <table id='brandsTable' class='table table-hover table-sm w-100'>
            <thead>
                <tr>
                    <th>Brand</th>
                    <th>Total Produk</th>
                    <th>Produk Aktif</th>
                    <th>Jumlah Kategori</th>
                </tr>
            </thead>
            <tbody>
                @forelse($brands as $brand)
                <tr>
                    <td><strong>{{ $brand->brand }}</strong></td>
                    <td>{{ number_format((int) $brand->total_products) }}</td>
                    <td>{{ number_format((int) $brand->active_products) }}</td>
                    <td>{{ number_format((int) $brand->total_categories) }}</td>
                </tr>
                @empty
                <tr><td colspan='4' class='text-center text-muted py-4'>Tidak ada data brand.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    $('#brandsTable').DataTable({
        pageLength: 25,
        order: [[0, 'asc']],
        responsive: true,
        language: {
            search: 'Cari Brand:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
    });
});
</script>
@endpush
