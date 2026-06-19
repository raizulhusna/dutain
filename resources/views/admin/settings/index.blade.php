@extends('admin.layouts.app')
@section('title', 'Pengaturan')
@section('breadcrumb')
<li class="breadcrumb-item active">Pengaturan</li>
@endsection

@section('content')
<style>
    .st-tabs { display:flex; gap:0; min-height:500px; }
    .st-sidebar { width:200px; background:#fff; border:1px solid #e5e7eb; border-radius:8px 0 0 8px; flex-shrink:0; }
    .st-sidebar a { display:block; padding:12px 16px; font-size:13px; font-weight:500; color:#4b5563; text-decoration:none; border-bottom:1px solid #f3f4f6; transition:all .15s; }
    .st-sidebar a:hover { background:#f9fafb; color:#111827; }
    .st-sidebar a.active { background:#eef2ff; color:#2962ff; font-weight:700; border-left:3px solid #2962ff; }
    .st-sidebar a:first-child { border-radius:8px 0 0 0; }
    .st-sidebar a:last-child { border-bottom:none; border-radius:0 0 0 8px; }
    .st-content { flex:1; background:#fff; border:1px solid #e5e7eb; border-left:none; border-radius:0 8px 8px 0; padding:24px; }
    .st-content .tab-pane { display:none; }
    .st-content .tab-pane.active { display:block; }
    .st-section-title { font-size:16px; font-weight:700; color:#111827; margin-bottom:16px; }
    .st-field { margin-bottom:16px; }
    .st-field label { font-size:12px; font-weight:600; color:#374151; margin-bottom:4px; display:block; }
    .st-field small { font-size:11px; color:#9ca3af; margin-top:2px; display:block; }
    .st-field input, .st-field select { font-size:13px; }
</style>

<div class="st-tabs">
    <div class="st-sidebar">
        <a href="#" data-tab="general" class="active"><i class="fas fa-cog me-2"></i>General</a>
        <a href="#" data-tab="biaya"><i class="fas fa-coins me-2"></i>Biaya Admin</a>
        <a href="#" data-tab="apikey"><i class="fas fa-key me-2"></i>API Key</a>
        <a href="#" data-tab="admin"><i class="fas fa-user-shield me-2"></i>Admin</a>
        <a href="#" data-tab="system"><i class="fas fa-server me-2"></i>Sistem</a>
    </div>
    <div class="st-content">
        {{-- ═══ GENERAL ═══ --}}
        <div class="tab-pane active" id="tab-general">
            <div class="st-section-title">Pengaturan Umum</div>
            <form action="{{ route('admin.settings.update') }}" method="POST">
                @csrf @method('PUT')
                <div class="row">
                    <div class="col-md-6 st-field">
                        <label>Nama Aplikasi</label>
                        <input type="text" name="app_name" class="form-control form-control-sm" value="{{ $settings['app_name'] ?? 'Modipay' }}">
                    </div>
                    <div class="col-md-6 st-field">
                        <label>Versi</label>
                        <input type="text" name="app_version" class="form-control form-control-sm" value="{{ $settings['app_version'] ?? '1.0.0' }}">
                    </div>
                </div>
                <div class="st-field">
                    <div class="form-check form-switch">
                        <input type="hidden" name="maintenance_mode" value="0">
                        <input type="checkbox" class="form-check-input" id="maintenance_mode" name="maintenance_mode" value="1"
                            {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' }}>
                        <label class="form-check-label" for="maintenance_mode">Mode Maintenance</label>
                    </div>
                    <small>Jika aktif, pengguna tidak bisa melakukan transaksi.</small>
                </div>
                <div class="st-field">
                    <label>Provider PPOB Aktif</label>
                    <select name="ppob_active_provider" class="form-select form-select-sm" style="width:200px;">
                        <option value="digiflazz" {{ ($settings['ppob_active_provider'] ?? 'digiflazz') === 'digiflazz' ? 'selected' : '' }}>Digiflazz</option>
                        <option value="loketbayar" {{ ($settings['ppob_active_provider'] ?? '') === 'loketbayar' ? 'selected' : '' }}>Loket Bayar</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
            </form>
        </div>

        {{-- ═══ BIAYA ADMIN ═══ --}}
        <div class="tab-pane" id="tab-biaya">
            <div class="st-section-title">Pengaturan Biaya</div>
            <form action="{{ route('admin.settings.update') }}" method="POST">
                @csrf @method('PUT')
                <input type="hidden" name="app_name" value="{{ $settings['app_name'] ?? 'Modipay' }}">
                <div class="row">
                    <div class="col-md-4 st-field">
                        <label>Min Top-up (Rp)</label>
                        <input type="number" name="min_topup" class="form-control form-control-sm" value="{{ $settings['min_topup'] ?? 10000 }}">
                    </div>
                    <div class="col-md-4 st-field">
                        <label>Min Transfer (Rp)</label>
                        <input type="number" name="min_transfer" class="form-control form-control-sm" value="{{ $settings['min_transfer'] ?? 1000 }}">
                    </div>
                    <div class="col-md-4 st-field">
                        <label>Fee Transfer P2P (Rp)</label>
                        <input type="number" name="transfer_fee" class="form-control form-control-sm" value="{{ $settings['transfer_fee'] ?? 0 }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 st-field">
                        <label>Fee Transfer Bank (Rp)</label>
                        <input type="number" name="bank_transfer_fee" class="form-control form-control-sm" value="{{ $settings['bank_transfer_fee'] ?? 3300 }}">
                        <small>Biaya admin transfer bank per transaksi.</small>
                    </div>
                    <div class="col-md-4 st-field">
                        <label>Biaya Layanan Bayar Tagihan (Rp)</label>
                        <input type="number" name="limit_service_fee" class="form-control form-control-sm" value="{{ $settings['limit_service_fee'] ?? 0 }}">
                        <small>Biaya tambahan saat merchant bayar tagihan limit.</small>
                    </div>
                </div>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
            </form>
        </div>

        {{-- ═══ API KEY ═══ --}}
        <div class="tab-pane" id="tab-apikey">
            <div class="st-section-title">API Key & Provider</div>
            <div class="row">
                <div class="col-md-6">
                    <div class="card border mb-3">
                        <div class="card-header py-2" style="background:#f9fafb;"><strong style="font-size:12px;">Digiflazz</strong></div>
                        <div class="card-body py-2">
                            <div class="st-field"><label>Username</label><input type="text" class="form-control form-control-sm" value="{{ env('DIGIFLAZZ_USERNAME') }}" readonly></div>
                            <div class="st-field"><label>API Key</label><input type="password" class="form-control form-control-sm" value="••••••••" readonly></div>
                            <div class="st-field"><label>Mode</label><span class="badge {{ env('DIGIFLAZZ_TESTING') === 'true' ? 'bg-warning' : 'bg-success' }}">{{ env('DIGIFLAZZ_TESTING') === 'true' ? 'Testing' : 'Production' }}</span></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border mb-3">
                        <div class="card-header py-2" style="background:#f9fafb;"><strong style="font-size:12px;">Loket Bayar</strong></div>
                        <div class="card-body py-2">
                            <div class="st-field"><label>Username</label><input type="text" class="form-control form-control-sm" value="{{ env('LOKETBAYAR_USERNAME') }}" readonly></div>
                            <div class="st-field"><label>Base URL</label><input type="text" class="form-control form-control-sm" value="{{ env('LOKETBAYAR_BASE_URL') }}" readonly></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border mb-3">
                        <div class="card-header py-2" style="background:#f9fafb;"><strong style="font-size:12px;">OnixPayz</strong></div>
                        <div class="card-body py-2">
                            <div class="st-field"><label>Base URL</label><input type="text" class="form-control form-control-sm" value="{{ env('ONIXPAYZ_BASE_URL', 'https://onixpayz.com/api/v1') }}" readonly></div>
                            <div class="st-field"><label>Webhook Secret</label><input type="password" class="form-control form-control-sm" value="••••••••" readonly></div>
                        </div>
                    </div>
                </div>
            </div>
            <p class="text-muted" style="font-size:11px;"><i class="fas fa-info-circle me-1"></i> API key dikelola melalui file .env di server. Hubungi developer untuk mengubah.</p>
        </div>

        {{-- ═══ ADMIN ═══ --}}
        <div class="tab-pane" id="tab-admin">
            <div class="st-section-title">Manajemen Admin</div>
            <table class="table table-sm table-bordered" style="font-size:12px;">
                <thead style="background:#f9fafb;"><tr><th>Nama</th><th>Email</th><th>Aksi</th></tr></thead>
                <tbody>
                    @foreach($adminUsers as $admin)
                    <tr>
                        <td>{{ $admin->name }}</td>
                        <td>{{ $admin->email }}</td>
                        <td>
                            @if($admin->id !== auth()->id())
                            <form action="{{ route('admin.settings.remove-admin', $admin) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Hapus admin {{ $admin->name }}?')"><i class="fas fa-trash"></i></button>
                            </form>
                            @else
                            <span class="badge bg-primary">Anda</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <form action="{{ route('admin.settings.create-admin') }}" method="POST" class="d-flex align-items-center gap-2 mt-2">
                @csrf
                <input type="number" name="user_id" class="form-control form-control-sm" placeholder="User ID" required style="width:100px;">
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i> Tambah</button>
            </form>
        </div>

        {{-- ═══ SISTEM ═══ --}}
        <div class="tab-pane" id="tab-system">
            <div class="st-section-title">Info Sistem</div>
            <table class="table table-sm table-borderless" style="font-size:12px;">
                <tr><td style="width:120px; color:#6b7280;">PHP</td><td style="font-weight:600;">{{ PHP_VERSION }}</td></tr>
                <tr><td style="color:#6b7280;">Laravel</td><td style="font-weight:600;">{{ app()->version() }}</td></tr>
                <tr><td style="color:#6b7280;">Server</td><td style="font-weight:600;">{{ request()->server('SERVER_SOFTWARE', 'N/A') }}</td></tr>
                <tr><td style="color:#6b7280;">Database</td><td style="font-weight:600;">{{ config('database.default') }}</td></tr>
                <tr><td style="color:#6b7280;">Cache</td><td style="font-weight:600;">{{ config('cache.default') }}</td></tr>
                <tr><td style="color:#6b7280;">Queue</td><td style="font-weight:600;">{{ config('queue.default') }}</td></tr>
            </table>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.st-sidebar a').forEach(link => {
    link.addEventListener('click', e => {
        e.preventDefault();
        document.querySelectorAll('.st-sidebar a').forEach(l => l.classList.remove('active'));
        document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
        link.classList.add('active');
        document.getElementById('tab-' + link.dataset.tab).classList.add('active');
    });
});
</script>
@endsection
