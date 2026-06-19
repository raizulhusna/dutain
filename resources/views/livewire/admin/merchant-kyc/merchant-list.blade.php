<div>

@section("breadcrumb")
<li class="breadcrumb-item">Manajemen</li>
<li class="breadcrumb-item active">Merchant</li>
@endsection

<x-admin.data-table
    title="Daftar Merchant"
    :paginator="$merchants"
    :col-count="9"
    search-placeholder="Cari nama toko, pemilik, phone…"
>
    <x-slot:thead>
        <tr>
            <th style="width:50px;">#</th>
            <th>Nama Toko</th>
            <th>Pemilik</th>
            <th>Phone</th>
            <th>Bank</th>
            <th>Jenis Usaha</th>
            <th>Limit</th>
            <th>Tanggal</th>
            <th class="text-center">Aksi</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @forelse($merchants as $merchant)
        <tr wire:key="ml-{{ $merchant->id }}">
            <td class="text-muted">{{ $merchant->id }}</td>
            <td style="font-weight:500; color:#1e293b;">{{ $merchant->store_name }}</td>
            <td style="color:#64748b;">{{ $merchant->owner_name }}</td>
            <td style="color:#64748b;">{{ $merchant->phone }}</td>
            <td style="color:#64748b;">{{ $merchant->bank_name ?? '-' }}</td>
            <td style="color:#64748b;">{{ $merchant->business_type }}</td>
            <td style="font-weight:600; color:#1e293b;">Rp {{ number_format($merchant->user->kredit_limit ?? 0, 0, ',', '.') }}</td>
            <td style="white-space:nowrap; color:#64748b;">{{ $merchant->created_at->format('d/m/Y') }}</td>
            <td class="text-center">
                <a href="{{ route('admin.merchants.show', $merchant) }}" wire:navigate class="btn dt-btn">
                    <i class="fas fa-eye"></i> Detail
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-store mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Belum ada merchant terdaftar.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
