@extends('admin.layouts.app')
@section('title', 'Pengguna')
@section('breadcrumb')
<li class="breadcrumb-item active">Pengguna</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h3 class="card-title mb-2 mb-md-0">Daftar Pengguna</h3>
        <small class="text-muted">Gunakan pencarian tabel untuk menemukan pengguna lebih cepat.</small>
    </div>
    <div class="card-body">
        <table id="usersTable" class="table table-hover table-sm w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Level</th>
                    <th>Saldo</th>
                    <th>Coins</th>
                    <th>KYC</th>
                    <th>Bergabung</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>
                        <a href="{{ route('admin.users.show', $user) }}" style="text-decoration:none;">{{ $user->name }}</a>
                    </td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->phone ?? '-' }}</td>
                    <td>
                        @php
                            $lvlColors = ['bronze' => 'secondary', 'silver' => 'light', 'gold' => 'warning', 'platinum' => 'info'];
                        @endphp
                        <span class="badge badge-{{ $lvlColors[$user->level ?? 'bronze'] ?? 'secondary' }}">
                            {{ ucfirst($user->level ?? 'bronze') }}
                        </span>
                    </td>
                    <td>Rp {{ number_format($user->balance ?? 0, 0, ',', '.') }}</td>
                    <td>{{ $user->coins ?? 0 }}</td>
                    <td>
                        @if($user->kyc_verified)
                            <span class="badge badge-success"><i class="fas fa-check"></i></span>
                        @else
                            <span class="badge badge-secondary"><i class="fas fa-times"></i></span>
                        @endif
                    </td>
                    <td>{{ $user->created_at->format('d/m/Y') }}</td>
                    <td>
                        <a href="{{ route('admin.users.show', $user) }}" class="btn btn-xs btn-info"><i class="fas fa-eye"></i></a>
                    </td>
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
    if ($.fn.DataTable) {
        if ($.fn.DataTable.isDataTable('#usersTable')) {
            $('#usersTable').DataTable().destroy();
        }
        $('#usersTable').DataTable({
            pageLength: 25,
            order: [[0, 'desc']],
            responsive: true,
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampilkan _MENU_ data',
                info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                infoEmpty: 'Tidak ada data',
                zeroRecords: 'Data tidak ditemukan',
                paginate: {
                    first: 'Awal',
                    last: 'Akhir',
                    next: 'Berikutnya',
                    previous: 'Sebelumnya'
                }
            },
            columnDefs: [
                { targets: [9], orderable: false, searchable: false }
            ]
        });
    }
});
</script>
@endpush
