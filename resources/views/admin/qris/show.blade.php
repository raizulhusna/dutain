@extends('admin.layouts.app')
@section('title', 'Detail Merchant - ' . $merchant->business_name)
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.qris.index') }}" wire:navigate>Merchant QRIS</a></li>
<li class="breadcrumb-item active">{{ $merchant->business_name }}</li>
@endsection

@section('content')
@php
    $status    = $merchant->status;
    $txTotal   = $transactions->sum('amount');
    $txPaid    = $transactions->where('status', 'paid')->count();
@endphp

<style>
    .qd-stat {
        background: #fff; border: 1px solid #e5e7eb;
        border-top: 3px solid #111827; border-radius: 6px; padding: 14px 16px;
    }
    .qd-stat-val  { font-size: 16px; font-weight: 700; color: #111827; line-height: 1.2; }
    .qd-stat-lbl  { font-size: 11px; color: #6b7280; margin-top: 2px; text-transform: uppercase; letter-spacing: .04em; }
    .qd-stat-icon { font-size: 20px; color: #d1d5db; }

    .qd-card { border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; margin-bottom: 16px; }
    .qd-header {
        padding: 9px 14px;
        background: #111827; color: #fff;
        font-size: 11px; font-weight: 700;
        text-transform: uppercase; letter-spacing: .05em;
        border-radius: 5px 5px 0 0;
        display: flex; align-items: center; justify-content: space-between;
    }
    .qd-badge {
        display: inline-block; padding: 2px 8px; border-radius: 3px;
        font-size: 10.5px; font-weight: 600;
        background: #f3f4f6; color: #111827; border: 1px solid #d1d5db;
        text-transform: none; letter-spacing: 0;
    }
    .qd-info-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: 7px 14px; border-bottom: 1px solid #f3f4f6; font-size: 11.5px;
    }
    .qd-info-row:last-child { border-bottom: none; }
    .qd-info-lbl { color: #6b7280; }
    .qd-info-val { font-weight: 600; color: #111827; text-align: right; max-width: 55%; line-height: 1.4; }

    /* Photo box */
    .qd-doc-box {
        border: 1px solid #e5e7eb; border-radius: 5px; overflow: hidden;
        background: #f9fafb; min-height: 180px;
        display: flex; align-items: center; justify-content: center; position: relative;
    }
    .qd-doc-box img { width: 100%; max-height: 300px; object-fit: contain; display: block; cursor: zoom-in; transition: opacity .15s; }
    .qd-doc-box img:hover { opacity: .92; }
    .qd-doc-empty { text-align: center; color: #9ca3af; padding: 40px 20px; font-size: 12px; }
    .qd-doc-empty i { font-size: 28px; display: block; margin-bottom: 6px; }
    .qd-doc-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #374151; margin-bottom: 6px; }
    .qd-doc-link {
        position: absolute; bottom: 8px; right: 8px;
        background: rgba(0,0,0,.65); color: #fff;
        font-size: 10.5px; padding: 2px 8px; border-radius: 3px; text-decoration: none;
    }
    .qd-doc-link:hover { background: rgba(0,0,0,.85); color: #fff; }

    /* Action buttons */
    .qd-btn-approve {
        background: #111827; color: #fff; border: 1px solid #111827;
        padding: 7px 20px; font-size: 12px; font-weight: 600; border-radius: 4px;
        cursor: pointer; width: 100%; transition: opacity .15s;
    }
    .qd-btn-approve:hover { opacity: .85; }
    .qd-btn-reject {
        background: #fff; color: #111827; border: 1px solid #d1d5db;
        padding: 7px 14px; font-size: 12px; font-weight: 600; border-radius: 4px;
        cursor: pointer; width: 100%; transition: background .15s;
    }
    .qd-btn-reject:hover { background: #f3f4f6; }
    .qd-input {
        font-size: 12px; border: 1px solid #d1d5db; border-radius: 4px;
        padding: 6px 10px; width: 100%;
    }
    .qd-input:focus { outline: none; border-color: #111827; box-shadow: 0 0 0 2px rgba(17,24,39,.1); }

    /* Transaction table */
    .qd-table { font-size: 11.5px; }
    .qd-table thead th {
        background: #111827; color: #fff;
        font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; letter-spacing: .04em;
        padding: 7px 10px; border: none; white-space: nowrap;
    }
    .qd-table tbody td { padding: 5px 10px; border-color: #f3f4f6; vertical-align: middle; }
    .qd-table tbody tr:hover { background: #f9fafb; }
    .qd-table tbody tr:nth-child(even) { background: #f9fafb; }
    .qd-table tbody tr:nth-child(even):hover { background: #f3f4f6; }

    .qd-back {
        display: inline-flex; align-items: center; gap: 5px;
        font-size: 11.5px; color: #6b7280; text-decoration: none;
        border: 1px solid #e5e7eb; border-radius: 4px;
        padding: 4px 10px; background: #fff; transition: background .15s;
    }
    .qd-back:hover { background: #f3f4f6; color: #111827; }

    .qd-reject-box {
        background: #f9fafb; border: 1px solid #e5e7eb;
        border-radius: 4px; padding: 10px 14px; font-size: 11.5px;
    }
    .qd-code {
        font-family: 'SFMono-Regular', Consolas, monospace;
        font-size: 10.5px; background: #f3f4f6;
        border: 1px solid #d1d5db; color: #111827;
        padding: 1px 5px; border-radius: 3px;
    }
</style>

{{-- Top nav --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <a href="{{ route('admin.qris.index') }}" wire:navigate class="qd-back">
        <i class="fas fa-arrow-left" style="font-size:10px;"></i> Kembali ke Daftar Merchant
    </a>
    @if(session('success'))
        <div style="font-size:11.5px; background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:5px 12px; border-radius:4px;">
            {{ session('success') }}
        </div>
    @endif
</div>

{{-- Stat bar --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="qd-stat d-flex align-items-center justify-content-between">
            <div>
                <div class="qd-stat-val">{{ $transactions->count() }}</div>
                <div class="qd-stat-lbl">Transaksi (20 terakhir)</div>
            </div>
            <i class="fas fa-qrcode qd-stat-icon"></i>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="qd-stat d-flex align-items-center justify-content-between">
            <div>
                <div class="qd-stat-val">{{ $txPaid }}</div>
                <div class="qd-stat-lbl">Transaksi Berhasil</div>
            </div>
            <i class="fas fa-check-circle qd-stat-icon"></i>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="qd-stat d-flex align-items-center justify-content-between">
            <div>
                <div class="qd-stat-val">Rp {{ number_format($txTotal, 0, ',', '.') }}</div>
                <div class="qd-stat-lbl">Total Volume</div>
            </div>
            <i class="fas fa-coins qd-stat-icon"></i>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="qd-stat d-flex align-items-center justify-content-between">
            <div>
                <div class="qd-stat-val">Rp {{ number_format($merchant->user->qris_balance ?? 0, 0, ',', '.') }}</div>
                <div class="qd-stat-lbl">Saldo QRIS</div>
            </div>
            <i class="fas fa-wallet qd-stat-icon"></i>
        </div>
    </div>
</div>

<div class="row g-3">

    {{-- ── Left ── --}}
    <div class="col-md-4">

        {{-- Merchant info --}}
        <div class="qd-card">
            <div class="qd-header">
                <span>Info Merchant</span>
                <span class="qd-badge">{{ ucfirst($status) }}</span>
            </div>
            <div class="p-3 border-bottom">
                <div style="font-size:14px; font-weight:700; color:#111827; line-height:1.2;">{{ $merchant->business_name }}</div>
                <div style="font-size:11.5px; color:#6b7280; margin-top:2px;">{{ $merchant->business_type }}</div>
            </div>
            <div>
                <div class="qd-info-row">
                    <span class="qd-info-lbl">Pemilik</span>
                    <span class="qd-info-val">
                        <a href="{{ route('admin.users.show', $merchant->user) }}" wire:navigate
                           style="color:#111827; text-decoration:none;">{{ $merchant->user->name ?? '-' }}</a>
                    </span>
                </div>
                <div class="qd-info-row">
                    <span class="qd-info-lbl">Email</span>
                    <span class="qd-info-val">{{ $merchant->user->email ?? '-' }}</span>
                </div>
                <div class="qd-info-row">
                    <span class="qd-info-lbl">No. Telepon</span>
                    <span class="qd-info-val">{{ $merchant->user->phone ?? '-' }}</span>
                </div>
                <div class="qd-info-row">
                    <span class="qd-info-lbl">Level Akun</span>
                    <span class="qd-info-val">
                        <span class="qd-badge">{{ ucfirst($merchant->user->level ?? 'bronze') }}</span>
                    </span>
                </div>
                <div class="qd-info-row">
                    <span class="qd-info-lbl">Didaftarkan</span>
                    <span class="qd-info-val">{{ $merchant->created_at->format('d M Y H:i') }}</span>
                </div>
                <div class="qd-info-row">
                    <span class="qd-info-lbl">Diperbarui</span>
                    <span class="qd-info-val">{{ $merchant->updated_at->diffForHumans() }}</span>
                </div>
            </div>
            @if($merchant->reject_reason)
            <div class="p-3 border-top">
                <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#374151; margin-bottom:5px;">
                    Alasan Penolakan
                </div>
                <div class="qd-reject-box">{{ $merchant->reject_reason }}</div>
            </div>
            @endif
        </div>

        {{-- Action / Status --}}
        @if($status === 'pending')
        <div class="qd-card">
            <div class="qd-header">Tindakan Verifikasi</div>
            <div class="p-3">
                <form action="{{ route('admin.qris.approve', $merchant) }}" method="POST" class="mb-3">
                    @csrf
                    <button type="submit" class="qd-btn-approve"
                            onclick="return confirm('Setujui merchant {{ addslashes($merchant->business_name) }}?')">
                        <i class="fas fa-check me-1"></i> Setujui Merchant
                    </button>
                </form>
                <form action="{{ route('admin.qris.reject', $merchant) }}" method="POST">
                    @csrf
                    <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#374151; margin-bottom:5px;">
                        Alasan Penolakan
                    </div>
                    <input type="text" name="reason" class="qd-input mb-2"
                           placeholder="Tulis alasan penolakan…" required>
                    <button type="submit" class="qd-btn-reject"
                            onclick="return confirm('Tolak merchant {{ addslashes($merchant->business_name) }}?')">
                        <i class="fas fa-times me-1"></i> Tolak Merchant
                    </button>
                </form>
            </div>
        </div>
        @else
        <div class="qd-card">
            <div class="qd-header">Status Verifikasi</div>
            <div class="qd-info-row" style="border-bottom:none;">
                <i class="fas {{ $status === 'approved' ? 'fa-check-circle' : 'fa-times-circle' }}"
                   style="font-size:16px; color:#111827;"></i>
                <span style="font-size:12px; color:#374151;">
                    Merchant <strong>{{ $status === 'approved' ? 'telah disetujui' : 'ditolak' }}</strong>
                    pada {{ $merchant->updated_at->format('d M Y H:i') }}
                </span>
            </div>
        </div>
        @endif

    </div>

    {{-- ── Right ── --}}
    <div class="col-md-8">

        {{-- Photos --}}
        <div class="qd-card">
            <div class="qd-header">Foto Dokumen Usaha</div>
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="qd-doc-label">Foto Produk</div>
                        <div class="qd-doc-box">
                            @if($merchant->photo_product)
                                <a href="{{ asset('storage/' . $merchant->photo_product) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $merchant->photo_product) }}" alt="Produk">
                                </a>
                                <a href="{{ asset('storage/' . $merchant->photo_product) }}" target="_blank" class="qd-doc-link">
                                    <i class="fas fa-external-link-alt me-1"></i> Buka
                                </a>
                            @else
                                <div class="qd-doc-empty">
                                    <i class="fas fa-image"></i>
                                    Foto produk belum diupload
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="qd-doc-label">Foto Tempat Usaha</div>
                        <div class="qd-doc-box">
                            @if($merchant->photo_place)
                                <a href="{{ asset('storage/' . $merchant->photo_place) }}" target="_blank">
                                    <img src="{{ asset('storage/' . $merchant->photo_place) }}" alt="Tempat Usaha">
                                </a>
                                <a href="{{ asset('storage/' . $merchant->photo_place) }}" target="_blank" class="qd-doc-link">
                                    <i class="fas fa-external-link-alt me-1"></i> Buka
                                </a>
                            @else
                                <div class="qd-doc-empty">
                                    <i class="fas fa-store"></i>
                                    Foto tempat usaha belum diupload
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="mt-3 p-2 d-flex align-items-center gap-2"
                     style="background:#f9fafb; border:1px solid #e5e7eb; border-radius:4px; font-size:11px; color:#6b7280;">
                    <i class="fas fa-info-circle" style="flex-shrink:0;"></i>
                    <span>Klik gambar atau tombol <strong>Buka</strong> untuk melihat foto dalam ukuran penuh di tab baru.</span>
                </div>
            </div>
        </div>

        {{-- Transactions --}}
        <div class="qd-card">
            <div class="qd-header">
                <span>Transaksi QRIS Terakhir</span>
                <span style="font-size:10.5px; opacity:.7; text-transform:none; letter-spacing:0;">20 transaksi</span>
            </div>
            @if($transactions->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover mb-0 qd-table">
                    <thead>
                        <tr>
                            <th>Pembayar</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-center">Status</th>
                            <th>Reference</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $tx)
                        <tr>
                            <td style="color:#374151;">{{ $tx->payer_name ?? ($tx->payer->name ?? '-') }}</td>
                            <td class="text-end fw-semibold" style="white-space:nowrap; color:#111827;">
                                Rp {{ number_format($tx->amount, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                <span class="qd-badge">{{ ucfirst($tx->status) }}</span>
                            </td>
                            <td>
                                @if($tx->reference_id)
                                    <span class="qd-code">{{ $tx->reference_id }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap; color:#6b7280; font-size:11px;">
                                {{ $tx->created_at->format('d/m/Y H:i') }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-qrcode mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Belum ada transaksi QRIS.
            </div>
            @endif
        </div>

    </div>
</div>

@endsection
