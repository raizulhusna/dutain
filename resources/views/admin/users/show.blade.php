@extends('admin.layouts.app')
@section('title', 'Detail Pengguna — ' . $user->name)
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}" wire:navigate>Pengguna</a></li>
<li class="breadcrumb-item active">{{ $user->name }}</li>
@endsection

@section('content')
@php
    $level    = $user->level ?? 'bronze';
    $net      = $totalIncome - $totalExpense;
    $initials = strtoupper(substr($user->name, 0, 2));
    $levelColors = [
        'bronze'   => ['bg' => '#92400e', 'text' => '#fef3c7'],
        'silver'   => ['bg' => '#374151', 'text' => '#f9fafb'],
        'gold'     => ['bg' => '#b45309', 'text' => '#fef9c3'],
        'platinum' => ['bg' => '#1e3a5f', 'text' => '#dbeafe'],
    ];
    $lc = $levelColors[$level] ?? $levelColors['bronze'];

    $initialTab = 'info';
    if (session('error')) $initialTab = 'keuangan';
    if ($errors->any())   $initialTab = 'edit';
@endphp

<style>
[x-cloak] { display: none !important; }

/* ── Layout ── */
.udt-wrap { display: flex; gap: 20px; align-items: flex-start; }

/* ── Left Sidebar ── */
.udt-sidebar {
    width: 256px;
    flex-shrink: 0;
    position: sticky;
    top: calc(60px + 1.5rem);
}

/* Profile card */
.udt-profile {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px 18px 16px;
    margin-bottom: 10px;
    text-align: center;
}
.udt-avatar {
    width: 72px; height: 72px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px; font-weight: 700;
    margin: 0 auto 12px; overflow: hidden;
}
.udt-avatar img { width: 100%; height: 100%; object-fit: cover; }
.udt-p-name { font-size: 14px; font-weight: 700; color: #111827; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.udt-p-email { font-size: 11px; color: #6b7280; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: 10px; }
.udt-p-badges { display: flex; gap: 5px; justify-content: center; flex-wrap: wrap; margin-bottom: 14px; }
.udt-mini-grid {
    display: grid; grid-template-columns: 1fr 1fr; gap: 7px;
    padding-top: 14px; border-top: 1px solid #f3f4f6;
}
.udt-mini-cell { background: #f9fafb; border-radius: 8px; padding: 8px 6px; text-align: center; }
.udt-mini-val { font-size: 12px; font-weight: 700; color: #111827; line-height: 1.2; }
.udt-mini-lbl { font-size: 9.5px; color: #9ca3af; margin-top: 2px; }

/* Vertical nav */
.udt-nav {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    margin-bottom: 10px;
}
.udt-nav-btn {
    display: flex; align-items: center; gap: 10px;
    width: 100%; text-align: left;
    padding: 11px 15px;
    font-size: 13px; font-weight: 500; color: #4b5563;
    background: none; border: none; cursor: pointer;
    border-left: 3px solid transparent;
    transition: background .12s, color .12s, border-color .12s;
}
.udt-nav-btn + .udt-nav-btn { border-top: 1px solid #f3f4f6; }
.udt-nav-btn:hover { background: #f9fafb; color: #111827; }
.udt-nav-btn.is-active {
    background: #eff6ff; color: #1d4ed8; font-weight: 600;
    border-left-color: #2563eb;
}
.udt-nav-btn i { width: 16px; text-align: center; font-size: 12px; flex-shrink: 0; }
.udt-nav-badge {
    margin-left: auto;
    background: #f3f4f6; color: #6b7280;
    border-radius: 10px; padding: 1px 7px; font-size: 10px;
}

/* Actions */
.udt-actions { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 12px; display: flex; flex-direction: column; gap: 7px; }

/* ── Right Content ── */
.udt-content { flex: 1; min-width: 0; }

/* Stats */
.udt-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }
.udt-stat-card {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px;
    padding: 13px 14px; display: flex; align-items: center; gap: 11px;
}
.udt-stat-icon { width: 36px; height: 36px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0; }
.udt-stat-val { font-size: 13px; font-weight: 700; color: #111827; line-height: 1.2; }
.udt-stat-lbl { font-size: 10px; color: #9ca3af; margin-top: 2px; }

/* Cards */
.udt-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; margin-bottom: 14px; }
.udt-card-hdr {
    padding: 14px 18px; border-bottom: 1px solid #f3f4f6;
    display: flex; align-items: center; justify-content: space-between;
}
.udt-card-title { font-size: 13px; font-weight: 700; color: #111827; }
.udt-card-sub   { font-size: 11px; color: #9ca3af; margin-top: 1px; }

/* Info rows */
.udt-section-hdr {
    font-size: 10px; font-weight: 700; color: #9ca3af;
    text-transform: uppercase; letter-spacing: .08em;
    padding: 12px 18px 6px;
}
.udt-row {
    display: flex; justify-content: space-between; align-items: center;
    padding: 9px 18px; border-top: 1px solid #f3f4f6; font-size: 12px;
}
.udt-row-lbl { color: #6b7280; }
.udt-row-val { font-weight: 600; color: #111827; }

/* Badges */
.udt-badge {
    display: inline-block; padding: 2px 8px; border-radius: 4px;
    font-size: 10.5px; font-weight: 600;
    background: #f3f4f6; color: #374151; border: 1px solid #e5e7eb;
}
.udt-badge-green { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
.udt-badge-red   { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
.udt-level-badge {
    display: inline-flex; align-items: center;
    padding: 2px 10px; border-radius: 20px;
    font-size: 10.5px; font-weight: 700;
}

/* Form */
.udt-form label { font-size: 11.5px; font-weight: 600; color: #374151; margin-bottom: 4px; display: block; }
.udt-form .form-control,
.udt-form .form-select { font-size: 12.5px; border-color: #d1d5db; border-radius: 6px; padding: 7px 10px; }
.udt-form .form-control:focus,
.udt-form .form-select:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
.udt-form .form-control[readonly] { background: #f9fafb; color: #6b7280; }

/* Buttons */
.udt-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 16px; border-radius: 7px;
    font-size: 12.5px; font-weight: 600;
    cursor: pointer; transition: all .15s; border: none; text-decoration: none;
}
.udt-btn-dark  { background: #111827; color: #fff; }
.udt-btn-dark:hover  { background: #1f2937; color: #fff; }
.udt-btn-ghost { background: #f3f4f6; color: #374151; }
.udt-btn-ghost:hover { background: #e5e7eb; color: #111827; }
.udt-btn-green { background: #16a34a; color: #fff; }
.udt-btn-green:hover { background: #15803d; color: #fff; }
.udt-btn-red   { background: #dc2626; color: #fff; }
.udt-btn-red:hover   { background: #b91c1c; color: #fff; }

/* Table */
.udt-table { font-size: 11.5px; }
.udt-table thead th {
    font-size: 10.5px; font-weight: 700; color: #6b7280;
    text-transform: uppercase; letter-spacing: .05em;
    padding: 8px 14px; border-bottom: 2px solid #f3f4f6;
    background: #f9fafb; border-top: none; white-space: nowrap;
}
.udt-table tbody td { padding: 9px 14px; border-color: #f3f4f6; vertical-align: middle; }
.udt-table tbody tr:last-child td { border-bottom: none; }
.udt-table tbody tr:hover td { background: #f9fafb; }
#tx-table_wrapper { padding: 12px 16px; }
#tx-table_wrapper .dataTables_filter input { font-size: 12px; border: 1px solid #d1d5db; border-radius: 6px; padding: 5px 10px; }
#tx-table_wrapper .dataTables_filter input:focus { border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,.1); outline: none; }
#tx-table_wrapper .dataTables_length select { font-size: 12px; border: 1px solid #d1d5db; border-radius: 6px; padding: 4px 8px; }
#tx-table_wrapper .dataTables_info, #tx-table_wrapper .dataTables_length { font-size: 11.5px; color: #9ca3af; }
#tx-table_wrapper .paginate_button { font-size: 12px !important; }

/* Responsive */
@media (max-width: 991px) { .udt-stats { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 767px) {
    .udt-wrap { flex-direction: column; }
    .udt-sidebar { width: 100%; position: static; }
    .udt-nav { display: flex; overflow-x: auto; border-radius: 10px; }
    .udt-nav-btn { border-left: none !important; border-bottom: 3px solid transparent; flex-shrink: 0; }
    .udt-nav-btn.is-active { border-bottom-color: #2563eb; background: #eff6ff; }
    .udt-nav-btn + .udt-nav-btn { border-top: none; border-left: 1px solid #f3f4f6 !important; }
    .udt-mini-grid { grid-template-columns: repeat(4, 1fr); }
}
</style>

<div x-data="{ tab: '{{ $initialTab }}', txReady: false }" class="udt-wrap">

    {{-- ════════════════════════════
         LEFT SIDEBAR
    ════════════════════════════ --}}
    <div class="udt-sidebar">

        {{-- Profile Card --}}
        <div class="udt-profile">
            <div class="udt-avatar" style="background:{{ $lc['bg'] }}; color:{{ $lc['text'] }};">
                @if($user->avatar)
                    <img src="{{ asset('storage/' . $user->avatar) }}" alt="">
                @else
                    {{ $initials }}
                @endif
            </div>
            <div class="udt-p-name">{{ $user->name }}</div>
            <div class="udt-p-email">{{ $user->email }}</div>
            <div class="udt-p-badges">
                <span class="udt-level-badge" style="background:{{ $lc['bg'] }}; color:{{ $lc['text'] }};">{{ ucfirst($level) }}</span>
                @if($user->kyc_verified)
                    <span class="udt-badge udt-badge-green"><i class="fas fa-check-circle me-1" style="font-size:9px;"></i>KYC</span>
                @else
                    <span class="udt-badge" style="color:#9ca3af;"><i class="fas fa-clock me-1" style="font-size:9px;"></i>KYC Pending</span>
                @endif
            </div>
            <div class="udt-mini-grid">
                <div class="udt-mini-cell">
                    <div class="udt-mini-val" style="color:#2563eb;">{{ number_format(($user->balance ?? 0) / 1000) }}K</div>
                    <div class="udt-mini-lbl">Saldo</div>
                </div>
                <div class="udt-mini-cell">
                    <div class="udt-mini-val">{{ number_format($user->coins ?? 0) }}</div>
                    <div class="udt-mini-lbl">Coins</div>
                </div>
                <div class="udt-mini-cell">
                    <div class="udt-mini-val">{{ $transactionCount }}</div>
                    <div class="udt-mini-lbl">Transaksi</div>
                </div>
                <div class="udt-mini-cell">
                    <div class="udt-mini-val" style="font-family:monospace; font-size:11px;">#{{ $user->id }}</div>
                    <div class="udt-mini-lbl">User ID</div>
                </div>
            </div>
        </div>

        {{-- Vertical Nav --}}
        <div class="udt-nav">
            <button type="button" class="udt-nav-btn" :class="{ 'is-active': tab === 'info' }" @click="tab = 'info'">
                <i class="fas fa-id-card"></i> Informasi
            </button>
            <button type="button" class="udt-nav-btn" :class="{ 'is-active': tab === 'edit' }" @click="tab = 'edit'">
                <i class="fas fa-pencil-alt"></i> Edit Data
            </button>
            <button type="button" class="udt-nav-btn" :class="{ 'is-active': tab === 'keuangan' }" @click="tab = 'keuangan'">
                <i class="fas fa-wallet"></i> Keuangan
            </button>
            <button type="button" class="udt-nav-btn" :class="{ 'is-active': tab === 'transaksi' }"
                    @click="tab = 'transaksi'; $nextTick(() => { if (!txReady) { initTxTable(); txReady = true; } })">
                <i class="fas fa-receipt"></i> Transaksi
                @if($transactionCount > 0)
                    <span class="udt-nav-badge">{{ $transactionCount }}</span>
                @endif
            </button>
        </div>

        {{-- Action Buttons --}}
        <div class="udt-actions">
            <a href="{{ route('admin.users.index') }}" wire:navigate
               class="udt-btn udt-btn-ghost" style="justify-content:center; width:100%; font-size:12px;">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar
            </a>
            <button type="button" class="udt-btn udt-btn-dark" style="justify-content:center; width:100%; font-size:12px;"
                    @click="tab = 'keuangan'">
                <i class="fas fa-wallet"></i> Atur Saldo
            </button>
        </div>

    </div>

    {{-- ════════════════════════════
         RIGHT CONTENT
    ════════════════════════════ --}}
    <div class="udt-content">

        {{-- Stats Row --}}
        <div class="udt-stats">
            <div class="udt-stat-card">
                <div class="udt-stat-icon" style="background:#f3f4f6;"><i class="fas fa-receipt" style="color:#6b7280;"></i></div>
                <div>
                    <div class="udt-stat-val">{{ number_format($transactionCount) }}</div>
                    <div class="udt-stat-lbl">Transaksi</div>
                </div>
            </div>
            <div class="udt-stat-card">
                <div class="udt-stat-icon" style="background:#f0fdf4;"><i class="fas fa-arrow-down" style="color:#16a34a;"></i></div>
                <div>
                    <div class="udt-stat-val" style="font-size:11.5px;">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
                    <div class="udt-stat-lbl">Total Masuk</div>
                </div>
            </div>
            <div class="udt-stat-card">
                <div class="udt-stat-icon" style="background:#fef2f2;"><i class="fas fa-arrow-up" style="color:#dc2626;"></i></div>
                <div>
                    <div class="udt-stat-val" style="font-size:11.5px;">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
                    <div class="udt-stat-lbl">Total Keluar</div>
                </div>
            </div>
            <div class="udt-stat-card">
                <div class="udt-stat-icon" style="background:#eff6ff;"><i class="fas fa-wallet" style="color:#2563eb;"></i></div>
                <div>
                    <div class="udt-stat-val" style="font-size:11.5px;">Rp {{ number_format($user->balance ?? 0, 0, ',', '.') }}</div>
                    <div class="udt-stat-lbl">Saldo Aktif</div>
                </div>
            </div>
        </div>

        {{-- ════ TAB: INFORMASI ════ --}}
        <div x-show="tab === 'info'" x-cloak>
            <div class="udt-card">
                <div class="udt-card-hdr">
                    <div>
                        <div class="udt-card-title">Informasi Akun</div>
                        <div class="udt-card-sub">Detail profil pengguna</div>
                    </div>
                    <button type="button" class="udt-btn udt-btn-dark"
                            style="font-size:11.5px; padding:5px 12px;" @click="tab='edit'">
                        <i class="fas fa-pencil-alt"></i> Edit
                    </button>
                </div>

                <div class="udt-section-hdr">Identitas</div>
                <div class="udt-row"><span class="udt-row-lbl">ID Pengguna</span><span class="udt-row-val" style="font-family:monospace;">#{{ $user->id }}</span></div>
                <div class="udt-row"><span class="udt-row-lbl">Nama Lengkap</span><span class="udt-row-val">{{ $user->name }}</span></div>
                <div class="udt-row"><span class="udt-row-lbl">Email</span><span class="udt-row-val">{{ $user->email }}</span></div>
                <div class="udt-row"><span class="udt-row-lbl">No. Telepon</span><span class="udt-row-val">{{ $user->phone ?? '—' }}</span></div>
                <div class="udt-row">
                    <span class="udt-row-lbl">Level</span>
                    <span class="udt-row-val">
                        <span class="udt-level-badge" style="background:{{ $lc['bg'] }}; color:{{ $lc['text'] }};">{{ ucfirst($level) }}</span>
                    </span>
                </div>
                <div class="udt-row">
                    <span class="udt-row-lbl">Status KYC</span>
                    <span class="udt-row-val">
                        @if($user->kyc_verified)
                            <span class="udt-badge udt-badge-green"><i class="fas fa-check-circle me-1" style="font-size:9px;"></i>Terverifikasi</span>
                        @else
                            <span class="udt-badge">Belum Verifikasi</span>
                        @endif
                    </span>
                </div>
                <div class="udt-row"><span class="udt-row-lbl">Bergabung</span><span class="udt-row-val">{{ $user->created_at->format('d M Y, H:i') }}</span></div>
                <div class="udt-row"><span class="udt-row-lbl">Update Terakhir</span><span class="udt-row-val">{{ optional($user->updated_at)->diffForHumans() }}</span></div>

                @php
                    $deviceId       = $user->device_id;
                    $deviceName     = $user->device_name;
                    $devicePlatform = $user->device_platform;
                    $deviceVersion  = $user->device_app_version;
                    $lastLoginAt    = $user->last_login_at;
                    $lastLoginIp    = $user->last_login_ip;

                    $platformLower  = strtolower((string) $devicePlatform);
                    $platformIcon   = 'fa-mobile-alt';
                    $platformLabel  = $devicePlatform ? ucfirst($devicePlatform) : '—';
                    if (str_contains($platformLower, 'android')) {
                        $platformIcon  = 'fa-android';
                        $platformLabel = 'Android';
                    } elseif (str_contains($platformLower, 'ios')) {
                        $platformIcon  = 'fa-apple';
                        $platformLabel = 'iOS';
                    } elseif (str_contains($platformLower, 'web')) {
                        $platformIcon  = 'fa-globe';
                        $platformLabel = 'Web';
                    }
                @endphp

                <div class="udt-section-hdr">Perangkat & Sesi</div>
                @if($deviceId)
                    <div class="udt-row">
                        <span class="udt-row-lbl">Perangkat</span>
                        <span class="udt-row-val">
                            <i class="fab {{ $platformIcon }} me-1" style="color:#6b7280;"></i>
                            {{ $deviceName ?: 'Tidak diketahui' }}
                        </span>
                    </div>
                    <div class="udt-row">
                        <span class="udt-row-lbl">Platform</span>
                        <span class="udt-row-val">{{ $platformLabel }}</span>
                    </div>
                    <div class="udt-row">
                        <span class="udt-row-lbl">Versi Aplikasi</span>
                        <span class="udt-row-val">{{ $deviceVersion ?: '—' }}</span>
                    </div>
                    <div class="udt-row">
                        <span class="udt-row-lbl">Device ID</span>
                        <span class="udt-row-val" style="font-family:monospace; font-size:11px; color:#6b7280;">
                            <span title="{{ $deviceId }}">
                                {{ \Illuminate\Support\Str::limit($deviceId, 32, '…') }}
                            </span>
                        </span>
                    </div>
                    <div class="udt-row">
                        <span class="udt-row-lbl">Login Terakhir</span>
                        <span class="udt-row-val">
                            @if($lastLoginAt)
                                {{ \Carbon\Carbon::parse($lastLoginAt)->format('d M Y, H:i') }}
                                <span style="color:#9ca3af; font-weight:400; font-size:11px;">
                                    ({{ \Carbon\Carbon::parse($lastLoginAt)->diffForHumans() }})
                                </span>
                            @else
                                <span style="color:#9ca3af;">—</span>
                            @endif
                        </span>
                    </div>
                    <div class="udt-row">
                        <span class="udt-row-lbl">IP Login Terakhir</span>
                        <span class="udt-row-val" style="font-family:monospace; font-size:11px;">
                            {{ $lastLoginIp ?: '—' }}
                        </span>
                    </div>
                @else
                    <div class="udt-row">
                        <span class="udt-row-lbl">Status</span>
                        <span class="udt-row-val">
                            <span class="udt-badge"><i class="fas fa-mobile-alt me-1" style="font-size:9px;"></i>Belum login dari aplikasi</span>
                        </span>
                    </div>
                @endif

                <div class="udt-section-hdr">Fitur & Akses</div>
                <div class="udt-row">
                    <span class="udt-row-lbl">Verifikasi Kredit</span>
                    <span class="udt-row-val">
                        @if($user->kredit_verified)
                            <span class="udt-badge udt-badge-green"><i class="fas fa-check-circle me-1" style="font-size:9px;"></i>Aktif</span>
                        @else
                            <span class="udt-badge">Nonaktif</span>
                        @endif
                    </span>
                </div>
                <div class="udt-row">
                    <span class="udt-row-lbl">Limit Kredit</span>
                    <span class="udt-row-val">
                        @if($user->kredit_limit)
                            Rp {{ number_format($user->kredit_limit, 0, ',', '.') }}
                        @else
                            <span style="color:#9ca3af;">—</span>
                        @endif
                    </span>
                </div>
                <div class="udt-row">
                    <span class="udt-row-lbl">Verifikasi Transfer</span>
                    <span class="udt-row-val">
                        @if($user->transfer_verified)
                            <span class="udt-badge udt-badge-green"><i class="fas fa-check-circle me-1" style="font-size:9px;"></i>Aktif</span>
                        @else
                            <span class="udt-badge">Nonaktif</span>
                        @endif
                    </span>
                </div>
                <div class="udt-row">
                    <span class="udt-row-lbl">QRIS Merchant</span>
                    <span class="udt-row-val">
                        @if($user->qris_merchant_active)
                            <span class="udt-badge udt-badge-green">Aktif</span>
                        @else
                            <span class="udt-badge">Tidak Aktif</span>
                        @endif
                    </span>
                </div>
                <div class="udt-row"><span class="udt-row-lbl">Status Akun</span><span class="udt-row-val"><span class="udt-badge udt-badge-green">Aktif</span></span></div>
            </div>
        </div>

        {{-- ════ TAB: EDIT DATA ════ --}}
        <div x-show="tab === 'edit'" x-cloak>
            <div class="udt-card">
                <div class="udt-card-hdr">
                    <div>
                        <div class="udt-card-title">Edit Pengguna</div>
                        <div class="udt-card-sub">Ubah data dan konfigurasi akun</div>
                    </div>
                    <span style="font-size:11px; color:#9ca3af; font-family:monospace;">#{{ $user->id }}</span>
                </div>
                <form action="{{ route('admin.users.update', $user) }}" method="POST" class="udt-form" style="padding:18px 18px 20px;">
                    @csrf @method('PUT')

                    <div style="font-size:10px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:.08em; margin-bottom:12px;">Data Pribadi</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label>Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}">
                            @error('name')<div style="font-size:10.5px;color:#dc2626;margin-top:3px;">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}">
                            @error('email')<div style="font-size:10.5px;color:#dc2626;margin-top:3px;">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label>No. Telepon</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="col-md-6">
                            <label>Level</label>
                            <select name="level" class="form-select">
                                @foreach(['bronze','silver','gold','platinum','special'] as $lvl)
                                    <option value="{{ $lvl }}" {{ ($user->level ?? 'bronze') === $lvl ? 'selected' : '' }}>{{ ucfirst($lvl) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Saldo (Rp)</label>
                            <input type="number" name="balance" class="form-control" value="{{ old('balance', $user->balance ?? 0) }}" step="0.01">
                        </div>
                        <div class="col-md-4">
                            <label>Coins</label>
                            <input type="number" name="coins" class="form-control" value="{{ old('coins', $user->coins ?? 0) }}">
                        </div>
                        <div class="col-md-4">
                            <label>Total Top-up</label>
                            <input type="text" class="form-control" value="Rp {{ number_format($user->total_topup ?? 0, 0, ',', '.') }}" readonly>
                        </div>
                    </div>

                    <div style="font-size:10px; font-weight:700; color:#9ca3af; text-transform:uppercase; letter-spacing:.08em; margin:18px 0 12px; padding-top:16px; border-top:1px solid #f3f4f6;">
                        Fitur & Akses
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label>Limit Kredit (Rp)</label>
                            <input type="number" name="kredit_limit" min="0" step="0.01" class="form-control"
                                   placeholder="0" value="{{ old('kredit_limit', $user->kredit_limit ?? '') }}">
                        </div>
                        <div class="col-md-4">
                            <label>Verifikasi Kredit</label>
                            <div style="margin-top:6px;">
                                <label style="display:inline-flex; align-items:center; gap:6px; font-size:12.5px; font-weight:500; cursor:pointer; padding:7px 12px; border-radius:6px; border:1px solid #d1d5db; width:100%; justify-content:center;"
                                       :style="kreditVerified ? 'background:#f0fdf4; border-color:#86efac; color:#16a34a;' : 'background:#f9fafb; color:#6b7280;'"
                                       x-data="{ kreditVerified: {{ $user->kredit_verified ? 'true' : 'false' }} }"
                                       @click="kreditVerified = !kreditVerified">
                                    <input type="hidden" name="kredit_verified" :value="kreditVerified ? '1' : '0'">
                                    <i class="fas" :class="kreditVerified ? 'fa-check-circle' : 'fa-times-circle'" style="font-size:13px;"></i>
                                    <span x-text="kreditVerified ? 'Aktif' : 'Nonaktif'"></span>
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label>Verifikasi Transfer</label>
                            <div style="margin-top:6px;">
                                <label style="display:inline-flex; align-items:center; gap:6px; font-size:12.5px; font-weight:500; cursor:pointer; padding:7px 12px; border-radius:6px; border:1px solid #d1d5db; width:100%; justify-content:center;"
                                       :style="transferVerified ? 'background:#f0fdf4; border-color:#86efac; color:#16a34a;' : 'background:#f9fafb; color:#6b7280;'"
                                       x-data="{ transferVerified: {{ $user->transfer_verified ? 'true' : 'false' }} }"
                                       @click="transferVerified = !transferVerified">
                                    <input type="hidden" name="transfer_verified" :value="transferVerified ? '1' : '0'">
                                    <i class="fas" :class="transferVerified ? 'fa-check-circle' : 'fa-times-circle'" style="font-size:13px;"></i>
                                    <span x-text="transferVerified ? 'Aktif' : 'Nonaktif'"></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; gap:8px; padding-top:14px; border-top:1px solid #f3f4f6;">
                        <button type="submit" class="udt-btn udt-btn-dark">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <button type="button" class="udt-btn udt-btn-ghost" @click="tab='info'">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ════ TAB: KEUANGAN ════ --}}
        <div x-show="tab === 'keuangan'" x-cloak>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="udt-card" style="margin-bottom:0;">
                        <div class="udt-card-hdr">
                            <div>
                                <div class="udt-card-title">Saldo & Aset</div>
                                <div class="udt-card-sub">Detail keuangan akun</div>
                            </div>
                        </div>
                        <div class="udt-row"><span class="udt-row-lbl">Saldo Utama</span><span class="udt-row-val" style="color:#2563eb; font-size:14px;">Rp {{ number_format($user->balance ?? 0, 0, ',', '.') }}</span></div>
                        <div class="udt-row"><span class="udt-row-lbl">Saldo QRIS</span><span class="udt-row-val">Rp {{ number_format($user->qris_balance ?? 0, 0, ',', '.') }}</span></div>
                        <div class="udt-row"><span class="udt-row-lbl">Coins</span><span class="udt-row-val">{{ number_format($user->coins ?? 0) }}</span></div>
                        <div class="udt-row"><span class="udt-row-lbl">Total Top-up</span><span class="udt-row-val">Rp {{ number_format($user->total_topup ?? 0, 0, ',', '.') }}</span></div>
                        <div class="udt-section-hdr">Ringkasan</div>
                        <div class="udt-row"><span class="udt-row-lbl">Total Masuk</span><span class="udt-row-val" style="color:#16a34a;">Rp {{ number_format($totalIncome, 0, ',', '.') }}</span></div>
                        <div class="udt-row"><span class="udt-row-lbl">Total Keluar</span><span class="udt-row-val" style="color:#dc2626;">Rp {{ number_format($totalExpense, 0, ',', '.') }}</span></div>
                        <div class="udt-row">
                            <span class="udt-row-lbl">Net Transaksi</span>
                            <span class="udt-row-val" style="color:{{ $net >= 0 ? '#16a34a' : '#dc2626' }};">
                                {{ $net >= 0 ? '+' : '-' }} Rp {{ number_format(abs($net), 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="udt-card" style="margin-bottom:0;">
                        <div class="udt-card-hdr">
                            <div>
                                <div class="udt-card-title">Atur Saldo</div>
                                <div class="udt-card-sub">Top up atau tarik saldo pengguna</div>
                            </div>
                        </div>
                        <form action="{{ route('admin.users.adjust-balance', $user) }}" method="POST" class="udt-form" style="padding:16px;">
                            @csrf
                            @if(session('error'))
                                <div style="font-size:11.5px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:6px; padding:8px 12px; margin-bottom:12px;">
                                    <i class="fas fa-exclamation-circle me-1"></i>{{ session('error') }}
                                </div>
                            @endif
                            <div class="mb-3">
                                <label>Nominal (Rp)</label>
                                <input type="number" name="amount" min="1" step="1" required placeholder="0"
                                       class="form-control" style="font-size:15px; padding:9px 12px;"
                                       value="{{ old('amount') }}">
                                @error('amount')<div style="font-size:10.5px;color:#dc2626;margin-top:3px;">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-4">
                                <label>Catatan <span style="color:#9ca3af; font-weight:400;">(opsional)</span></label>
                                <input type="text" name="note" maxlength="255" placeholder="Topup manual, refund, dll"
                                       class="form-control" value="{{ old('note') }}">
                            </div>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:10px;">
                                <button type="submit" name="action" value="topup"
                                        class="udt-btn udt-btn-green" style="justify-content:center;"
                                        onclick="return confirm('Tambahkan saldo ke akun ini?')">
                                    <i class="fas fa-plus"></i> Top Up
                                </button>
                                <button type="submit" name="action" value="withdraw"
                                        class="udt-btn udt-btn-red" style="justify-content:center;"
                                        onclick="return confirm('Tarik saldo dari akun ini?')">
                                    <i class="fas fa-minus"></i> Withdraw
                                </button>
                            </div>
                            <div style="font-size:10.5px; color:#9ca3af;">
                                <i class="fas fa-info-circle me-1"></i>Dicatat sebagai <code style="font-size:10px;">admin_adjustment</code>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ── Row 2: Reset PIN ── --}}
            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <div class="udt-card" style="margin-bottom:0;">
                        <div class="udt-card-hdr">
                            <div>
                                <div class="udt-card-title">Reset PIN</div>
                                <div class="udt-card-sub">Set PIN baru 4 digit untuk user</div>
                            </div>
                        </div>
                        <form action="{{ route('admin.users.reset-pin', $user) }}" method="POST" class="udt-form" style="padding:16px;">
                            @csrf
                            <div class="mb-3">
                                <label>PIN Baru (4 digit)</label>
                                <input type="text" name="pin" required maxlength="4" minlength="4" inputmode="numeric"
                                       pattern="[0-9]{4}" placeholder="0000"
                                       class="form-control" style="font-size:15px; padding:9px 12px; letter-spacing:6px; text-align:center;"
                                       autocomplete="off">
                                @error('pin')<div style="font-size:10.5px;color:#dc2626;margin-top:3px;">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="udt-btn" style="justify-content:center; width:100%; background:#1e88e5; color:#fff;"
                                    onclick="return confirm('Reset PIN user ke nilai baru? Pastikan kirim PIN ini ke user via channel aman.')">
                                <i class="fas fa-key me-1"></i> Reset PIN
                            </button>
                            <div style="font-size:10.5px; color:#9ca3af; margin-top:10px;">
                                <i class="fas fa-info-circle me-1"></i>User disarankan ganti PIN dari aplikasi setelah login.
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- ════ TAB: TRANSAKSI ════ --}}
        <div x-show="tab === 'transaksi'" x-cloak>
            <div class="udt-card">
                <div class="udt-card-hdr">
                    <div>
                        <div class="udt-card-title">Riwayat Transaksi</div>
                        <div class="udt-card-sub">Semua riwayat transaksi pengguna</div>
                    </div>
                    <span class="udt-badge">{{ $transactionCount }} total</span>
                </div>
                <div class="table-responsive">
                    <table id="tx-table" class="table mb-0 udt-table" style="width:100%;">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Kategori</th>
                                <th class="text-center">Tipe</th>
                                <th class="text-end">Jumlah</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($user->transactions as $tx)
                            @php $isIncome = $tx->type === 'income'; @endphp
                            <tr>
                                <td style="max-width:220px;">
                                    <div style="font-weight:500; color:#111827; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        {{ Str::limit($tx->name, 45) }}
                                    </div>
                                </td>
                                <td><span class="udt-badge" style="font-size:10px;">{{ $tx->category ?? '—' }}</span></td>
                                <td class="text-center">
                                    @if($isIncome)
                                        <span class="udt-badge udt-badge-green"><i class="fas fa-arrow-down me-1" style="font-size:9px;"></i>Masuk</span>
                                    @else
                                        <span class="udt-badge udt-badge-red"><i class="fas fa-arrow-up me-1" style="font-size:9px;"></i>Keluar</span>
                                    @endif
                                </td>
                                <td class="text-end" style="white-space:nowrap; font-weight:700; {{ $isIncome ? 'color:#16a34a;' : 'color:#dc2626;' }}">
                                    {{ $isIncome ? '+' : '−' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                </td>
                                <td style="white-space:nowrap; color:#9ca3af; font-size:11px;">
                                    {{ $tx->created_at->format('d M Y') }}<br>
                                    <span style="font-size:10px;">{{ $tx->created_at->format('H:i') }}</span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-5" style="color:#9ca3af; font-size:12px;">
                                    <i class="fas fa-receipt d-block mb-2" style="font-size:24px; opacity:.3;"></i>
                                    Belum ada transaksi.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>{{-- .udt-content --}}

</div>{{-- .udt-wrap --}}

@push('js')
<script>
function initTxTable() {
    if ($.fn.DataTable.isDataTable('#tx-table')) {
        $('#tx-table').DataTable().destroy();
    }
    $('#tx-table').DataTable({
        responsive: true,
        pageLength: 10,
        order: [[4, 'desc']],
        language: {
            search: '',
            searchPlaceholder: 'Cari transaksi...',
            lengthMenu: 'Tampilkan _MENU_ baris',
            info: 'Menampilkan _START_–_END_ dari _TOTAL_ transaksi',
            infoEmpty: 'Tidak ada transaksi',
            infoFiltered: '(difilter dari _MAX_ total)',
            paginate: { previous: '‹', next: '›' },
            emptyTable: 'Belum ada transaksi.',
            zeroRecords: 'Tidak ada transaksi yang cocok.',
        },
        columnDefs: [
            { orderable: false, targets: [1, 2] },
            { className: 'text-end', targets: [3] },
            { className: 'text-center', targets: [2] },
        ],
    });
}
</script>
@endpush

@endsection
