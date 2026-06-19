@extends('admin.layouts.app')
@section('title', 'Notifikasi')
@section('breadcrumb')
<li class="breadcrumb-item active">Notifikasi</li>
@endsection

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    .select2-container--bootstrap-5 .select2-selection { min-height: 38px; }
</style>
@endpush

@section('content')
<div class="row">
    {{-- Send Notification Form --}}
    <div class="col-md-5">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-paper-plane mr-1"></i> Kirim Notifikasi</h3>
            </div>
            <form action="{{ route('admin.notifications.send') }}" method="POST" id="notif-form">
                @csrf
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger py-2">
                            <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="form-group">
                        <label>Target <span class="text-danger">*</span></label>
                        <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                            <label class="btn btn-outline-primary active">
                                <input type="radio" name="target" value="all" checked onchange="toggleTarget()"> <i class="fas fa-users mr-1"></i> Semua ({{ $totalUsers }})
                            </label>
                            <label class="btn btn-outline-primary">
                                <input type="radio" name="target" value="single" onchange="toggleTarget()"> <i class="fas fa-user mr-1"></i> Satu Pengguna
                            </label>
                        </div>
                    </div>

                    <div class="form-group" id="user-select-group" style="display: none;">
                        <label>Pilih Pengguna <span class="text-danger">*</span></label>
                        <select name="user_id" id="user-select" class="form-control">
                            <option value="">-- Pilih Pengguna --</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->phone }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Judul <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title') }}" required placeholder="Contoh: Promo Spesial!">
                    </div>

                    <div class="form-group">
                        <label>Pesan <span class="text-danger">*</span></label>
                        <textarea name="message" class="form-control" rows="4" required placeholder="Isi pesan notifikasi...">{{ old('message') }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Icon</label>
                                <select name="icon" class="form-control">
                                    <option value="">Default</option>
                                    <option value="promo">Promo</option>
                                    <option value="info">Info</option>
                                    <option value="payment">Pembayaran</option>
                                    <option value="transfer">Transfer</option>
                                    <option value="topup">Top Up</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Warna</label>
                                <input type="color" name="color" class="form-control" value="#1E88E5" style="height: 38px;">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-block" onclick="return confirm('Kirim notifikasi?')">
                        <i class="fas fa-paper-plane mr-1"></i> Kirim Notifikasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Notification History --}}
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history mr-1"></i> Riwayat Notifikasi</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Pengguna</th>
                                <th>Judul</th>
                                <th>Pesan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($notifications as $notif)
                            <tr>
                                <td class="text-nowrap"><small>{{ $notif->created_at->format('d/m/Y H:i') }}</small></td>
                                <td><small>{{ $notif->user->name ?? '-' }}</small></td>
                                <td><strong>{{ Str::limit($notif->title, 30) }}</strong></td>
                                <td><small>{{ Str::limit($notif->message, 40) }}</small></td>
                                <td>
                                    @if($notif->is_read)
                                        <span class="badge badge-secondary">Dibaca</span>
                                    @else
                                        <span class="badge badge-info">Belum dibaca</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada notifikasi</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function() {
    $('#user-select').select2({
        theme: 'bootstrap-5',
        placeholder: '-- Cari pengguna --',
        allowClear: true
    });
});

function toggleTarget() {
    var target = document.querySelector('input[name="target"]:checked').value;
    var el = document.getElementById('user-select-group');
    el.style.display = target === 'single' ? 'block' : 'none';
}
</script>
@endpush
