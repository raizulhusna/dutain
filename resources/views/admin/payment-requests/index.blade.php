@extends('admin.layouts.app')
@section('title', 'Permintaan Pembayaran')
@section('breadcrumb')
<li class="breadcrumb-item active">Permintaan Pembayaran</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h3 class="card-title mb-2 mb-md-0">Daftar Permintaan Pembayaran</h3>
        <small class="text-muted">Payment request antar pengguna.</small>
    </div>
    <div class="card-body">
        <table id="paymentRequestsTable" class="table table-hover table-sm w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminta</th>
                    <th>Target</th>
                    <th>Jumlah</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                <tr>
                    <td>{{ $req->id }}</td>
                    <td>{{ $req->requester->name ?? '-' }}</td>
                    <td>{{ $req->target->name ?? '-' }}</td>
                    <td>Rp {{ number_format($req->amount, 0, ',', '.') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($req->notes, 30) ?? '-' }}</td>
                    <td>
                        @php
                            $statusColors = ['paid' => 'success', 'completed' => 'success', 'pending' => 'warning', 'rejected' => 'danger', 'cancelled' => 'secondary', 'expired' => 'secondary'];
                        @endphp
                        <span class="badge badge-{{ $statusColors[$req->status] ?? 'secondary' }}">
                            {{ ucfirst($req->status ?? '-') }}
                        </span>
                    </td>
                    <td>{{ $req->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    if ($.fn.DataTable.isDataTable('#paymentRequestsTable')) {
        $('#paymentRequestsTable').DataTable().destroy();
    }
    $('#paymentRequestsTable').DataTable({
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
