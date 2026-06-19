@extends('admin.layouts.app')
@section('title', 'Dashboard')

@section('content')
{{-- Stats Cards --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info stat-card">
            <div class="inner">
                <h3>{{ number_format($totalUsers) }}</h3>
                <p>Total Pengguna</p>
            </div>
            <div class="icon"><i class="fas fa-users"></i></div>
            <a href="{{ route('admin.users.index') }}" class="small-box-footer">Lihat semua <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success stat-card">
            <div class="inner">
                <h3>Rp {{ number_format($revenueToday, 0, ',', '.') }}</h3>
                <p>Transaksi Hari Ini ({{ $totalTransactionsToday }})</p>
            </div>
            <div class="icon"><i class="fas fa-chart-line"></i></div>
            <a href="{{ route('admin.transactions.index') }}" class="small-box-footer">Lihat semua <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning stat-card">
            <div class="inner">
                <h3>{{ $pendingKyc }}</h3>
                <p>KYC Menunggu</p>
            </div>
            <div class="icon"><i class="fas fa-id-card"></i></div>
            <a href="{{ route('admin.kyc.index') }}" class="small-box-footer">Review <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger stat-card">
            <div class="inner">
                <h3>{{ $pendingQris }}</h3>
                <p>QRIS Menunggu</p>
            </div>
            <div class="icon"><i class="fas fa-qrcode"></i></div>
            <a href="{{ route('admin.qris.index') }}" class="small-box-footer">Review <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>

{{-- Second row --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-wallet"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Saldo User</span>
                <span class="info-box-number">Rp {{ number_format($totalBalance, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="info-box">
            <span class="info-box-icon bg-teal"><i class="fas fa-qrcode"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Saldo QRIS</span>
                <span class="info-box-number">Rp {{ number_format($totalQrisBalance, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="info-box">
            <span class="info-box-icon bg-olive"><i class="fas fa-arrow-up"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Top-up Bulan Ini</span>
                <span class="info-box-number">Rp {{ number_format($totalTopupsMonth, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="info-box">
            <span class="info-box-icon bg-purple"><i class="fas fa-money-bill-wave"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Revenue Bulan Ini</span>
                <span class="info-box-number">Rp {{ number_format($revenueMonth, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>

{{-- Charts Row --}}
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header border-0">
                <h3 class="card-title">Transaksi 30 Hari Terakhir</h3>
            </div>
            <div class="card-body">
                <canvas id="transactionChart" height="300"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header border-0">
                <h3 class="card-title">Distribusi Level</h3>
            </div>
            <div class="card-body">
                <canvas id="levelChart" height="300"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Recent & Categories --}}
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header border-0">
                <h3 class="card-title">Transaksi Terbaru</h3>
                <div class="card-tools">
                    <a href="{{ route('admin.transactions.index') }}" class="btn btn-tool btn-sm"><i class="fas fa-list"></i></a>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped table-sm">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Nama</th>
                            <th>Tipe</th>
                            <th>Jumlah</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentTransactions as $tx)
                        <tr>
                            <td>{{ $tx->user->name ?? '-' }}</td>
                            <td>{{ Str::limit($tx->name, 30) }}</td>
                            <td>
                                <span class="badge badge-{{ $tx->type === 'income' ? 'success' : 'danger' }}">
                                    {{ $tx->type === 'income' ? 'Masuk' : 'Keluar' }}
                                </span>
                            </td>
                            <td>Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                            <td>{{ $tx->created_at->diffForHumans() }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header border-0">
                <h3 class="card-title">Top Kategori</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm">
                    <thead><tr><th>Kategori</th><th>Jml</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach($topCategories as $cat)
                        <tr>
                            <td>{{ $cat->category }}</td>
                            <td>{{ $cat->count }}</td>
                            <td>Rp {{ number_format($cat->total, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Transaction Chart
    const chartData = @json($chartData);
    new Chart(document.getElementById('transactionChart'), {
        type: 'bar',
        data: {
            labels: chartData.map(d => d.date),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: chartData.map(d => d.income),
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Pengeluaran',
                    data: chartData.map(d => d.expense),
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => 'Rp ' + v.toLocaleString('id-ID') } }
            },
            plugins: {
                tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': Rp ' + ctx.raw.toLocaleString('id-ID') } }
            }
        }
    });

    // Level Chart
    const levelData = @json($levelDistribution);
    const levelColors = { bronze: '#CD7F32', silver: '#C0C0C0', gold: '#FFD700', platinum: '#E5E4E2' };
    new Chart(document.getElementById('levelChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(levelData).map(l => l.charAt(0).toUpperCase() + l.slice(1)),
            datasets: [{
                data: Object.values(levelData),
                backgroundColor: Object.keys(levelData).map(l => levelColors[l] || '#6c757d'),
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
});
</script>
@endpush
