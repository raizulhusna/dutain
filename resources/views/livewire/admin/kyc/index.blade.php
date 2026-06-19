<div>

@section('breadcrumb')
<li class="breadcrumb-item">Verifikasi</li>
<li class="breadcrumb-item active">KYC Pengguna</li>
@endsection

<x-admin.data-table
    title="Verifikasi KYC Pengguna"
    :paginator="$users"
    :col-count="7"
    search-placeholder="Cari nama, email, phone…"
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
            <th>Nama</th>
            <th>Email</th>
            <th>Phone</th>
            <th class="text-center">Status KYC</th>
            <th>Diperbarui</th>
            <th class="text-center">Aksi</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @forelse($users as $user)
        <tr wire:key="kyc-{{ $user->id }}">
            <td class="text-muted">{{ $user->id }}</td>
            <td style="font-weight:500; color:#1e293b;">{{ $user->name }}</td>
            <td style="color:#64748b;">{{ $user->email }}</td>
            <td style="color:#64748b;">{{ $user->phone ?? '-' }}</td>
            <td class="text-center">
                @if($user->kyc_status === 'pending')
                    <span class="dt-badge" style="background:#fef9c3;color:#854d0e;">Menunggu</span>
                @elseif($user->kyc_status === 'approved')
                    <span class="dt-badge" style="background:#dcfce7;color:#166534;">Disetujui</span>
                @else
                    <span class="dt-badge" style="background:#fee2e2;color:#991b1b;">Ditolak</span>
                @endif
            </td>
            <td style="white-space:nowrap; color:#64748b;">{{ $user->updated_at->format('d/m/Y H:i') }}</td>
            <td class="text-center">
                <a href="{{ route('admin.kyc.show', $user) }}" wire:navigate
                   class="btn dt-btn">
                    <i class="fas fa-eye"></i> Detail
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-id-card mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Tidak ada data KYC ditemukan.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
