@extends('admin.layouts.app')
@section('title', 'Transaksi')
@section('breadcrumb')
<li class="breadcrumb-item active">Transaksi</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Riwayat Transaksi</h3>
        <div class="card-tools">
            <form action="" method="GET" class="form-inline">
                <select name="type" class="form-control form-control-sm mr-1" onchange="this.form.submit()">
                    <option value="">Semua Tipe</option>
                    <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>Pemasukan</option>
                    <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Pengeluaran</option>
                </select>
                <select name="category" class="form-control form-control-sm mr-1" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" class="form-control form-control-sm mr-1" value="{{ request('date_from') }}" onchange="this.form.submit()">
                <input type="date" name="date_to" class="form-control form-control-sm mr-1" value="{{ request('date_to') }}" onchange="this.form.submit()">
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control" placeholder="Cari..." value="{{ request('search') }}">
                    <div class="input-group-append">
                        <button class="btn btn-default" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Tipe</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Order ID</th>
                        <th>Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $tx)
                    <tr>
                        <td>{{ $tx->id }}</td>
                        <td>
                            @if($tx->user)
                                <a href="{{ route('admin.users.show', $tx->user) }}">{{ $tx->user->name }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ Str::limit($tx->name, 35) }}</td>
                        <td><span class="badge badge-light">{{ $tx->category ?? '-' }}</span></td>
                        <td>
                            <span class="badge badge-{{ $tx->type === 'income' ? 'success' : 'danger' }}">
                                {{ $tx->type === 'income' ? 'Masuk' : 'Keluar' }}
                            </span>
                        </td>
                        <td>Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                        <td>
                            @php
                                $sColors = ['completed' => 'success', 'pending' => 'warning', 'failed' => 'danger'];
                            @endphp
                            <span class="badge badge-{{ $sColors[$tx->status ?? ''] ?? 'secondary' }}">{{ ucfirst($tx->status ?? '-') }}</span>
                        </td>
                        <td><code>{{ $tx->order_id ?? '-' }}</code></td>
                        <td>{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <a
                                href="{{ route('admin.transactions.show', $tx) }}"
                                class="btn btn-xs btn-info js-tx-detail-link"
                                data-loading-label="Membuka"
                            ><i class="fas fa-eye"></i></a>
                            @if($tx->category === 'withdrawal' && $tx->status === 'pending')
                                <form action="{{ route('admin.transactions.approve-withdrawal', $tx) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('Setujui penarikan ini?')">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.transactions.reject-withdrawal', $tx) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm('Tolak penarikan ini?')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer">{{ $transactions->appends(request()->query())->links() }}</div>
</div>
@endsection

@push('css')
<style>
    .tx-loading-overlay {
        position: fixed;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        background: rgba(15, 23, 42, 0.32);
        backdrop-filter: blur(2px);
        z-index: 1055;
        padding: 1rem;
    }

    .tx-loading-overlay.is-visible {
        display: flex;
    }

    .tx-loading-card {
        width: min(420px, 100%);
        border-radius: 12px;
        background: #ffffff;
        box-shadow: 0 12px 48px rgba(15, 23, 42, 0.18);
        padding: 1rem 1rem 0.9rem;
        border: 1px solid #e2e8f0;
    }

    .tx-loading-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 0.5rem;
    }

    .tx-loading-sub {
        font-size: 0.82rem;
        color: #64748b;
        margin-bottom: 0.65rem;
    }

    .tx-loading-track {
        position: relative;
        height: 6px;
        border-radius: 999px;
        overflow: hidden;
        background: #dbeafe;
    }

    .tx-loading-bar {
        width: 45%;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #60a5fa, #2563eb);
        animation: tx-load-slide 1s ease-in-out infinite;
    }

    .js-tx-detail-link.is-loading {
        pointer-events: none;
        opacity: 0.85;
    }

    .js-tx-detail-link .loading-text {
        display: none;
        margin-left: 0.25rem;
        animation: tx-text-pulse 1s ease-in-out infinite;
    }

    .js-tx-detail-link.is-loading .loading-text {
        display: inline;
    }

    @keyframes tx-load-slide {
        0% { transform: translateX(-120%); }
        100% { transform: translateX(240%); }
    }

    @keyframes tx-text-pulse {
        0%, 100% { opacity: 0.45; }
        50% { opacity: 1; }
    }
</style>
@endpush

@push('js')
<script>
    (function () {
        const links = document.querySelectorAll('.js-tx-detail-link');
        if (!links.length) return;

        const overlay = document.createElement('div');
        overlay.className = 'tx-loading-overlay';
        overlay.innerHTML = `
            <div class="tx-loading-card" role="status" aria-live="polite" aria-label="Memuat detail transaksi">
                <div class="tx-loading-title">Mengambil detail transaksi</div>
                <div class="tx-loading-sub">Menyiapkan halaman, mohon tunggu sebentar.</div>
                <div class="tx-loading-track"><div class="tx-loading-bar"></div></div>
            </div>
        `;
        document.body.appendChild(overlay);

        let isRedirecting = false;

        links.forEach((link) => {
            const label = link.getAttribute('data-loading-label') || 'Membuka';
            link.insertAdjacentHTML('beforeend', `<span class="loading-text">${label}...</span>`);

            link.addEventListener('click', function (event) {
                if (isRedirecting) {
                    event.preventDefault();
                    return;
                }

                isRedirecting = true;
                event.preventDefault();

                links.forEach((node) => node.classList.add('is-loading'));
                overlay.classList.add('is-visible');

                // Small delay so users can see feedback before page transition.
                setTimeout(() => {
                    window.location.href = this.href;
                }, 180);
            });
        });
    })();
</script>
@endpush
