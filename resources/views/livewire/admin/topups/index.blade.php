<div>

@section('breadcrumb')
<li class="breadcrumb-item active">Top Up</li>
@endsection

<x-admin.data-table
    title="Riwayat Top Up"
    :paginator="$topups"
    :col-count="8"
    search-placeholder="Cari reference ID, user…"
>
    <x-slot:filters>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="status" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Status</option>
                <option value="completed">Selesai</option>
                <option value="pending">Pending</option>
                <option value="failed">Gagal</option>
                <option value="expired">Expired</option>
            </select>
        </div>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="method" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Metode</option>
                <option value="QRIS_ONIXPAYZ">QRIS OnixPayz</option>
                <option value="QRIS_ONIXPAYZ_LIMIT">QRIS Bayar Limit</option>
            </select>
        </div>
        <div class="col-6 col-sm-2 col-md-2">
            <input type="date" wire:model.live="dateFrom" class="form-control form-control-sm" style="font-size:11.5px;" placeholder="Dari tanggal">
        </div>
        <div class="col-6 col-sm-2 col-md-2">
            <input type="date" wire:model.live="dateTo" class="form-control form-control-sm" style="font-size:11.5px;" placeholder="Sampai tanggal">
        </div>
    </x-slot:filters>

    @if($search || $status || $method || $dateFrom || $dateTo)
    <x-slot:resetLink>
        <a href="#"
           wire:click.prevent="$set('search',''); $set('status',''); $set('method',''); $set('dateFrom',''); $set('dateTo','')"
           style="font-size:11px; color:#ef4444; text-decoration:none;">Reset filter</a>
    </x-slot:resetLink>
    @endif

    <x-slot:thead>
        <tr>
            <th style="width:50px;">ID</th>
            <th>User</th>
            <th class="text-end">Jumlah</th>
            <th>Metode</th>
            <th class="text-center">Status</th>
            <th>Reference ID</th>
            <th>Waktu</th>
            <th class="text-center">Aksi</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @forelse($topups as $topup)
        <tr wire:key="topup-{{ $topup->id }}">
            <td class="text-muted">{{ $topup->id }}</td>
            <td>
                @if($topup->user)
                    <a href="{{ route('admin.users.show', $topup->user) }}" wire:navigate
                       style="text-decoration:none; color:#1e293b; font-weight:500;">{{ $topup->user->name }}</a>
                @else
                    <span class="text-muted">-</span>
                @endif
            </td>
            <td class="text-end fw-semibold" style="white-space:nowrap; color:#1e293b;">
                Rp {{ number_format($topup->amount, 0, ',', '.') }}
            </td>
            <td>
                <span class="dt-badge" style="background:#f1f5f9;color:#475569;">{{ $topup->payment_method ?? '-' }}</span>
            </td>
            <td class="text-center">
                @php
                    $sc = ['completed' => 'background:#dcfce7;color:#166534;', 'pending' => 'background:#fef9c3;color:#854d0e;', 'failed' => 'background:#fee2e2;color:#991b1b;', 'expired' => 'background:#f3f4f6;color:#6b7280;'];
                @endphp
                <span class="dt-badge" style="{{ $sc[$topup->status ?? ''] ?? 'background:#f1f5f9;color:#94a3b8;' }}">
                    {{ ucfirst($topup->status ?? '-') }}
                </span>
            </td>
            <td><span class="dt-code">{{ $topup->reference_id ?? '-' }}</span></td>
            <td style="white-space:nowrap; color:#64748b;">{{ $topup->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
            <td class="text-center">
                <span class="text-muted">-</span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-receipt mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Tidak ada top up ditemukan.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
