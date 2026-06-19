<div>

@section('breadcrumb')
<li class="breadcrumb-item">Verifikasi</li>
<li class="breadcrumb-item active">Merchant QRIS</li>
@endsection

<x-admin.data-table
    title="Verifikasi Merchant QRIS"
    :paginator="$merchants"
    :col-count="7"
    search-placeholder="Cari nama usaha, pemilik…"
>
    <x-slot:filters>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="status" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="pending">Menunggu</option>
                <option value="approved">Disetujui</option>
                <option value="rejected">Ditolak</option>
                <option value="all">Semua</option>
            </select>
        </div>
    </x-slot:filters>

    @if($search || $status !== 'pending')
    <x-slot:resetLink>
        <a href="#" wire:click.prevent="$set('search',''); $set('status','pending')"
           style="font-size:11px; color:#ef4444; text-decoration:none;">Reset filter</a>
    </x-slot:resetLink>
    @endif

    <x-slot:thead>
        <tr>
            <th style="width:50px;">#</th>
            <th>Pemilik</th>
            <th>Nama Usaha</th>
            <th>Jenis Usaha</th>
            <th class="text-center">Status</th>
            <th>Tanggal</th>
            <th class="text-center">Aksi</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @forelse($merchants as $m)
        <tr wire:key="qris-{{ $m->id }}">
            <td class="text-muted">{{ $m->id }}</td>
            <td>
                @if($m->user)
                    <a href="{{ route('admin.users.show', $m->user) }}" wire:navigate
                       style="text-decoration:none; font-weight:500; color:#1e293b;">{{ $m->user->name }}</a>
                @else
                    <span class="text-muted">-</span>
                @endif
            </td>
            <td style="font-weight:500; color:#1e293b;">{{ $m->business_name }}</td>
            <td style="color:#64748b;">{{ $m->business_type }}</td>
            <td class="text-center">
                @if($m->status === 'pending')
                    <span class="dt-badge" style="background:#fef9c3;color:#854d0e;">Menunggu</span>
                @elseif($m->status === 'approved')
                    <span class="dt-badge" style="background:#dcfce7;color:#166534;">Disetujui</span>
                @else
                    <span class="dt-badge" style="background:#fee2e2;color:#991b1b;">Ditolak</span>
                @endif
            </td>
            <td style="white-space:nowrap; color:#64748b;">{{ $m->created_at->format('d/m/Y H:i') }}</td>
            <td class="text-center">
                <a href="{{ route('admin.qris.show', $m) }}" wire:navigate
                   class="btn dt-btn">
                    <i class="fas fa-eye"></i> Detail
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-qrcode mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Tidak ada merchant ditemukan.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
