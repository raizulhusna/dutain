@extends('admin.layouts.app')
@section('title', 'Laporan & Laba')
@section('breadcrumb')
<li class="breadcrumb-item active">Laporan & Laba</li>
@endsection

@php
    $money = fn ($v) => 'Rp ' . number_format((float) ($v ?? 0), 0, ',', '.');
    $shortMoney = function ($v) {
        $v = (float) ($v ?? 0);
        if (abs($v) >= 1_000_000_000) return 'Rp ' . number_format($v / 1_000_000_000, 1, ',', '.') . ' M';
        if (abs($v) >= 1_000_000) return 'Rp ' . number_format($v / 1_000_000, 1, ',', '.') . ' Jt';
        if (abs($v) >= 1_000) return 'Rp ' . number_format($v / 1_000, 0, ',', '.') . ' Rb';
        return 'Rp ' . number_format($v, 0, ',', '.');
    };
    $delta = function ($curr, $prev) {
        $curr = (float) $curr;
        $prev = (float) $prev;
        if ($prev == 0.0) {
            return $curr > 0 ? ['pct' => null, 'dir' => 'up', 'label' => 'baru'] : ['pct' => 0, 'dir' => 'flat', 'label' => '0%'];
        }
        $pct = (($curr - $prev) / $prev) * 100;
        return [
            'pct' => round($pct, 1),
            'dir' => $pct > 0.5 ? 'up' : ($pct < -0.5 ? 'down' : 'flat'),
            'label' => ($pct > 0 ? '+' : '') . round($pct, 1) . '%',
        ];
    };
@endphp

@section('content')

<style>
.rp-wrap { display: flex; flex-direction: column; gap: 14px; }

/* Filter bar */
.rp-filter {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    padding: 8px 12px;
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
}
.rp-filter form { display: contents; }
.rp-filter .form-select, .rp-filter .form-control {
    font-size: 12px;
    padding: 6px 10px;
    height: 32px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: #fff;
}
.rp-filter .form-select { padding-right: 28px; min-width: 130px; }
.rp-filter .rp-date { width: 140px; }
.rp-filter .rp-sep { color: #9ca3af; font-size: 12px; }
@media (max-width: 700px) {
    .rp-filter { flex-wrap: wrap; }
    .rp-filter .rp-date { flex: 1; min-width: 0; }
}

/* KPI cards */
.rp-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
@media (max-width: 1024px) { .rp-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 600px)  { .rp-grid { grid-template-columns: 1fr; } }

.rp-kpi {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-top: 3px solid #111827;
    border-radius: 8px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.rp-kpi.is-positive { border-top-color: #16a34a; }
.rp-kpi.is-warning  { border-top-color: #d97706; }
.rp-kpi.is-danger   { border-top-color: #dc2626; }
.rp-kpi.is-info     { border-top-color: #2563eb; }

.rp-kpi-lbl {
    font-size: 10.5px;
    font-weight: 700;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: .06em;
}
.rp-kpi-val {
    font-size: 19px;
    font-weight: 700;
    color: #111827;
    line-height: 1.2;
    margin-top: 2px;
}
.rp-kpi-sub { font-size: 10.5px; color: #9ca3af; margin-top: 2px; }
.rp-kpi-delta {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 4px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 700;
    background: #f3f4f6;
    color: #6b7280;
    width: fit-content;
}
.rp-kpi-delta.up   { background: #f0fdf4; color: #15803d; }
.rp-kpi-delta.down { background: #fef2f2; color: #dc2626; }

/* Cards */
.rp-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    overflow: hidden;
}
.rp-card-hdr {
    padding: 12px 16px;
    background: #111827;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
}
.rp-card-hdr .rp-hdr-meta { font-size: 10.5px; opacity: .75; font-weight: 500; text-transform: none; letter-spacing: 0; }
.rp-card-body { padding: 14px 16px; }

/* Tables */
.rp-table { font-size: 11.5px; width: 100%; }
.rp-table thead th {
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #6b7280;
    background: #f9fafb;
    padding: 8px 12px;
    border-bottom: 1px solid #e5e7eb;
}
.rp-table tbody td { padding: 9px 12px; border-bottom: 1px solid #f3f4f6; }
.rp-table tbody tr:last-child td { border-bottom: none; }
.rp-table tbody tr:hover td { background: #f9fafb; }

.rp-pill {
    display: inline-block;
    padding: 1px 8px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    border: 1px solid #e5e7eb;
    background: #f9fafb;
    color: #374151;
}
.rp-pill.green  { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
.rp-pill.red    { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
.rp-pill.yellow { background: #fef3c7; color: #92400e; border-color: #fde68a; }
.rp-pill.blue   { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }

.rp-empty {
    padding: 28px 18px;
    text-align: center;
    color: #9ca3af;
    font-size: 12px;
}

/* Chart sizing */
.rp-chart-wrap { position: relative; height: 290px; }
.rp-chart-wrap.small { height: 240px; }

.rp-row { display: grid; grid-template-columns: 2fr 1fr; gap: 14px; }
@media (max-width: 991px) { .rp-row { grid-template-columns: 1fr; } }

.rp-meta-line {
    font-size: 11.5px;
    color: #6b7280;
    background: #f9fafb;
    padding: 10px 14px;
    border-bottom: 1px solid #f3f4f6;
}
.rp-meta-line strong { color: #111827; font-weight: 700; }

.btn-rp-export {
    background: #111827;
    color: #fff;
    font-size: 11.5px;
    padding: 7px 14px;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-rp-export:hover { background: #1f2937; color: #fff; }
</style>

<div class="rp-wrap">

    {{-- ── Filter bar (single row) ── --}}
    <form action="{{ route('admin.reports.index') }}" method="GET" class="rp-filter">
        <select name="preset" class="form-select" onchange="this.closest('form').submit()">
            @foreach([
                'today' => 'Hari Ini',
                '7d' => '7 Hari Terakhir',
                '30d' => '30 Hari Terakhir',
                'this_month' => 'Bulan Ini',
                'last_month' => 'Bulan Lalu',
                'this_year' => 'Tahun Ini',
                'custom' => 'Kustom',
            ] as $key => $label)
                <option value="{{ $key }}" {{ $preset === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        <input type="date" name="from" class="form-control rp-date"
               value="{{ $startDate->format('Y-m-d') }}"
               onchange="this.form.preset.value='custom'; this.form.submit();">
        <span class="rp-sep">—</span>
        <input type="date" name="to" class="form-control rp-date"
               value="{{ $endDate->format('Y-m-d') }}"
               onchange="this.form.preset.value='custom'; this.form.submit();">

        <a href="{{ route('admin.reports.index', array_merge(request()->all(), ['export' => 'csv'])) }}"
           class="btn-rp-export" style="margin-left: auto;">
            <i class="fas fa-download"></i> Export CSV
        </a>
    </form>

    {{-- ── KPI Cards ── --}}
    @php
        $cards = [
            [
                'class' => 'is-info',
                'label' => 'Total Transaksi',
                'value' => number_format($current['transactions_count']),
                'sub' => 'Termasuk pending & gagal',
                'delta' => $delta($current['transactions_count'], $previous['transactions_count']),
            ],
            [
                'class' => 'is-positive',
                'label' => 'Total Deposit',
                'value' => $shortMoney($current['topup_total']),
                'sub' => number_format($current['topup_count']) . ' top-up sukses',
                'delta' => $delta($current['topup_total'], $previous['topup_total']),
            ],
            [
                'class' => 'is-positive',
                'label' => 'Estimasi Profit',
                'value' => $shortMoney($current['estimated_profit']),
                'sub' => 'Margin PPOB + fee transfer',
                'delta' => $delta($current['estimated_profit'], $previous['estimated_profit']),
            ],
            [
                'class' => '',
                'label' => 'Pengeluaran User',
                'value' => $shortMoney($current['expense_total']),
                'sub' => number_format($current['expense_count']) . ' transaksi sukses',
                'delta' => $delta($current['expense_total'], $previous['expense_total']),
            ],
            [
                'class' => 'is-danger',
                'label' => 'Refund / Gagal',
                'value' => $shortMoney($current['refund_total']),
                'sub' => number_format($current['refund_count']) . ' transaksi gagal',
                'delta' => $delta($current['refund_total'], $previous['refund_total']),
            ],
            [
                'class' => 'is-warning',
                'label' => 'Saldo Beredar',
                'value' => $shortMoney($current['outstanding_balance']),
                'sub' => 'Snapshot saat ini',
                'delta' => null,
            ],
            [
                'class' => 'is-info',
                'label' => 'User Aktif',
                'value' => number_format($current['active_users']),
                'sub' => number_format($current['new_users']) . ' user baru',
                'delta' => $delta($current['active_users'], $previous['active_users']),
            ],
            [
                'class' => '',
                'label' => 'Tingkat Sukses',
                'value' => $current['success_rate'] === null ? '—' : $current['success_rate'] . '%',
                'sub' => 'Transaksi pengeluaran',
                'delta' => $current['success_rate'] !== null && $previous['success_rate'] !== null
                    ? $delta($current['success_rate'], $previous['success_rate'])
                    : null,
            ],
        ];
    @endphp

    <div class="rp-grid">
        @foreach($cards as $c)
            <div class="rp-kpi {{ $c['class'] }}">
                <div class="rp-kpi-lbl">{{ $c['label'] }}</div>
                <div class="rp-kpi-val">{{ $c['value'] }}</div>
                <div class="rp-kpi-sub">{{ $c['sub'] }}</div>
                @if(!empty($c['delta']))
                    @php $d = $c['delta']; @endphp
                    <span class="rp-kpi-delta {{ $d['dir'] }}">
                        @if($d['dir'] === 'up')<i class="fas fa-arrow-up" style="font-size:9px;"></i>
                        @elseif($d['dir'] === 'down')<i class="fas fa-arrow-down" style="font-size:9px;"></i>
                        @else<i class="fas fa-minus" style="font-size:9px;"></i>@endif
                        {{ $d['label'] }}
                    </span>
                @endif
            </div>
        @endforeach
    </div>

    {{-- ── Charts row ── --}}
    <div class="rp-row">
        <div class="rp-card">
            <div class="rp-card-hdr">
                <span>Trend Transaksi</span>
                <span class="rp-hdr-meta">{{ ucfirst($trend['step']) }}</span>
            </div>
            <div class="rp-card-body">
                <div class="rp-chart-wrap">
                    <canvas id="rp-trend"></canvas>
                </div>
            </div>
        </div>

        <div class="rp-card">
            <div class="rp-card-hdr">
                <span>Distribusi Kategori</span>
                <span class="rp-hdr-meta">Top 10</span>
            </div>
            <div class="rp-card-body">
                <div class="rp-chart-wrap small">
                    <canvas id="rp-category"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Tables row ── --}}
    <div class="rp-row">

        <div class="rp-card">
            <div class="rp-card-hdr">
                <span>Top 10 Produk</span>
                <span class="rp-hdr-meta">Berdasarkan total transaksi sukses</span>
            </div>
            @if(empty($topProducts))
                <div class="rp-empty">Belum ada transaksi sukses pada periode ini.</div>
            @else
                <div class="table-responsive">
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th style="width:60%;">Produk</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topProducts as $p)
                                <tr>
                                    <td>
                                        <div style="font-weight:600; color:#111827;">{{ \Illuminate\Support\Str::limit($p['name'] ?? '-', 60) }}</div>
                                        <div style="font-size:10.5px; color:#9ca3af;">{{ $p['category'] ?? '—' }}</div>
                                    </td>
                                    <td class="text-end">{{ number_format($p['count']) }}</td>
                                    <td class="text-end" style="font-weight:600;">{{ $money($p['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="rp-card">
            <div class="rp-card-hdr">
                <span>Top 10 User</span>
                <span class="rp-hdr-meta">Heaviest spenders</span>
            </div>
            @if(empty($topUsers))
                <div class="rp-empty">Belum ada user transaksi pada periode ini.</div>
            @else
                <div class="table-responsive">
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th class="text-end">Trx</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topUsers as $u)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.users.show', $u['id']) }}"
                                           wire:navigate
                                           style="font-weight:600; color:#111827; text-decoration:none;">
                                            {{ \Illuminate\Support\Str::limit($u['name'] ?? '-', 30) }}
                                        </a>
                                        <div style="font-size:10.5px; color:#9ca3af; font-family:ui-monospace,monospace;">
                                            {{ $u['phone'] ?? '—' }}
                                        </div>
                                    </td>
                                    <td class="text-end">{{ number_format($u['count']) }}</td>
                                    <td class="text-end" style="font-weight:600;">{{ $money($u['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- ── Status & payment source row ── --}}
    <div class="rp-row">

        <div class="rp-card">
            <div class="rp-card-hdr">
                <span>Status Transaksi</span>
                <span class="rp-hdr-meta">{{ count($statusBreakdown) }} status</span>
            </div>
            @if(empty($statusBreakdown))
                <div class="rp-empty">Belum ada data.</div>
            @else
                <div class="table-responsive">
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($statusBreakdown as $s)
                                @php
                                    $pillClass = match($s['status'] ?? '') {
                                        'completed' => 'green',
                                        'pending' => 'yellow',
                                        'failed' => 'red',
                                        'expired' => 'red',
                                        default => 'blue',
                                    };
                                @endphp
                                <tr>
                                    <td><span class="rp-pill {{ $pillClass }}">{{ $s['status'] ?? '—' }}</span></td>
                                    <td class="text-end">{{ number_format($s['count']) }}</td>
                                    <td class="text-end">{{ $money($s['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="rp-card">
            <div class="rp-card-hdr">
                <span>Sumber Pembayaran</span>
                <span class="rp-hdr-meta">Saldo vs Limit</span>
            </div>
            @if(empty($paymentSourceBreakdown))
                <div class="rp-empty">Belum ada data.</div>
            @else
                <div class="table-responsive">
                    <table class="rp-table">
                        <thead>
                            <tr>
                                <th>Sumber</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($paymentSourceBreakdown as $row)
                                @php
                                    $cls = ($row['source'] ?? '') === 'limit' ? 'yellow' : 'blue';
                                @endphp
                                <tr>
                                    <td><span class="rp-pill {{ $cls }}">{{ ucfirst($row['source'] ?? '—') }}</span></td>
                                    <td class="text-end">{{ number_format($row['count']) }}</td>
                                    <td class="text-end" style="font-weight:600;">{{ $money($row['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- ── Detail breakdown by category ── --}}
    <div class="rp-card">
        <div class="rp-card-hdr">
            <span>Breakdown Kategori</span>
            <span class="rp-hdr-meta">Sukses · {{ count($categoryBreakdown) }} kategori</span>
        </div>
        @if(empty($categoryBreakdown))
            <div class="rp-empty">Belum ada transaksi sukses pada periode ini.</div>
        @else
            <div class="table-responsive">
                <table class="rp-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>Tipe</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Total</th>
                            <th class="text-end" style="width:25%;">Distribusi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $maxTotal = collect($categoryBreakdown)->max('total') ?: 1;
                        @endphp
                        @foreach($categoryBreakdown as $row)
                            @php
                                $pct = ($row['total'] / $maxTotal) * 100;
                            @endphp
                            <tr>
                                <td style="font-weight:600; color:#111827;">{{ $row['category'] ?? '—' }}</td>
                                <td>
                                    <span class="rp-pill {{ ($row['type'] ?? '') === 'income' ? 'green' : 'red' }}">
                                        {{ ($row['type'] ?? '') === 'income' ? 'Masuk' : 'Keluar' }}
                                    </span>
                                </td>
                                <td class="text-end">{{ number_format($row['count']) }}</td>
                                <td class="text-end" style="font-weight:600;">{{ $money($row['total']) }}</td>
                                <td>
                                    <div style="height:6px; background:#f3f4f6; border-radius:3px; overflow:hidden;">
                                        <div style="height:100%; width:{{ $pct }}%; background:#111827; border-radius:3px;"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>

@push('js')
<script>
(function () {
    const trendData = @json($trend);
    const categoryData = @json(collect($categoryBreakdown)->take(10));

    const fmtIDR = (v) => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

    // ── Trend line chart ──
    const trendCanvas = document.getElementById('rp-trend');
    if (trendCanvas && trendData.labels.length) {
        new Chart(trendCanvas, {
            type: 'line',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'Top-up',
                        data: trendData.topup,
                        borderColor: '#16a34a',
                        backgroundColor: 'rgba(22,163,74,0.08)',
                        fill: true,
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 2,
                    },
                    {
                        label: 'Pengeluaran',
                        data: trendData.expense,
                        borderColor: '#dc2626',
                        backgroundColor: 'rgba(220,38,38,0.08)',
                        fill: true,
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 2,
                    },
                    {
                        label: 'Pemasukan',
                        data: trendData.income,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37,99,235,0.08)',
                        fill: false,
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { font: { size: 11 }, boxWidth: 10 } },
                    tooltip: {
                        callbacks: { label: (ctx) => ctx.dataset.label + ': ' + fmtIDR(ctx.parsed.y) },
                    },
                },
                scales: {
                    x: { ticks: { font: { size: 10 }, maxRotation: 0, autoSkip: true } },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: { size: 10 },
                            callback: (v) => v >= 1000000 ? (v / 1000000).toFixed(1) + 'jt' : (v >= 1000 ? (v / 1000).toFixed(0) + 'rb' : v),
                        },
                        grid: { color: '#f3f4f6' },
                    },
                },
            },
        });
    }

    // ── Category doughnut ──
    const catCanvas = document.getElementById('rp-category');
    if (catCanvas && categoryData.length) {
        const palette = ['#111827', '#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c'];
        new Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: categoryData.map((c) => (c.category || '—') + (c.type === 'income' ? ' (in)' : '')),
                datasets: [{
                    data: categoryData.map((c) => Number(c.total) || 0),
                    backgroundColor: palette,
                    borderWidth: 1,
                    borderColor: '#fff',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { font: { size: 10 }, boxWidth: 10 } },
                    tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + fmtIDR(ctx.parsed) } },
                },
            },
        });
    }
})();
</script>
@endpush

@endsection
