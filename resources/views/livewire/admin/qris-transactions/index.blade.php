<div>

@section('breadcrumb')
<li class="breadcrumb-item active">Transaksi QRIS</li>
@endsection

<x-admin.data-table
    title="Daftar Transaksi QRIS"
    :paginator="$transactions"
    :col-count="9"
    search-placeholder="Cari reference ID, nama pembayar…"
>
    <x-slot:filters>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="status" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Status</option>
                <option value="paid">Paid</option>
                <option value="pending">Pending</option>
                <option value="failed">Gagal</option>
                <option value="expired">Expired</option>
            </select>
        </div>
    </x-slot:filters>

    @if($search || $status)
    <x-slot:resetLink>
        <a href="#" wire:click.prevent="$set('search',''); $set('status','')"
           style="font-size:11px; color:#ef4444; text-decoration:none;">Reset filter</a>
    </x-slot:resetLink>
    @endif

    <x-slot:thead>
        <tr>
            <th style="width:50px;">ID</th>
            <th>Merchant</th>
            <th>Pembayar</th>
            <th class="text-end">Jumlah</th>
            <th class="text-center">Status</th>
            <th>Reference ID</th>
            <th>Catatan</th>
            <th>Dibayar</th>
            <th>Tanggal</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @forelse($transactions as $tx)
        <tr wire:key="qtx-{{ $tx->id }}">
            <td class="text-muted">{{ $tx->id }}</td>
            <td style="font-weight:500; color:#1e293b;">{{ $tx->merchant->name ?? '-' }}</td>
            <td style="color:#64748b;">{{ $tx->payer->name ?? ($tx->payer_name ?? '-') }}</td>
            <td class="text-end fw-semibold" style="white-space:nowrap; color:#1e293b;">
                Rp {{ number_format($tx->amount, 0, ',', '.') }}
            </td>
            <td class="text-center">
                @php
                    $sc = ['paid' => 'background:#dcfce7;color:#166534;', 'success' => 'background:#dcfce7;color:#166534;', 'pending' => 'background:#fef9c3;color:#854d0e;', 'failed' => 'background:#fee2e2;color:#991b1b;', 'expired' => 'background:#f1f5f9;color:#94a3b8;'];
                @endphp
                <span class="dt-badge" style="{{ $sc[$tx->status] ?? 'background:#f1f5f9;color:#94a3b8;' }}">
                    {{ ucfirst($tx->status ?? '-') }}
                </span>
            </td>
            <td><span class="dt-code">{{ $tx->reference_id ?? '-' }}</span></td>
            <td style="color:#64748b; max-width:150px; white-space:normal;">
                {{ \Illuminate\Support\Str::limit($tx->note, 25) ?? '-' }}
            </td>
            <td style="white-space:nowrap; color:#64748b;">
                {{ $tx->paid_at ? \Carbon\Carbon::parse($tx->paid_at)->format('d/m/Y H:i') : '-' }}
            </td>
            <td style="white-space:nowrap; color:#64748b;">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-qrcode mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Tidak ada transaksi QRIS ditemukan.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
