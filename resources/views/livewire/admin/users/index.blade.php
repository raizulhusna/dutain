<div>

@section('breadcrumb')
<li class="breadcrumb-item active">Pengguna</li>
@endsection

<x-admin.data-table
    title="Daftar Pengguna"
    :paginator="$users"
    :col-count="10"
    search-placeholder="Cari nama, email, phone…"
>
    <x-slot:filters>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="level" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua Level</option>
                <option value="bronze">Bronze</option>
                <option value="silver">Silver</option>
                <option value="gold">Gold</option>
                <option value="platinum">Platinum</option>
            </select>
        </div>
        <div class="col-6 col-sm-3 col-md-2">
            <select wire:model.live="kyc" class="form-select form-select-sm w-100" style="font-size:11.5px;">
                <option value="">Semua KYC</option>
                <option value="verified">Terverifikasi</option>
                <option value="unverified">Belum Verifikasi</option>
            </select>
        </div>
    </x-slot:filters>

    @if($search || $level || $kyc)
    <x-slot:resetLink>
        <a href="#" wire:click.prevent="$set('search',''); $set('level',''); $set('kyc','')"
           style="font-size:11px; color:#ef4444; text-decoration:none;">Reset filter</a>
    </x-slot:resetLink>
    @endif

    <x-slot:thead>
        <tr>
            <th style="width:50px;">ID</th>
            <th>Nama</th>
            <th>Email</th>
            <th>Phone</th>
            <th class="text-center">Level</th>
            <th class="text-end">Saldo</th>
            <th class="text-center">Coins</th>
            <th class="text-center">KYC</th>
            <th>Bergabung</th>
            <th class="text-center">Aksi</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @php
        $levelStyle = [
            'bronze'   => 'background:#fef3c7;color:#92400e;',
            'silver'   => 'background:#f1f5f9;color:#475569;',
            'gold'     => 'background:#fef9c3;color:#854d0e;',
            'platinum' => 'background:#ede9fe;color:#5b21b6;',
        ];
        @endphp
        @forelse($users as $user)
        <tr wire:key="user-{{ $user->id }}">
            <td class="text-muted">{{ $user->id }}</td>
            <td>
                <a href="{{ route('admin.users.show', $user) }}" wire:navigate
                   style="text-decoration:none; font-weight:500; color:#1e293b;">
                    {{ $user->name }}
                </a>
            </td>
            <td style="color:#64748b;">{{ $user->email }}</td>
            <td style="color:#64748b;">{{ $user->phone ?? '-' }}</td>
            <td class="text-center">
                @php $lv = $user->level ?? 'bronze'; @endphp
                <span class="dt-badge" style="{{ $levelStyle[$lv] ?? 'background:#f1f5f9;color:#475569;' }}">
                    {{ ucfirst($lv) }}
                </span>
            </td>
            <td class="text-end fw-semibold" style="white-space:nowrap; color:#1e293b;">
                Rp {{ number_format($user->balance ?? 0, 0, ',', '.') }}
            </td>
            <td class="text-center text-muted">{{ $user->coins ?? 0 }}</td>
            <td class="text-center">
                @if($user->kyc_verified)
                    <span class="dt-badge" style="background:#dcfce7;color:#166534;"><i class="fas fa-check"></i></span>
                @else
                    <span class="dt-badge" style="background:#f1f5f9;color:#94a3b8;"><i class="fas fa-times"></i></span>
                @endif
            </td>
            <td style="white-space:nowrap; color:#64748b;">{{ $user->created_at->format('d/m/Y') }}</td>
            <td class="text-center">
                <a href="{{ route('admin.users.show', $user) }}" wire:navigate
                   class="btn dt-btn">
                    <i class="fas fa-eye"></i>
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="10" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-users mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Tidak ada pengguna ditemukan.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
