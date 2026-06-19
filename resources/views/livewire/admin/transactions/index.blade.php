<div>

@section('breadcrumb')
<li class="breadcrumb-item active">Transaksi</li>
@endsection

{{-- Summary Cards --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap gap-3 align-items-center">
            <div wire:click="$set('status', '')" style="cursor:pointer; padding:6px 14px; border-radius:8px; border:2px solid {{ $status === '' ? '#111827' : 'transparent' }}; background:#f8fafc;">
                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#6b7280;">Semua</div>
                <div style="font-size:18px; font-weight:800; color:#111827;">{{ number_format($countAll) }}</div>
            </div>
            <div wire:click="$set('status', 'completed')" style="cursor:pointer; padding:6px 14px; border-radius:8px; border:2px solid {{ $status === 'completed' ? '#16a34a' : 'transparent' }}; background:#f0fdf4;">
                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#16a34a;">Sukses</div>
                <div style="font-size:18px; font-weight:800; color:#16a34a;">{{ number_format($countCompleted) }}</div>
            </div>
            <div wire:click="$set('status', 'pending')" style="cursor:pointer; padding:6px 14px; border-radius:8px; border:2px solid {{ $status === 'pending' ? '#d97706' : 'transparent' }}; background:#fffbeb;">
                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#d97706;">Pending</div>
                <div style="font-size:18px; font-weight:800; color:#d97706;">{{ number_format($countPending) }}</div>
            </div>
            <div wire:click="$set('status', 'refund')" style="cursor:pointer; padding:6px 14px; border-radius:8px; border:2px solid {{ $status === 'refund' ? '#4f46e5' : 'transparent' }}; background:#eef2ff;">
                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#4f46e5;">Refund</div>
                <div style="font-size:18px; font-weight:800; color:#4f46e5;">{{ number_format($countRefund) }}</div>
            </div>
            <div wire:click="$set('status', 'failed')" style="cursor:pointer; padding:6px 14px; border-radius:8px; border:2px solid {{ $status === 'failed' ? '#dc2626' : 'transparent' }}; background:#fef2f2;">
                <div style="font-size:10px; font-weight:700; text-transform:uppercase; color:#dc2626;">Failed</div>
                <div style="font-size:18px; font-weight:800; color:#dc2626;">{{ number_format($countFailed) }}</div>
            </div>
            <div class="ms-auto">
                <button wire:click="downloadCsv" class="dt-btn" style="padding:5px 12px !important;">
                    <i class="fas fa-download" style="font-size:10px;"></i> Download CSV
                </button>
            </div>
        </div>
    </div>
</div>

<x-admin.data-table
    title="Riwayat Transaksi"
    :paginator="$transactions"
    :col-count="12"
    search-placeholder="Cari ID transaksi, nama, produk, user..."
>
    <x-slot:filters>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="type" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Tipe</option>
                <option value="income">Pemasukan</option>
                <option value="expense">Pengeluaran</option>
            </select>
        </div>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="category" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-sm-2 col-md-2">
            <select wire:model.live="status" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Status</option>
                <option value="completed">Sukses</option>
                <option value="pending">Pending</option>
                <option value="refund">Refund</option>
                <option value="failed">Failed</option>
            </select>
        </div>
        <div class="col-6 col-sm-2 col-md-2">
            <select wire:model.live="paymentSource" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Sumber</option>
                <option value="saldo">Saldo</option>
                <option value="limit">Limit</option>
            </select>
        </div>
        <div class="col-6 col-sm-2 col-md-2">
            <input type="date" wire:model.live="dateFrom"
                   class="form-control form-control-sm" style="font-size:11.5px;">
        </div>
        <div class="col-6 col-sm-2 col-md-2">
            <input type="date" wire:model.live="dateTo"
                   class="form-control form-control-sm" style="font-size:11.5px;">
        </div>
    </x-slot:filters>

    @if($search || $type || $category || $status || $paymentSource || $dateFrom || $dateTo)
    <x-slot:resetLink>
        <a href="#" wire:click.prevent="resetFilters" style="font-size:11px; color:#ef4444; text-decoration:none;">
            <i class="fas fa-undo" style="font-size:9px;"></i> Reset filter
        </a>
    </x-slot:resetLink>
    @endif

    <x-slot:thead>
        <tr>
            <th style="width:50px;">ID</th>
            <th>Waktu</th>
            <th>User</th>
            <th>Produk</th>
            <th>Kategori</th>
            <th class="text-center">Sumber</th>
            <th class="text-center">Tipe</th>
            <th class="text-end">Harga Modal</th>
            <th class="text-end">Harga Jual</th>
            <th class="text-end">Profit</th>
            <th class="text-center">Status</th>
            <th>ID Transaksi</th>
            <th class="text-center">Aksi</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @forelse($transactions as $tx)
        @php
            $modal  = $this->getModalPrice($tx);
            $jual   = (float) $tx->amount;
            $profit = $modal > 0 ? $jual - $modal : 0;
        @endphp
        <tr wire:key="tx-{{ $tx->id }}">
            <td class="text-muted">{{ $tx->id }}</td>
            <td style="white-space:nowrap; font-size:10.5px; color:#64748b;">
                {{ $tx->created_at->format('d/m/Y') }}<br>{{ $tx->created_at->format('H:i:s') }}
            </td>
            <td>
                @if($tx->user)
                    <a href="{{ route('admin.users.show', $tx->user) }}" wire:navigate
                       style="text-decoration:none; color:#1e293b; font-weight:500;">{{ $tx->user->name }}</a>
                @else
                    <span class="text-muted">-</span>
                @endif
            </td>
            <td style="max-width:160px; white-space:normal; line-height:1.3;">{{ Str::limit($tx->name, 30) }}</td>
            <td>
                @if($tx->category)
                    <span class="dt-badge">{{ $tx->category }}</span>
                @else
                    <span class="text-muted">-</span>
                @endif
            </td>
            <td class="text-center">
                @if(($tx->payment_source ?? 'saldo') === 'limit')
                    <span class="dt-badge" style="background:#fff3e0 !important; color:#ef6c00 !important; border-color:#ffb74d !important;">Limit</span>
                @else
                    <span class="dt-badge" style="background:#e0f2fe !important; color:#0369a1 !important; border-color:#7dd3fc !important;">Saldo</span>
                @endif
            </td>
            <td class="text-center">
                @if($tx->type === 'income')
                    <span class="dt-badge" style="background:#dcfce7 !important; color:#166534 !important; border-color:#bbf7d0 !important;">Masuk</span>
                @else
                    <span class="dt-badge" style="background:#fee2e2 !important; color:#991b1b !important; border-color:#fecaca !important;">Keluar</span>
                @endif
            </td>
            <td class="text-end" style="white-space:nowrap;">
                @if($modal > 0)
                    Rp {{ number_format($modal, 0, ',', '.') }}
                @else
                    <span class="text-muted">-</span>
                @endif
            </td>
            <td class="text-end fw-semibold" style="white-space:nowrap;">
                Rp {{ number_format($jual, 0, ',', '.') }}
            </td>
            <td class="text-end" style="white-space:nowrap; font-weight:700; color:{{ $profit > 0 ? '#16a34a' : ($profit < 0 ? '#dc2626' : '#9ca3af') }};">
                @if($profit > 0)
                    Rp {{ number_format($profit, 0, ',', '.') }}
                @elseif($profit < 0)
                    -Rp {{ number_format(abs($profit), 0, ',', '.') }}
                @else
                    Rp 0
                @endif
            </td>
            <td class="text-center">
                @php
                    $sc = [
                        'completed' => 'background:#dcfce7 !important; color:#166534 !important; border-color:#bbf7d0 !important;',
                        'pending'   => 'background:#fef9c3 !important; color:#854d0e !important; border-color:#fde68a !important;',
                        'failed'    => 'background:#fee2e2 !important; color:#991b1b !important; border-color:#fecaca !important;',
                        'refund'    => 'background:#e0e7ff !important; color:#3730a3 !important; border-color:#c7d2fe !important;',
                    ];
                    $statusIcon = match($tx->status) {
                        'completed' => 'fa-check-circle',
                        'pending'   => 'fa-clock',
                        'failed'    => 'fa-times-circle',
                        'refund'    => 'fa-undo',
                        default     => 'fa-question-circle',
                    };
                @endphp
                <span class="dt-badge" style="{{ $sc[$tx->status ?? ''] ?? '' }}">
                    <i class="fas {{ $statusIcon }}" style="font-size:9px;"></i>
                    {{ ucfirst($tx->status ?? '-') }}
                </span>
            </td>
            <td><span class="dt-code">{{ $tx->order_id ?? '-' }}</span></td>
            <td class="text-center">
                <a href="{{ route('admin.transactions.show', $tx) }}" wire:navigate class="btn dt-btn">
                    <i class="fas fa-eye"></i>
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="13" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-receipt mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Tidak ada transaksi ditemukan.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
