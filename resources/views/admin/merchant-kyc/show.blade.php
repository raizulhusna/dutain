@extends("admin.layouts.app")
@section("title", "Detail Merchant - " . $merchant->store_name)
@section("breadcrumb")
<li class="breadcrumb-item"><a href="{{ route("admin.merchant-kyc.index") }}" wire:navigate>Merchant</a></li>
<li class="breadcrumb-item active">{{ $merchant->store_name }}</li>
@endsection

@section("content")
<style>
    .mk-card { border:1px solid #e5e7eb; border-radius:6px; background:#fff; margin-bottom:16px; }
    .mk-header { padding:9px 14px; background:#111827; color:#fff; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; border-radius:5px 5px 0 0; }
    .mk-row { display:flex; justify-content:space-between; align-items:center; padding:7px 14px; border-bottom:1px solid #f3f4f6; font-size:11.5px; }
    .mk-row:last-child { border-bottom:none; }
    .mk-lbl { color:#6b7280; }
    .mk-val { font-weight:600; color:#111827; text-align:right; }
    .mk-doc { border:1px solid #e5e7eb; border-radius:5px; overflow:hidden; background:#f9fafb; min-height:180px; display:flex; align-items:center; justify-content:center; }
    .mk-doc img { width:100%; max-height:300px; object-fit:contain; cursor:zoom-in; }
    .mk-badge { display:inline-block; padding:2px 8px; border-radius:3px; font-size:10.5px; font-weight:600; }
</style>

<div class="row g-3">
    <div class="col-lg-7">
        {{-- Info Merchant --}}
        <div class="mk-card">
            <div class="mk-header">Informasi Merchant</div>
            <div class="mk-row"><span class="mk-lbl">Nama Toko</span><span class="mk-val">{{ $merchant->store_name }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Pemilik</span><span class="mk-val">{{ $merchant->owner_name }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Nomor HP</span><span class="mk-val">{{ $merchant->phone }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Nomor Rekening</span><span class="mk-val">{{ $merchant->account_number }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Bank</span><span class="mk-val">{{ $merchant->bank_name ?? "-" }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Jenis Usaha</span><span class="mk-val">{{ $merchant->business_type }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Alamat</span><span class="mk-val" style="max-width:60%; text-align:right;">{{ $merchant->address }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Status</span><span class="mk-val">
                @if($merchant->status === "pending")
                    <span class="mk-badge" style="background:#fef9c3;color:#854d0e;">Menunggu</span>
                @elseif($merchant->status === "approved")
                    <span class="mk-badge" style="background:#dcfce7;color:#166534;">Disetujui</span>
                @else
                    <span class="mk-badge" style="background:#fee2e2;color:#991b1b;">Ditolak</span>
                @endif
            </span></div>
            <div class="mk-row"><span class="mk-lbl">Tanggal Pengajuan</span><span class="mk-val">{{ $merchant->created_at->format("d/m/Y H:i") }}</span></div>
            @if($merchant->rejected_reason)
            <div class="mk-row"><span class="mk-lbl">Alasan Ditolak</span><span class="mk-val" style="color:#dc2626;">{{ $merchant->rejected_reason }}</span></div>
            @endif
        </div>

        {{-- User Info --}}
        <div class="mk-card">
            <div class="mk-header">Informasi User</div>
            <div class="mk-row"><span class="mk-lbl">Nama</span><span class="mk-val">{{ $merchant->user->name }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Email</span><span class="mk-val">{{ $merchant->user->email }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Phone</span><span class="mk-val">{{ $merchant->user->phone ?? "-" }}</span></div>
            <div class="mk-row"><span class="mk-lbl">Level</span><span class="mk-val">{{ ucfirst($merchant->user->level) }}</span></div>
        </div>
    </div>

    <div class="col-lg-5">
        {{-- Foto KTP --}}
        <div class="mb-3">
            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#374151; margin-bottom:6px;">Foto KTP</div>
            <div class="mk-doc">
                @if($merchant->ktp_photo)
                    <img src="{{ asset("storage/" . $merchant->ktp_photo) }}" alt="KTP">
                @else
                    <span style="color:#9ca3af; font-size:12px;">Tidak ada foto</span>
                @endif
            </div>
        </div>

        {{-- Selfie --}}
        <div class="mb-3">
            <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:#374151; margin-bottom:6px;">Selfie dengan KTP</div>
            <div class="mk-doc">
                @if($merchant->selfie_photo)
                    <img src="{{ asset("storage/" . $merchant->selfie_photo) }}" alt="Selfie">
                @else
                    <span style="color:#9ca3af; font-size:12px;">Tidak ada foto</span>
                @endif
            </div>
        </div>

        {{-- Actions --}}
        @if($merchant->status === "pending")
        <div class="mk-card p-3">
            <form action="{{ route("admin.merchant-kyc.approve", $merchant) }}" method="POST" class="mb-2">
                @csrf
                <div class="mb-2">
                    <label style="font-size:11px; font-weight:600;">Limit (Rp)</label>
                    <input type="number" name="limit" value="500000" class="form-control form-control-sm" min="100000" step="50000">
                </div>
                <button type="submit" class="btn btn-sm btn-success w-100"><i class="fas fa-check me-1"></i> Setujui</button>
            </form>
            <form action="{{ route("admin.merchant-kyc.reject", $merchant) }}" method="POST">
                @csrf
                <div class="mb-2">
                    <label style="font-size:11px; font-weight:600;">Alasan Penolakan</label>
                    <input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan..." required>
                </div>
                <button type="submit" class="btn btn-sm btn-danger w-100"><i class="fas fa-times me-1"></i> Tolak</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
