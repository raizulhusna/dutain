@extends('admin.layouts.app')
@section('title', 'Transaksi QRIS')
@section('breadcrumb')
<li class="breadcrumb-item active">Transaksi QRIS</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h3 class="card-title mb-2 mb-md-0">Daftar Transaksi QRIS</h3>
        <small class="text-muted">Semua pembayaran via QRIS.</small>
    </div>
    <div class="card-body">
        <table id="qrisTable" class="table table-hover table-sm w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Merchant</th>
                    <th>Pembayar</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Reference</th>
                    <th>Catatan</th>
                    <th>Dibayar</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $tx)
                <tr>
                    <td>{{ $tx->id }}</td>
                    <td>{{ $tx->merchant->name ?? '-' }}</td>
                    <td>{{ $tx->payer->name ?? ($tx->payer_name ?? '-') }}</td>
                    <td>Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                    <td>
                        @php
                            $statusColors = ['paid' => 'success', 'success' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'expired' => 'secondary'];
                        @endphp
                        <span class="badge badge-{{ $statusColors[$tx->status] ?? 'secondary' }}">
                            {{ ucfirst($tx->status ?? '-') }}
                        </span>
                    </td>
                    <td><small>{{ $tx->reference_id ?? '-' }}</small></td>
                    <td>{{ \Illuminate\Support\Str::limit($tx->note, 25) ?? '-' }}</td>
                    <td>{{ $tx->paid_at ? \Carbon\Carbon::parse($tx->paid_at)->format('d/m/Y H:i') : '-' }}</td>
                    <td>{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    $('#qrisTable').DataTable({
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
