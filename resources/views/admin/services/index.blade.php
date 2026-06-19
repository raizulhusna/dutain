@extends('admin.layouts.app')
@section('title', 'Brand')
@section('breadcrumb')
<li class="breadcrumb-item active">Brand</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h3 class="card-title mb-2 mb-md-0">Daftar Brand</h3>
        <a href="{{ route('admin.services.create') }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus mr-1"></i> Tambah Brand
        </a>
    </div>
    <div class="card-body">
        <table id="servicesTable" class="table table-hover table-sm w-100">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Kategori</th>
                    <th>Icon</th>
                    <th>Deskripsi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($services as $service)
                <tr>
                    <td>{{ $service->id }}</td>
                    <td>{{ $service->name }}</td>
                    <td>{{ $service->category ?? '-' }}</td>
                    <td>
                        @if($service->icon)
                            <i class="{{ $service->icon }}"></i> <small>{{ $service->icon }}</small>
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ \Illuminate\Support\Str::limit($service->description, 40) ?? '-' }}</td>
                    <td>
                        @if($service->is_active)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-secondary">Nonaktif</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-xs btn-warning"><i class="fas fa-edit"></i></a>
                        <form action="{{ route('admin.services.destroy', $service) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus brand ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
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
    if ($.fn.DataTable.isDataTable('#servicesTable')) {
        $('#servicesTable').DataTable().destroy();
    }
    $('#servicesTable').DataTable({
        pageLength: 25,
        order: [[2, 'asc'], [1, 'asc']],
        responsive: true,
        language: {
            search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data', zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        },
        columnDefs: [
            { targets: [6], orderable: false, searchable: false }
        ]
    });
});
</script>
@endpush
