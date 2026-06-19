@extends('admin.layouts.app')
@section('title', 'Transfer P2P')
@section('breadcrumb')
<li class="breadcrumb-item active">Transfer P2P</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h3 class="card-title mb-2 mb-md-0">Daftar Transfer P2P</h3>
        <small class="text-muted">Transfer antar pengguna.</small>
    </div>
    <div class="card-body">
        <table id="transfersTable" class="table table-hover table-sm w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pengirim</th>
                    <th>Penerima</th>
                    <th>Jumlah</th>
                    <th>Catatan</th>
                    <th>Status</th>
                    <th>Dijadwalkan</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transfers as $transfer)
                <tr>
                    <td>{{ $transfer->id }}</td>
                    <td>{{ $transfer->sender->name ?? '-' }}</td>
                    <td>{{ $transfer->receiver->name ?? '-' }}</td>
                    <td>Rp {{ number_format($transfer->amount, 0, ',', '.') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($transfer->notes, 30) ?? '-' }}</td>
                    <td>
                        @php
                            $statusColors = ['success' => 'success', 'completed' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'cancelled' => 'secondary'];
                        @endphp
                        <span class="badge badge-{{ $statusColors[$transfer->status] ?? 'secondary' }}">
                            {{ ucfirst($transfer->status ?? '-') }}
                        </span>
                    </td>
                    <td>{{ $transfer->scheduled_at ? \Carbon\Carbon::parse($transfer->scheduled_at)->format('d/m/Y H:i') : '-' }}</td>
                    <td>{{ $transfer->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    if ($.fn.DataTable.isDataTable('#transfersTable')) {
        $('#transfersTable').DataTable().destroy();
    }
    $('#transfersTable').DataTable({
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
