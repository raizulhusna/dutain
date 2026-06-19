@extends('admin.layouts.app')
@section('title', 'Detail KYC - ' . $user->name)
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.kyc.index') }}" wire:navigate>KYC</a></li>
<li class="breadcrumb-item active">{{ $user->name }}</li>
@endsection

@section('content')
@php $kycStatus = $user->kyc_status ?? 'pending'; @endphp

<style>
    .kd-card { border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; margin-bottom: 16px; }
    .kd-header {
        padding: 9px 14px;
        background: #111827;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        border-radius: 5px 5px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .kd-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 3px;
        font-size: 10.5px;
        font-weight: 600;
        background: #f3f4f6;
        color: #111827;
        border: 1px solid #d1d5db;
        text-transform: none;
        letter-spacing: 0;
    }
    .kd-avatar {
        width: 64px; height: 64px; border-radius: 50%;
        background: #111827; color: #fff;
        font-size: 24px; font-weight: 700;
        display: flex; align-items: center; justify-content: center;
        overflow: hidden; flex-shrink: 0;
    }
    .kd-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .kd-info-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: 7px 14px; border-bottom: 1px solid #f3f4f6;
        font-size: 11.5px;
    }
    .kd-info-row:last-child { border-bottom: none; }
    .kd-info-lbl { color: #6b7280; }
    .kd-info-val { font-weight: 600; color: #111827; text-align: right; }

    /* Document photo */
    .kd-doc-box {
        border: 1px solid #e5e7eb;
        border-radius: 5px;
        overflow: hidden;
        background: #f9fafb;
        min-height: 180px;
        display: flex; align-items: center; justify-content: center;
        position: relative;
    }
    .kd-doc-box img {
        width: 100%; max-height: 300px; object-fit: contain;
        display: block; cursor: zoom-in;
        transition: opacity .15s;
    }
    .kd-doc-box img:hover { opacity: .92; }
    .kd-doc-empty {
        text-align: center; color: #9ca3af; padding: 40px 20px; font-size: 12px;
    }
    .kd-doc-empty i { font-size: 28px; display: block; margin-bottom: 6px; }
    .kd-doc-label {
        font-size: 11px; font-weight: 700; text-transform: uppercase;
        letter-spacing: .04em; color: #374151; margin-bottom: 6px;
    }
    .kd-doc-link {
        position: absolute; bottom: 8px; right: 8px;
        background: rgba(0,0,0,.65); color: #fff;
        font-size: 10.5px; padding: 2px 8px; border-radius: 3px;
        text-decoration: none;
    }
    .kd-doc-link:hover { background: rgba(0,0,0,.85); color: #fff; }

    /* Action buttons */
    .kd-btn-approve {
        background: #111827; color: #fff; border: 1px solid #111827;
        padding: 7px 20px; font-size: 12px; font-weight: 600; border-radius: 4px;
        cursor: pointer; width: 100%; transition: opacity .15s;
    }
    .kd-btn-approve:hover { opacity: .85; }
    .kd-btn-reject {
        background: #fff; color: #111827; border: 1px solid #d1d5db;
        padding: 7px 14px; font-size: 12px; font-weight: 600; border-radius: 4px;
        cursor: pointer; white-space: nowrap; transition: background .15s;
    }
    .kd-btn-reject:hover { background: #f3f4f6; }
    .kd-input {
        font-size: 12px; border: 1px solid #d1d5db; border-radius: 4px;
        padding: 6px 10px; width: 100%;
    }
    .kd-input:focus { outline: none; border-color: #111827; box-shadow: 0 0 0 2px rgba(17,24,39,.1); }

    .kd-back {
        display: inline-flex; align-items: center; gap: 5px;
        font-size: 11.5px; color: #6b7280; text-decoration: none;
        border: 1px solid #e5e7eb; border-radius: 4px;
        padding: 4px 10px; background: #fff; transition: background .15s;
    }
    .kd-back:hover { background: #f3f4f6; color: #111827; }

    /* Status bar */
    .kd-status-bar {
        padding: 10px 14px;
        font-size: 11.5px;
        border-bottom: 1px solid #e5e7eb;
        display: flex; align-items: center; gap: 8px;
    }
</style>

{{-- Top nav --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <a href="{{ route('admin.kyc.index') }}" wire:navigate class="kd-back">
        <i class="fas fa-arrow-left" style="font-size:10px;"></i> Kembali ke Daftar KYC
    </a>
    @if(session('success'))
        <div style="font-size:11.5px; background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:5px 12px; border-radius:4px;">
            {{ session('success') }}
        </div>
    @endif
</div>

<div class="row g-3">

    {{-- ── Left: Identity ── --}}
    <div class="col-md-4">

        {{-- Profile --}}
        <div class="kd-card">
            <div class="kd-header">
                <span>Identitas Pemohon</span>
                <span class="kd-badge">{{ ucfirst($kycStatus) }}</span>
            </div>
            <div class="p-3 d-flex align-items-center gap-3 border-bottom">
                <div class="kd-avatar">
                    @if($user->avatar)
                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="Avatar">
                    @else
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    @endif
                </div>
                <div>
                    <div style="font-size:13px; font-weight:700; color:#111827; line-height:1.2;">{{ $user->name }}</div>
                    <div style="font-size:11.5px; color:#6b7280;">{{ $user->email }}</div>
                    <div style="font-size:11px; color:#9ca3af; margin-top:2px;">ID #{{ $user->id }}</div>
                </div>
            </div>
            <div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">No. Telepon</span>
                    <span class="kd-info-val">{{ $user->phone ?? '-' }}</span>
                </div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">Level</span>
                    <span class="kd-info-val"><span class="kd-badge">{{ ucfirst($user->level ?? 'bronze') }}</span></span>
                </div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">Tanggal Lahir</span>
                    <span class="kd-info-val">{{ $user->date_of_birth ? \Carbon\Carbon::parse($user->date_of_birth)->format('d M Y') : '-' }}</span>
                </div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">Jenis Kelamin</span>
                    <span class="kd-info-val">{{ $user->gender ? ucfirst($user->gender) : '-' }}</span>
                </div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">Alamat</span>
                    <span class="kd-info-val" style="max-width:160px; text-align:right; line-height:1.4;">{{ $user->address ?? '-' }}</span>
                </div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">Saldo</span>
                    <span class="kd-info-val">Rp {{ number_format($user->balance ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">Bergabung</span>
                    <span class="kd-info-val">{{ $user->created_at->format('d M Y') }}</span>
                </div>
                <div class="kd-info-row">
                    <span class="kd-info-lbl">Diperbarui</span>
                    <span class="kd-info-val">{{ $user->updated_at->diffForHumans() }}</span>
                </div>
            </div>
        </div>

        {{-- Action (only pending) --}}
        @if($kycStatus === 'pending')
        <div class="kd-card">
            <div class="kd-header">Tindakan Verifikasi</div>
            <div class="p-3">

                {{-- Approve --}}
                <form action="{{ route('admin.kyc.approve', $user) }}" method="POST" class="mb-3">
                    @csrf
                    <button type="submit" class="kd-btn-approve"
                            onclick="return confirm('Setujui KYC {{ addslashes($user->name) }}?')">
                        <i class="fas fa-check me-1"></i> Setujui KYC
                    </button>
                </form>

                {{-- Reject --}}
                <form action="{{ route('admin.kyc.reject', $user) }}" method="POST">
                    @csrf
                    <div style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; color:#374151; margin-bottom:5px;">
                        Alasan Penolakan
                    </div>
                    <input type="text" name="reason" class="kd-input mb-2"
                           placeholder="Tulis alasan penolakan…" required>
                    <button type="submit" class="kd-btn-reject w-100"
                            onclick="return confirm('Tolak KYC {{ addslashes($user->name) }}?')">
                        <i class="fas fa-times me-1"></i> Tolak KYC
                    </button>
                </form>
            </div>
        </div>
        @else
        <div class="kd-card">
            <div class="kd-header">Status Verifikasi</div>
            <div class="kd-status-bar">
                <i class="fas {{ $kycStatus === 'approved' ? 'fa-check-circle' : 'fa-times-circle' }}"
                   style="font-size:16px; color:#111827;"></i>
                <span style="font-size:12px; color:#374151;">
                    KYC <strong>{{ $kycStatus === 'approved' ? 'telah disetujui' : 'ditolak' }}</strong>
                    pada {{ $user->updated_at->format('d M Y H:i') }}
                </span>
            </div>
        </div>
        @endif

    </div>

    {{-- ── Right: Documents ── --}}
    <div class="col-md-8">
        <div class="kd-card">
            <div class="kd-header">Dokumen KYC</div>
            <div class="p-3">
                <div class="row g-3">

                    {{-- KTP --}}
                    <div class="col-md-6">
                        <div class="kd-doc-label">Foto KTP</div>
                        <div class="kd-doc-box">
                            @if($user->kyc_ktp)
                                <a href="{{ asset('storage/' . $user->kyc_ktp) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $user->kyc_ktp) }}" alt="KTP">
                                </a>
                                <a href="{{ asset('storage/' . $user->kyc_ktp) }}" target="_blank" class="kd-doc-link">
                                    <i class="fas fa-external-link-alt me-1"></i> Buka
                                </a>
                            @else
                                <div class="kd-doc-empty">
                                    <i class="fas fa-id-card"></i>
                                    Foto KTP belum diupload
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Selfie --}}
                    <div class="col-md-6">
                        <div class="kd-doc-label">Foto Selfie</div>
                        <div class="kd-doc-box">
                            @if($user->kyc_selfie)
                                <a href="{{ asset('storage/' . $user->kyc_selfie) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $user->kyc_selfie) }}" alt="Selfie">
                                </a>
                                <a href="{{ asset('storage/' . $user->kyc_selfie) }}" target="_blank" class="kd-doc-link">
                                    <i class="fas fa-external-link-alt me-1"></i> Buka
                                </a>
                            @else
                                <div class="kd-doc-empty">
                                    <i class="fas fa-camera"></i>
                                    Foto selfie belum diupload
                                </div>
                            @endif
                        </div>
                    </div>

                </div>

                {{-- Photo hint --}}
                <div class="mt-3 p-2 d-flex align-items-center gap-2"
                     style="background:#f9fafb; border:1px solid #e5e7eb; border-radius:4px; font-size:11px; color:#6b7280;">
                    <i class="fas fa-info-circle" style="flex-shrink:0;"></i>
                    <span>Klik gambar atau tombol <strong>Buka</strong> untuk melihat dokumen dalam ukuran penuh di tab baru.</span>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
