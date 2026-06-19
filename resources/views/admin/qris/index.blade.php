@extends('admin.layouts.app')
@section('title', 'QRIS Merchant')
@section('breadcrumb')
<li class="breadcrumb-item active">QRIS Merchant</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar QRIS Merchant</h3>
        <div class="card-tools">
            <form action="" method="GET" class="form-inline">
                <select name="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua</option>
                </select>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari..." value="{{ request('search') }}">
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Pemilik</th>
                    <th>Nama Usaha</th>
                    <th>Jenis Usaha</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($merchants as $m)
                <tr>
                    <td>{{ $m->id }}</td>
                    <td>
                        @if($m->user)
                            <a href="{{ route('admin.users.show', $m->user) }}">{{ $m->user->name }}</a>
                        @else - @endif
                    </td>
                    <td>{{ $m->business_name }}</td>
                    <td>{{ $m->business_type }}</td>
                    <td>
                        @if($m->status === 'pending')
                            <span class="badge badge-warning">Menunggu</span>
                        @elseif($m->status === 'approved')
                            <span class="badge badge-success">Disetujui</span>
                        @else
                            <span class="badge badge-danger">Ditolak</span>
                        @endif
                    </td>
                    <td>{{ $m->created_at->format('d M Y H:i') }}</td>
                    <td>
                        <a href="{{ route('admin.qris.show', $m) }}" class="btn btn-sm btn-info"><i class="fas fa-eye"></i> Detail</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $merchants->appends(request()->query())->links() }}</div>
</div>
@endsection
