@extends('admin.layouts.app')
@section('title', 'Transfer Bank')
@section('breadcrumb')
<li class="breadcrumb-item active">Transfer Bank</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h3 class="card-title mb-2 mb-md-0">Daftar Transfer Bank</h3>
        <small class="text-muted">Penarikan/transfer ke rekening bank.</small>
    </div>
    <div class="card-body">
        <table id="bankTransfersTable" class="table table-hover table-sm w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pengguna</th>
                    <th>Bank</th>
                    <th>No. Rekening</th>
                    <th>Nama Rek.</th>
                    <th>Jumlah</th>
                    <th>Biaya</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transfers as $t)
                <tr>
                    <td>{{ $t->id }}</td>
                    <td>{{ $t->user->name ?? '-' }}</td>
                    <td>{{ $t->bank_name }} ({{ $t->bank_code }})</td>
                    <td>{{ $t->account_number }}</td>
                    <td>{{ $t->account_name }}</td>
                    <td>Rp {{ number_format($t->amount, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($t->fee ?? 0, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($t->total ?? 0, 0, ',', '.') }}</td>
                    <td>
                        @php
                            $statusColors = ['success' => 'success', 'completed' => 'success', 'pending' => 'warning', 'processing' => 'info', 'failed' => 'danger'];
                        @endphp
                        <span class="badge badge-{{ $statusColors[$t->status] ?? 'secondary' }}">
                            {{ ucfirst($t->status ?? '-') }}
                        </span>
                    </td>
                    <td>{{ $t->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    if ($.fn.DataTable.isDataTable('#bankTransfersTable')) {
        $('#bankTransfersTable').DataTable().destroy();
    }
    $('#bankTransfersTable').DataTable({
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
