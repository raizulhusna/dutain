@extends('admin.layouts.app')
@section('title', 'Penarikan')
@section('breadcrumb')
<li class="breadcrumb-item active">Penarikan</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h3 class="card-title mb-2 mb-md-0">Daftar Penarikan</h3>
        <small class="text-muted">Transaksi withdrawal pengguna.</small>
    </div>
    <div class="card-body">
        <table id="withdrawalsTable" class="table table-hover table-sm w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pengguna</th>
                    <th>Nama</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Order ID</th>
                    <th>Catatan</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($withdrawals as $w)
                <tr>
                    <td>{{ $w->id }}</td>
                    <td>{{ $w->user->name ?? '-' }}</td>
                    <td>{{ $w->name ?? '-' }}</td>
                    <td>Rp {{ number_format($w->amount, 0, ',', '.') }}</td>
                    <td>
                        @php
                            $statusColors = ['success' => 'success', 'completed' => 'success', 'pending' => 'warning', 'processing' => 'info', 'failed' => 'danger', 'rejected' => 'danger'];
                        @endphp
                        <span class="badge badge-{{ $statusColors[$w->status] ?? 'secondary' }}">
                            {{ ucfirst($w->status ?? '-') }}
                        </span>
                    </td>
                    <td><small>{{ $w->order_id ?? '-' }}</small></td>
                    <td>{{ \Illuminate\Support\Str::limit($w->note, 30) ?? '-' }}</td>
                    <td>{{ $w->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    if ($.fn.DataTable.isDataTable('#withdrawalsTable')) {
        $('#withdrawalsTable').DataTable().destroy();
    }
    $('#withdrawalsTable').DataTable({
        pageLength: 25,
        order: [[0, 'desc']],
        responsive: true,
        language: {
            search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data', zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
    });
});
</script>
@endpush
