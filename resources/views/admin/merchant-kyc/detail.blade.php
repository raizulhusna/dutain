@extends("admin.layouts.app")
@section("title", "Detail Merchant - " . $merchant->store_name)
@section("breadcrumb")
<li class="breadcrumb-item"><a href="{{ route('admin.merchants.index') }}" wire:navigate>Merchant</a></li>
<li class="breadcrumb-item active">{{ $merchant->store_name }}</li>
@endsection

@section("content")
<style>
    .md-card { border:1px solid #e5e7eb; border-radius:8px; background:#fff; margin-bottom:16px; }
    .md-header { padding:12px 16px; background:#111827; color:#fff; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.04em; border-radius:7px 7px 0 0; }
    .md-row { display:flex; justify-content:space-between; align-items:center; padding:9px 16px; border-bottom:1px solid #f3f4f6; font-size:12px; }
    .md-row:last-child { border-bottom:none; }
    .md-lbl { color:#6b7280; }
    .md-val { font-weight:600; color:#111827; }
    .md-stat { text-align:center; padding:16px; }
    .md-stat-val { font-size:22px; font-weight:700; color:#111827; }
    .md-stat-lbl { font-size:11px; color:#6b7280; margin-top:2px; }
</style>

<div class="row g-3">
    {{-- Left: Info --}}
    <div class="col-lg-4">
        <div class="md-card">
            <div class="md-header">Informasi Merchant</div>
            <div class="md-row"><span class="md-lbl">Nama Toko</span><span class="md-val">{{ $merchant->store_name }}</span></div>
            <div class="md-row"><span class="md-lbl">Pemilik</span><span class="md-val">{{ $merchant->owner_name }}</span></div>
            <div class="md-row"><span class="md-lbl">Phone</span><span class="md-val">{{ $merchant->phone }}</span></div>
            <div class="md-row"><span class="md-lbl">Bank</span><span class="md-val">{{ $merchant->bank_name ?? '-' }}</span></div>
            <div class="md-row"><span class="md-lbl">No. Rekening</span><span class="md-val">{{ $merchant->account_number }}</span></div>
            <div class="md-row"><span class="md-lbl">Jenis Usaha</span><span class="md-val">{{ $merchant->business_type }}</span></div>
            <div class="md-row"><span class="md-lbl">Alamat</span><span class="md-val" style="max-width:55%;text-align:right;">{{ $merchant->address }}</span></div>
            <div class="md-row"><span class="md-lbl">Bergabung</span><span class="md-val">{{ $merchant->created_at->format('d M Y') }}</span></div>
        </div>

        {{-- Limit Stats --}}
        <div class="md-card">
            <div class="md-header">Limit</div>
            <div class="row g-0">
                <div class="col-4 md-stat" style="border-right:1px solid #f3f4f6;">
                    <div class="md-stat-val">Rp {{ number_format($kreditLimit, 0, ',', '.') }}</div>
                    <div class="md-stat-lbl">Total Limit</div>
                </div>
                <div class="col-4 md-stat" style="border-right:1px solid #f3f4f6;">
                    <div class="md-stat-val">Rp {{ number_format($usedLimit, 0, ',', '.') }}</div>
                    <div class="md-stat-lbl">Terpakai</div>
                </div>
                <div class="col-4 md-stat">
                    <div class="md-stat-val">Rp {{ number_format($kreditLimit - $usedLimit, 0, ',', '.') }}</div>
                    <div class="md-stat-lbl">Tersisa</div>
                </div>
            </div>
            <div style="padding:0 16px 12px;">
                <div style="height:8px; background:#e5e7eb; border-radius:4px; overflow:hidden;">
                    <div style="height:100%; width:{{ $kreditLimit > 0 ? round(($kreditLimit - $usedLimit) / $kreditLimit * 100) : 100 }}%; background:#10b981; border-radius:4px;"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Transactions --}}
    <div class="col-lg-8">
        <div class="md-card">
            <div class="md-header">Riwayat Transaksi</div>
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:11.5px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f9fafb; border-bottom:1px solid #e5e7eb;">
                            <th style="padding:8px 12px; text-align:left; color:#6b7280; font-weight:600;">Tanggal</th>
                            <th style="padding:8px 12px; text-align:left; color:#6b7280; font-weight:600;">Deskripsi</th>
                            <th style="padding:8px 12px; text-align:left; color:#6b7280; font-weight:600;">Kategori</th>
                            <th style="padding:8px 12px; text-align:right; color:#6b7280; font-weight:600;">Jumlah</th>
                            <th style="padding:8px 12px; text-align:center; color:#6b7280; font-weight:600;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                        <tr style="border-bottom:1px solid #f3f4f6;">
                            <td style="padding:8px 12px; white-space:nowrap; color:#64748b;">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                            <td style="padding:8px 12px; color:#1e293b; font-weight:500;">{{ $tx->name }}</td>
                            <td style="padding:8px 12px; color:#64748b;">{{ $tx->category ?? '-' }}</td>
                            <td style="padding:8px 12px; text-align:right; font-weight:600; color:#1e293b;">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                            <td style="padding:8px 12px; text-align:center;">
                                @if($tx->status === 'completed')
                                    <span style="background:#dcfce7;color:#166534;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:600;">Sukses</span>
                                @elseif($tx->status === 'pending')
                                    <span style="background:#fef9c3;color:#854d0e;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:600;">Pending</span>
                                @else
                                    <span style="background:#fee2e2;color:#991b1b;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:600;">Gagal</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" style="padding:30px; text-align:center; color:#9ca3af; font-size:12px;">
                                <i class="fas fa-receipt" style="font-size:20px; display:block; margin-bottom:6px; opacity:.4;"></i>
                                Belum ada transaksi.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
