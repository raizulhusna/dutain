<div>

{{-- ── Header Row ── --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <p class="text-muted mb-0" style="font-size:.8125rem">
            <i class="fas fa-calendar-alt me-1"></i> {{ now()->translatedFormat('l, d F Y') }}
        </p>
    </div>
    <button class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2"
            wire:click="refresh" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="refresh"><i class="fas fa-sync-alt"></i> Perbarui</span>
        <span wire:loading wire:target="refresh">
            <span class="spinner-border spinner-border-sm"></span> Memperbarui...
        </span>
    </button>
</div>

{{-- ══════════════════════════════════════════════
     ROW 1 — Stat Cards
══════════════════════════════════════════════ --}}
<div class="row g-3 mb-3">

    {{-- Total Pengguna --}}
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 h-100" style="border-radius:14px; box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:46px;height:46px;background:rgba(37,99,235,.1)">
                        <i class="fas fa-users" style="color:#2563EB;font-size:1.1rem"></i>
                    </div>
                    <span class="badge rounded-pill" style="background:#EFF6FF;color:#2563EB;font-size:.75rem">Pengguna</span>
                </div>
                <div class="fw-bold" style="font-size:1.75rem;line-height:1;color:#0F172A">
                    {{ number_format($totalUsers) }}
                </div>
                <p class="text-muted mb-2" style="font-size:.8125rem">Total Pengguna</p>
                <a href="{{ route('admin.users.index') }}" wire:navigate
                   class="text-decoration-none d-flex align-items-center gap-1"
                   style="font-size:.8rem;color:#2563EB;font-weight:500">
                    Lihat semua <i class="fas fa-arrow-right" style="font-size:.7rem"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- Revenue Hari Ini --}}
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 h-100" style="border-radius:14px; box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:46px;height:46px;background:rgba(22,163,74,.1)">
                        <i class="fas fa-chart-line" style="color:#16A34A;font-size:1.1rem"></i>
                    </div>
                    <span class="badge rounded-pill" style="background:#F0FDF4;color:#16A34A;font-size:.75rem">
                        {{ $totalTransactionsToday }} transaksi
                    </span>
                </div>
                <div class="fw-bold" style="font-size:1.35rem;line-height:1.1;color:#0F172A">
                    Rp {{ number_format($revenueToday, 0, ',', '.') }}
                </div>
                <p class="text-muted mb-2" style="font-size:.8125rem">Revenue Hari Ini</p>
                <a href="{{ route('admin.transactions.index') }}" wire:navigate
                   class="text-decoration-none d-flex align-items-center gap-1"
                   style="font-size:.8rem;color:#16A34A;font-weight:500">
                    Lihat transaksi <i class="fas fa-arrow-right" style="font-size:.7rem"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- KYC Menunggu --}}
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 h-100" style="border-radius:14px; box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:46px;height:46px;background:rgba(217,119,6,.1)">
                        <i class="fas fa-id-card" style="color:#D97706;font-size:1.1rem"></i>
                    </div>
                    @if($pendingKyc > 0)
                        <span class="badge rounded-pill bg-warning text-dark" style="font-size:.75rem">Perlu review</span>
                    @endif
                </div>
                <div class="fw-bold" style="font-size:1.75rem;line-height:1;color:#0F172A">
                    {{ $pendingKyc }}
                </div>
                <p class="text-muted mb-2" style="font-size:.8125rem">KYC Menunggu</p>
                <a href="{{ route('admin.kyc.index') }}" wire:navigate
                   class="text-decoration-none d-flex align-items-center gap-1"
                   style="font-size:.8rem;color:#D97706;font-weight:500">
                    Review sekarang <i class="fas fa-arrow-right" style="font-size:.7rem"></i>
                </a>
            </div>
        </div>
    </div>

    {{-- QRIS Menunggu --}}
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0 h-100" style="border-radius:14px; box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-body p-4">
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center"
                         style="width:46px;height:46px;background:rgba(220,38,38,.1)">
                        <i class="fas fa-qrcode" style="color:#DC2626;font-size:1.1rem"></i>
                    </div>
                    @if($pendingQris > 0)
                        <span class="badge rounded-pill bg-danger" style="font-size:.75rem">Perlu review</span>
                    @endif
                </div>
                <div class="fw-bold" style="font-size:1.75rem;line-height:1;color:#0F172A">
                    {{ $pendingQris }}
                </div>
                <p class="text-muted mb-2" style="font-size:.8125rem">QRIS Menunggu</p>
                <a href="{{ route('admin.qris.index') }}" wire:navigate
                   class="text-decoration-none d-flex align-items-center gap-1"
                   style="font-size:.8rem;color:#DC2626;font-weight:500">
                    Review sekarang <i class="fas fa-arrow-right" style="font-size:.7rem"></i>
                </a>
            </div>
        </div>
    </div>

</div>{{-- /row 1 --}}

{{-- ══════════════════════════════════════════════
     ROW 2 — Info Saldo & Keuangan
══════════════════════════════════════════════ --}}
<div class="row g-3 mb-3">

    @php
        $infos = [
            ['label' => 'Total Saldo User',    'value' => 'Rp '.number_format($totalBalance, 0, ',', '.'),    'icon' => 'fa-wallet',       'color' => '#2563EB', 'bg' => 'rgba(37,99,235,.1)'],
            ['label' => 'Total Saldo QRIS',    'value' => 'Rp '.number_format($totalQrisBalance, 0, ',', '.'), 'icon' => 'fa-qrcode',       'color' => '#0891B2', 'bg' => 'rgba(8,145,178,.1)'],
            ['label' => 'Top-up Bulan Ini',    'value' => 'Rp '.number_format($totalTopupsMonth, 0, ',', '.'), 'icon' => 'fa-arrow-circle-up', 'color' => '#16A34A', 'bg' => 'rgba(22,163,74,.1)'],
            ['label' => 'Revenue Bulan Ini',   'value' => 'Rp '.number_format($revenueMonth, 0, ',', '.'),    'icon' => 'fa-money-bill-wave', 'color' => '#7C3AED', 'bg' => 'rgba(124,58,237,.1)'],
        ];
    @endphp

    @foreach($infos as $info)
    <div class="col-xl-3 col-sm-6">
        <div class="card border-0" style="border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-body p-3 d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                     style="width:44px;height:44px;background:{{ $info['bg'] }}">
                    <i class="fas {{ $info['icon'] }}" style="color:{{ $info['color'] }};font-size:1rem"></i>
                </div>
                <div class="min-width-0">
                    <p class="text-muted mb-0" style="font-size:.75rem">{{ $info['label'] }}</p>
                    <p class="fw-bold mb-0" style="font-size:.9375rem;color:#0F172A;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        {{ $info['value'] }}
                    </p>
                </div>
            </div>
        </div>
    </div>
    @endforeach

</div>{{-- /row 2 --}}

{{-- ══════════════════════════════════════════════
     ROW 3 — Charts
══════════════════════════════════════════════ --}}
<div class="row g-3 mb-3">

    {{-- Bar Chart --}}
    <div class="col-lg-8">
        <div class="card border-0" style="border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-header d-flex align-items-center justify-content-between" style="border-radius:14px 14px 0 0">
                <h6 class="mb-0 fw-semibold" style="font-size:.9rem">Transaksi 30 Hari Terakhir</h6>
                <div class="d-flex gap-3" style="font-size:.75rem">
                    <span class="d-flex align-items-center gap-1">
                        <span style="width:10px;height:10px;border-radius:2px;background:rgba(34,197,94,.7);display:inline-block"></span> Pemasukan
                    </span>
                    <span class="d-flex align-items-center gap-1">
                        <span style="width:10px;height:10px;border-radius:2px;background:rgba(239,68,68,.7);display:inline-block"></span> Pengeluaran
                    </span>
                </div>
            </div>
            <div class="card-body p-3" wire:ignore>
                <canvas id="transactionChart" style="height:260px;max-height:260px"></canvas>
            </div>
        </div>
    </div>

    {{-- Donut Chart --}}
    <div class="col-lg-4">
        <div class="card border-0 h-100" style="border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-header" style="border-radius:14px 14px 0 0">
                <h6 class="mb-0 fw-semibold" style="font-size:.9rem">Distribusi Level Pengguna</h6>
            </div>
            <div class="card-body p-3 d-flex align-items-center justify-content-center" wire:ignore>
                <canvas id="levelChart" style="height:220px;max-height:220px"></canvas>
            </div>
        </div>
    </div>

</div>{{-- /row 3 --}}

{{-- ══════════════════════════════════════════════
     ROW 4 — Tables
══════════════════════════════════════════════ --}}
<div class="row g-3">

    {{-- Recent Transactions --}}
    <div class="col-lg-8">
        <div class="card border-0" style="border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-header d-flex align-items-center justify-content-between" style="border-radius:14px 14px 0 0">
                <h6 class="mb-0 fw-semibold" style="font-size:.9rem">Transaksi Terbaru</h6>
                <a href="{{ route('admin.transactions.index') }}" wire:navigate
                   class="btn btn-sm text-decoration-none"
                   style="font-size:.75rem;color:#2563EB;background:#EFF6FF;border:none;border-radius:8px;padding:.3rem .75rem">
                    Lihat semua <i class="fas fa-arrow-right ms-1" style="font-size:.65rem"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size:.8375rem">
                        <thead style="background:#F8FAFC">
                            <tr>
                                <th class="px-4 py-3 fw-semibold text-muted border-0" style="font-size:.75rem;letter-spacing:.03em;text-transform:uppercase">User</th>
                                <th class="py-3 fw-semibold text-muted border-0" style="font-size:.75rem;letter-spacing:.03em;text-transform:uppercase">Transaksi</th>
                                <th class="py-3 fw-semibold text-muted border-0" style="font-size:.75rem;letter-spacing:.03em;text-transform:uppercase">Tipe</th>
                                <th class="py-3 fw-semibold text-muted border-0" style="font-size:.75rem;letter-spacing:.03em;text-transform:uppercase">Jumlah</th>
                                <th class="pe-4 py-3 fw-semibold text-muted border-0" style="font-size:.75rem;letter-spacing:.03em;text-transform:uppercase">Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentTransactions as $tx)
                            <tr>
                                <td class="px-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                                             style="width:30px;height:30px;background:#EFF6FF;color:#2563EB;font-size:.7rem;font-weight:700">
                                            {{ strtoupper(substr($tx['user_name'], 0, 1)) }}
                                        </div>
                                        <span class="fw-medium">{{ $tx['user_name'] }}</span>
                                    </div>
                                </td>
                                <td class="text-muted" style="max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    {{ $tx['name'] }}
                                </td>
                                <td>
                                    @if($tx['type'] === 'income')
                                        <span class="badge rounded-pill" style="background:#F0FDF4;color:#16A34A;font-size:.75rem">
                                            <i class="fas fa-arrow-up me-1" style="font-size:.65rem"></i> Masuk
                                        </span>
                                    @else
                                        <span class="badge rounded-pill" style="background:#FEF2F2;color:#DC2626;font-size:.75rem">
                                            <i class="fas fa-arrow-down me-1" style="font-size:.65rem"></i> Keluar
                                        </span>
                                    @endif
                                </td>
                                <td class="fw-semibold" style="color:#0F172A">
                                    Rp {{ number_format($tx['amount'], 0, ',', '.') }}
                                </td>
                                <td class="pe-4 text-muted" style="white-space:nowrap;font-size:.775rem">
                                    {{ $tx['created_at'] }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5" style="font-size:.875rem">
                                    <i class="fas fa-inbox mb-2 d-block" style="font-size:2rem;opacity:.3"></i>
                                    Belum ada transaksi
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Kategori --}}
    <div class="col-lg-4">
        <div class="card border-0 h-100" style="border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.06)">
            <div class="card-header" style="border-radius:14px 14px 0 0">
                <h6 class="mb-0 fw-semibold" style="font-size:.9rem">Top Kategori</h6>
            </div>
            <div class="card-body p-0">
                @forelse($topCategories as $i => $cat)
                <div class="d-flex align-items-center px-4 py-3 {{ !$loop->last ? 'border-bottom' : '' }}"
                     style="border-color:#F1F5F9!important">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 me-3"
                         style="width:32px;height:32px;background:#F1F5F9;font-size:.8rem;font-weight:700;color:#64748B">
                        {{ $i + 1 }}
                    </div>
                    <div class="flex-grow-1 min-width-0">
                        <p class="fw-medium mb-0 text-truncate" style="font-size:.8375rem;color:#0F172A">
                            {{ $cat['category'] }}
                        </p>
                        <p class="text-muted mb-0" style="font-size:.75rem">{{ $cat['count'] }} transaksi</p>
                    </div>
                    <div class="text-end ms-3 flex-shrink-0">
                        <p class="fw-semibold mb-0" style="font-size:.8375rem;color:#0F172A">
                            Rp {{ number_format($cat['total'], 0, ',', '.') }}
                        </p>
                    </div>
                </div>
                @empty
                <div class="text-center text-muted py-5" style="font-size:.875rem">
                    <i class="fas fa-folder-open mb-2 d-block" style="font-size:2rem;opacity:.3"></i>
                    Tidak ada data
                </div>
                @endforelse
            </div>
        </div>
    </div>

</div>{{-- /row 4 --}}

</div>{{-- /root div --}}

@push('js')
<script>
(function () {
    'use strict';

    const levelColors = { bronze:'#CD7F32', silver:'#CBD5E0', gold:'#F6C90E', platinum:'#94A3B8' };
    let txChart = null;
    let lvChart = null;

    function buildCharts(chartData, levelData) {
        const txEl = document.getElementById('transactionChart');
        const lvEl = document.getElementById('levelChart');

        if (txChart) { txChart.destroy(); txChart = null; }
        if (lvChart) { lvChart.destroy(); lvChart = null; }

        if (txEl && chartData.length) {
            txChart = new Chart(txEl, {
                type: 'bar',
                data: {
                    labels: chartData.map(d => d.date),
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: chartData.map(d => d.income),
                            backgroundColor: 'rgba(34,197,94,.7)',
                            borderColor: 'rgba(34,197,94,1)',
                            borderWidth: 1,
                            borderRadius: 4,
                        },
                        {
                            label: 'Pengeluaran',
                            data: chartData.map(d => d.expense),
                            backgroundColor: 'rgba(239,68,68,.65)',
                            borderColor: 'rgba(239,68,68,1)',
                            borderWidth: 1,
                            borderRadius: 4,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': Rp ' + Number(ctx.raw).toLocaleString('id-ID') } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 11 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 10 } },
                        y: { beginAtZero: true, grid: { color: '#F1F5F9' }, ticks: { font: { size: 11 }, callback: v => 'Rp ' + (v/1000).toFixed(0) + 'k' } },
                    },
                },
            });
        }

        if (lvEl && Object.keys(levelData).length) {
            const labels = Object.keys(levelData);
            lvChart = new Chart(lvEl, {
                type: 'doughnut',
                data: {
                    labels: labels.map(l => l.charAt(0).toUpperCase() + l.slice(1)),
                    datasets: [{
                        data: Object.values(levelData),
                        backgroundColor: labels.map(l => levelColors[l.toLowerCase()] || '#94A3B8'),
                        borderWidth: 2,
                        borderColor: '#fff',
                        hoverOffset: 4,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: { legend: { position: 'bottom', labels: { padding: 12, font: { size: 11 } } } },
                },
            });
        }
    }

    const CD = @json($chartData);
    const LD = @json($levelDistribution);

    function initDashboardCharts() { buildCharts(CD, LD); }

    document.addEventListener('DOMContentLoaded', initDashboardCharts);
    document.addEventListener('livewire:navigated', initDashboardCharts);

    document.addEventListener('livewire:init', function () {
        Livewire.on('chartsRefreshed', ({ chartData, levelDistribution }) => {
            buildCharts(chartData, levelDistribution);
        });
    });
})();
</script>
@endpush
