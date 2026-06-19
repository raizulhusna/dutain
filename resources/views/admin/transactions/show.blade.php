@extends('admin.layouts.app')
@section('title', 'Detail Transaksi #' . $transaction->id)
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.transactions.index') }}" wire:navigate>Transaksi</a></li>
<li class="breadcrumb-item active">#{{ $transaction->id }}</li>
@endsection

@section('content')
@php
    $meta = [];
    if ($transaction->note) {
        try {
            $decoded = json_decode($transaction->note, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($decoded)) $meta = $decoded;
        } catch (\Throwable $e) {
            // bukan JSON, biarkan
        }
    }
    $isPln    = !empty($meta) && (isset($meta['token']) || isset($meta['tariff_daya']) || isset($meta['kwh']));
    $isIncome = $transaction->type === 'income';
    $statusColors = [
        'completed' => '#16a34a',
        'pending'   => '#d97706',
        'failed'    => '#dc2626',
    ];
    $statusColor = $statusColors[$transaction->status] ?? '#6b7280';
    $statusBg = match($transaction->status) {
        'completed' => '#f0fdf4',
        'pending'   => '#fef3c7',
        'failed'    => '#fef2f2',
        default     => '#f3f4f6',
    };

    $money = fn($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $fmtToken = function ($t) {
        $digits = preg_replace('/\s+/', '', (string) $t);
        if (!$digits) return '-';
        return trim(chunk_split($digits, 5, ' '));
    };
@endphp

<style>
    /* Konsep B/W konsisten dengan halaman User Detail */
    .td-card { border: 1px solid #e5e7eb; border-radius: 6px; background: #fff; }
    .td-card-header {
        padding: 10px 14px;
        background: #111827;
        color: #fff;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        border-radius: 5px 5px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .td-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 9px 14px;
        border-bottom: 1px solid #f3f4f6;
        font-size: 12px;
    }
    .td-row:last-child { border-bottom: none; }
    .td-row .lbl { color: #6b7280; flex-shrink: 0; }
    .td-row .val { font-weight: 600; color: #111827; text-align: right; word-break: break-word; }
    .td-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 3px;
        font-size: 10.5px;
        font-weight: 700;
        background: #f3f4f6;
        color: #111827;
        border: 1px solid #d1d5db;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .td-stat {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-top: 3px solid #111827;
        border-radius: 6px;
        padding: 14px 16px;
    }
    .td-stat-val  { font-size: 18px; font-weight: 700; color: #111827; line-height: 1.2; }
    .td-stat-lbl  { font-size: 11px; color: #6b7280; margin-top: 4px; text-transform: uppercase; letter-spacing: .04em; }
    .td-token {
        font-family: ui-monospace, 'Courier New', monospace;
        font-size: 18px;
        font-weight: 700;
        letter-spacing: 2px;
        color: #111827;
        background: #f3f4f6;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        padding: 14px 16px;
        word-break: break-all;
    }
    code.td-code {
        background: #f3f4f6;
        padding: 2px 6px;
        border-radius: 3px;
        font-size: 11.5px;
        color: #111827;
    }
    .td-info {
        background: #f9fafb;
        border-left: 3px solid #111827;
        padding: 10px 14px;
        font-size: 11.5px;
        color: #374151;
        white-space: pre-wrap;
        line-height: 1.55;
    }
    .td-raw {
        background: #1f2937;
        color: #e5e7eb;
        font-family: ui-monospace, monospace;
        font-size: 11px;
        padding: 14px;
        border-radius: 4px;
        max-height: 320px;
        overflow: auto;
        white-space: pre-wrap;
        word-break: break-all;
    }
</style>

{{-- ── Header stats ── --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="td-stat">
            <div class="td-stat-val" style="color: {{ $isIncome ? '#16a34a' : '#dc2626' }};">
                {{ $isIncome ? '+' : '-' }} {{ $money($transaction->amount) }}
            </div>
            <div class="td-stat-lbl">{{ $isIncome ? 'Pemasukan' : 'Pengeluaran' }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="td-stat">
            <div class="td-stat-val">
                <span style="background: {{ $statusBg }}; color: {{ $statusColor }}; padding: 4px 10px; border-radius: 4px; font-size: 14px; border: 1px solid {{ $statusColor }};">
                    {{ ucfirst($transaction->status ?? '-') }}
                </span>
            </div>
            <div class="td-stat-lbl">Status</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="td-stat">
            <div class="td-stat-val" style="font-size: 14px; font-family: ui-monospace, monospace;">
                {{ $transaction->order_id ?? '-' }}
            </div>
            <div class="td-stat-lbl">Order ID</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="td-stat">
            <div class="td-stat-val" style="font-size: 14px;">
                {{ $transaction->created_at?->format('d M Y') ?? '-' }}
            </div>
            <div class="td-stat-lbl">{{ $transaction->created_at?->format('H:i:s') ?? '' }}</div>
        </div>
    </div>
</div>

<div class="row g-3">

    {{-- ── Left column ── --}}
    <div class="col-md-8">

        {{-- Informasi Transaksi --}}
        <div class="td-card mb-3">
            <div class="td-card-header">
                <span>Informasi Transaksi</span>
                <span style="font-size:10.5px; opacity:.7;">ID #{{ $transaction->id }}</span>
            </div>
            <div>
                <div class="td-row">
                    <span class="lbl">Nama Transaksi</span>
                    <span class="val">{{ $transaction->name }}</span>
                </div>
                @if($transaction->description)
                <div class="td-row">
                    <span class="lbl">Deskripsi</span>
                    <span class="val">{{ $transaction->description }}</span>
                </div>
                @endif
                <div class="td-row">
                    <span class="lbl">Kategori</span>
                    <span class="val"><span class="td-badge">{{ $transaction->category ?? '-' }}</span></span>
                </div>
                <div class="td-row">
                    <span class="lbl">Tipe</span>
                    <span class="val">
                        <span class="td-badge" style="background: {{ $isIncome ? '#dcfce7' : '#fee2e2' }}; color: {{ $isIncome ? '#166534' : '#991b1b' }}; border-color: {{ $isIncome ? '#bbf7d0' : '#fecaca' }};">
                            {{ $isIncome ? 'Pemasukan' : 'Pengeluaran' }}
                        </span>
                    </span>
                </div>
                <div class="td-row">
                    <span class="lbl">Jumlah</span>
                    <span class="val" style="font-size: 14px;">{{ $money($transaction->amount) }}</span>
                </div>
                <div class="td-row">
                    <span class="lbl">Order ID</span>
                    <span class="val"><code class="td-code">{{ $transaction->order_id ?? '-' }}</code></span>
                </div>
                <div class="td-row">
                    <span class="lbl">Provider Ref</span>
                    <span class="val"><code class="td-code">{{ $transaction->provider_ref ?? '-' }}</code></span>
                </div>
                <div class="td-row">
                    <span class="lbl">No. Tujuan / IDPEL</span>
                    <span class="val">{{ $transaction->customer_no ?? '-' }}</span>
                </div>
                <div class="td-row">
                    <span class="lbl">Sumber Dana</span>
                    <span class="val">
                        @if(($transaction->payment_source ?? 'saldo') === 'limit')
                            <span style="background:#fff3e0; color:#ef6c00; padding:2px 8px; border-radius:4px; border:1px solid #ffb74d; font-size:11px;">Limit</span>
                        @else
                            <span style="background:#e0f2fe; color:#0369a1; padding:2px 8px; border-radius:4px; border:1px solid #7dd3fc; font-size:11px;">Saldo</span>
                        @endif
                    </span>
                </div>
                <div class="td-row">
                    <span class="lbl">Dibuat</span>
                    <span class="val">{{ $transaction->created_at?->format('d M Y H:i:s') ?? '-' }}</span>
                </div>
                @if($transaction->updated_at && $transaction->updated_at->ne($transaction->created_at))
                <div class="td-row">
                    <span class="lbl">Update Terakhir</span>
                    <span class="val">{{ $transaction->updated_at->diffForHumans() }}</span>
                </div>
                @endif
            </div>
        </div>

        {{-- Detail PLN (kalau ada) --}}
        @if($isPln)
        <div class="td-card mb-3">
            <div class="td-card-header">
                <span>Detail Token PLN</span>
                <span style="font-size:10.5px; opacity:.7;">Loket Bayar</span>
            </div>
            <div>
                @if(!empty($meta['customer_name']))
                <div class="td-row">
                    <span class="lbl">Nama Pelanggan</span>
                    <span class="val">{{ $meta['customer_name'] }}</span>
                </div>
                @endif
                @if(!empty($meta['subscriber_id']))
                <div class="td-row">
                    <span class="lbl">Subscriber ID</span>
                    <span class="val"><code class="td-code">{{ $meta['subscriber_id'] }}</code></span>
                </div>
                @endif
                @if(!empty($meta['meter_no']))
                <div class="td-row">
                    <span class="lbl">No. Meter (MSN)</span>
                    <span class="val"><code class="td-code">{{ $meta['meter_no'] }}</code></span>
                </div>
                @endif
                @if(!empty($meta['tariff_daya']))
                <div class="td-row">
                    <span class="lbl">Tarif / Daya</span>
                    <span class="val">{{ $meta['tariff_daya'] }}</span>
                </div>
                @endif
                @if(!empty($meta['product_code']))
                <div class="td-row">
                    <span class="lbl">Kode Produk LB</span>
                    <span class="val"><code class="td-code">{{ $meta['product_code'] }}</code></span>
                </div>
                @endif
                @if(!empty($meta['kwh']))
                <div class="td-row">
                    <span class="lbl">kWh Diperoleh</span>
                    <span class="val">{{ $meta['kwh'] }} kWh</span>
                </div>
                @endif
                @if(isset($meta['nominal']))
                <div class="td-row">
                    <span class="lbl">Nominal Token</span>
                    <span class="val">{{ $money($meta['nominal']) }}</span>
                </div>
                @endif
                @if(isset($meta['ppj']))
                <div class="td-row">
                    <span class="lbl">PPJ</span>
                    <span class="val">{{ $money($meta['ppj']) }}</span>
                </div>
                @endif
                @if(isset($meta['admin']))
                <div class="td-row">
                    <span class="lbl">Admin</span>
                    <span class="val">{{ $money($meta['admin']) }}</span>
                </div>
                @endif
                @if(isset($meta['rp_token']))
                <div class="td-row">
                    <span class="lbl">Rp Token</span>
                    <span class="val">{{ $money($meta['rp_token']) }}</span>
                </div>
                @endif
                @if(isset($meta['total']))
                <div class="td-row" style="background: #f9fafb;">
                    <span class="lbl" style="font-weight: 700; color: #111827;">Total Bayar</span>
                    <span class="val" style="font-size: 14px;">{{ $money($meta['total']) }}</span>
                </div>
                @endif
                @if(!empty($meta['serial_number']))
                <div class="td-row">
                    <span class="lbl">Serial Number (reff)</span>
                    <span class="val"><code class="td-code">{{ $meta['serial_number'] }}</code></span>
                </div>
                @endif
            </div>

            @if(!empty($meta['token']))
                <div style="padding: 14px;">
                    <div style="font-size: 11px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 6px;">
                        Kode Token
                    </div>
                    <div class="td-token" id="td-token-{{ $transaction->id }}">{{ $fmtToken($meta['token']) }}</div>
                    <button type="button"
                            onclick="navigator.clipboard.writeText('{{ $meta['token'] }}').then(()=>this.textContent='✓ Tersalin').catch(()=>alert('Gagal menyalin'))"
                            class="btn btn-sm btn-dark mt-2"
                            style="font-size: 11px; padding: 5px 12px;">
                        <i class="fas fa-copy me-1"></i> Salin Token
                    </button>
                </div>
            @endif

            @if(!empty($meta['info']))
                <div style="padding: 0 14px 14px;">
                    <div style="font-size: 11px; color: #6b7280; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 6px;">
                        Info dari Provider
                    </div>
                    <div class="td-info">{{ $meta['info'] }}</div>
                </div>
            @endif
        </div>
        @endif

        {{-- Raw JSON meta (debug / audit) --}}
        @if(!empty($meta))
        <div class="td-card mb-3">
            <div class="td-card-header">
                <span>Raw Response (JSON)</span>
                <span style="font-size:10.5px; opacity:.7;">audit</span>
            </div>
            <div style="padding: 14px;">
                <pre class="td-raw">{{ json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            </div>
        </div>
        @endif

    </div>

    {{-- ── Right column ── --}}
    <div class="col-md-4">

        {{-- Pembeli --}}
        <div class="td-card mb-3">
            <div class="td-card-header">Pembeli</div>
            @if($transaction->user)
                <div style="padding: 14px; text-align: center; border-bottom: 1px solid #f3f4f6;">
                    <div style="width: 60px; height: 60px; border-radius: 50%; background: #111827; color: #fff; font-size: 22px; font-weight: 700; display: flex; align-items: center; justify-content: center; margin: 0 auto 8px; overflow: hidden;">
                        @if($transaction->user->avatar)
                            <img src="{{ asset('storage/' . $transaction->user->avatar) }}" style="width:100%; height:100%; object-fit:cover;" alt="">
                        @else
                            {{ strtoupper(substr($transaction->user->name, 0, 1)) }}
                        @endif
                    </div>
                    <div style="font-size: 13px; font-weight: 700; color: #111827;">{{ $transaction->user->name }}</div>
                    <div style="font-size: 11.5px; color: #6b7280;">{{ $transaction->user->email ?? '-' }}</div>
                </div>
                <div>
                    <div class="td-row">
                        <span class="lbl">ID User</span>
                        <span class="val">#{{ $transaction->user->id }}</span>
                    </div>
                    <div class="td-row">
                        <span class="lbl">Phone</span>
                        <span class="val">{{ $transaction->user->phone ?? '-' }}</span>
                    </div>
                    <div class="td-row">
                        <span class="lbl">Level</span>
                        <span class="val"><span class="td-badge">{{ ucfirst($transaction->user->level ?? 'bronze') }}</span></span>
                    </div>
                    <div class="td-row">
                        <span class="lbl">Saldo Saat Ini</span>
                        <span class="val">{{ $money($transaction->user->balance) }}</span>
                    </div>
                </div>
                <div style="padding: 10px 14px; background: #f9fafb; border-top: 1px solid #f3f4f6;">
                    <a href="{{ route('admin.users.show', $transaction->user) }}"
                       class="btn btn-sm btn-dark w-100"
                       style="font-size: 11.5px; font-weight: 600;">
                        Lihat Profil User
                    </a>
                </div>
            @else
                <div style="padding: 20px; text-align: center; color: #6b7280; font-size: 12px;">
                    User tidak ditemukan.
                </div>
            @endif
        </div>

        {{-- Aksi --}}
        @if($transaction->category === 'withdrawal' && $transaction->status === 'pending')
        <div class="td-card mb-3">
            <div class="td-card-header">Aksi Penarikan</div>
            <div style="padding: 14px;">
                <form action="{{ route('admin.transactions.approve-withdrawal', $transaction) }}" method="POST" class="mb-2">
                    @csrf
                    <button type="submit" class="btn btn-sm w-100"
                            style="background:#16a34a; color:#fff; font-size:12px; font-weight:600; padding:8px 0;"
                            onclick="return confirm('Setujui penarikan ini?')">
                        <i class="fas fa-check me-1"></i> Setujui
                    </button>
                </form>
                <form action="{{ route('admin.transactions.reject-withdrawal', $transaction) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-sm w-100"
                            style="background:#dc2626; color:#fff; font-size:12px; font-weight:600; padding:8px 0;"
                            onclick="return confirm('Tolak penarikan ini?')">
                        <i class="fas fa-times me-1"></i> Tolak
                    </button>
                </form>
            </div>
        </div>
        @endif

        @php
            $overridable = $transaction->type === 'expense' && (function ($cat) {
                $c = strtolower((string) $cat);
                if ($c === '') return false;
                $keywords = ['pulsa','data','pln','token','bpjs','pdam','tv','internet','multifinance','ewallet','e-wallet','voucher','game','transfer','withdrawal','limit'];
                foreach ($keywords as $k) if (str_contains($c, $k)) return true;
                return false;
            })($transaction->category);
            $balanceState = $meta['admin_balance_state'] ?? null; // debited | refunded | unknown
            $statusLog = $meta['admin_status_log'] ?? [];
        @endphp

        @if($overridable)
        <div class="td-card mb-3">
            <div class="td-card-header">
                <span>Override Status</span>
                <span style="font-size:10.5px; opacity:.7;">admin only</span>
            </div>
            <div style="padding: 14px;">
                <div style="font-size:11.5px; color:#6b7280; margin-bottom:10px; line-height:1.5;">
                    Ubah status transaksi secara manual.
                    <strong>Completed</strong> akan memotong saldo user (jika belum).
                    <strong>Failed</strong> akan mengembalikan saldo (jika belum).
                </div>

                @if($balanceState === 'debited')
                    <div style="font-size:11px; background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:6px 10px; border-radius:4px; margin-bottom:10px;">
                        <i class="fas fa-arrow-down me-1"></i> Saldo sudah dipotong
                    </div>
                @elseif($balanceState === 'refunded')
                    <div style="font-size:11px; background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; padding:6px 10px; border-radius:4px; margin-bottom:10px;">
                        <i class="fas fa-arrow-up me-1"></i> Saldo sudah dikembalikan
                    </div>
                @endif

                <form action="{{ route('admin.transactions.update-status', $transaction) }}" method="POST">
                    @csrf
                    <label style="font-size:11px; font-weight:600; color:#374151; text-transform:uppercase; letter-spacing:.04em; margin-bottom:4px; display:block;">Status Baru</label>
                    <select name="status" class="form-select form-select-sm mb-2" required style="font-size:12px;">
                        <option value="">-- Pilih --</option>
                        <option value="completed" {{ $transaction->status === 'completed' ? 'disabled' : '' }}>Completed (potong saldo)</option>
                        <option value="failed" {{ $transaction->status === 'failed' ? 'disabled' : '' }}>Failed (kembalikan saldo)</option>
                        <option value="pending" {{ $transaction->status === 'pending' ? 'disabled' : '' }}>Pending</option>
                    </select>

                    <label style="font-size:11px; font-weight:600; color:#374151; text-transform:uppercase; letter-spacing:.04em; margin-bottom:4px; display:block;">Alasan <span style="font-weight:400; color:#9ca3af;">(opsional)</span></label>
                    <input type="text" name="reason" maxlength="255" placeholder="cth: provider gagal, refund manual"
                           class="form-control form-control-sm mb-3" style="font-size:12px;">

                    <button type="submit" class="btn btn-sm w-100"
                            style="background:#111827; color:#fff; font-size:12px; font-weight:600; padding:8px 0;"
                            onclick="return confirm('Yakin ingin mengubah status transaksi ini? Saldo user akan disesuaikan.')">
                        <i class="fas fa-pen me-1"></i> Ubah Status
                    </button>
                </form>

                @if(!empty($statusLog))
                    <div style="margin-top:14px; padding-top:12px; border-top:1px solid #f3f4f6;">
                        <div style="font-size:10.5px; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.04em; margin-bottom:8px;">
                            Riwayat Override
                        </div>
                        @foreach(array_reverse($statusLog) as $entry)
                            <div style="font-size:11px; padding:6px 8px; background:#f9fafb; border-radius:4px; margin-bottom:6px; border:1px solid #f3f4f6;">
                                <div style="display:flex; justify-content:space-between; gap:8px;">
                                    <span style="color:#374151; font-weight:600;">
                                        {{ $entry['from_status'] ?? '?' }} → {{ $entry['to_status'] ?? '?' }}
                                    </span>
                                    <span style="color:#9ca3af;">
                                        {{ isset($entry['at']) ? \Carbon\Carbon::parse($entry['at'])->format('d M H:i') : '-' }}
                                    </span>
                                </div>
                                <div style="color:#6b7280; margin-top:2px;">
                                    oleh <strong>{{ $entry['admin_name'] ?? 'admin' }}</strong>
                                    @if(!empty($entry['balance_mutation']))
                                        — {{ $entry['balance_mutation'] === 'refund' ? 'refund saldo' : 'potong saldo' }}
                                    @endif
                                </div>
                                @if(!empty($entry['reason']))
                                    <div style="color:#6b7280; margin-top:2px; font-style:italic;">"{{ $entry['reason'] }}"</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Quick info --}}
        <div class="td-card">
            <div class="td-card-header">Metadata</div>
            <div>
                <div class="td-row">
                    <span class="lbl">DB ID</span>
                    <span class="val">{{ $transaction->id }}</span>
                </div>
                <div class="td-row">
                    <span class="lbl">User ID</span>
                    <span class="val">{{ $transaction->user_id ?? '-' }}</span>
                </div>
                @if($transaction->icon)
                <div class="td-row">
                    <span class="lbl">Icon</span>
                    <span class="val"><code class="td-code">{{ $transaction->icon }}</code></span>
                </div>
                @endif
                @if($transaction->callback_url)
                <div class="td-row">
                    <span class="lbl">Callback URL</span>
                    <span class="val" style="font-size: 10.5px;">{{ $transaction->callback_url }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
