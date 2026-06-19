<div>

@section('breadcrumb')
<li class="breadcrumb-item active">Brand</li>
@endsection

{{-- Flash message --}}
@if($flashMessage)
<div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px;
            padding:10px 16px; margin-bottom:12px; font-size:12px; color:#166534;">
    <i class="fas fa-check-circle me-1"></i> {{ $flashMessage }}
</div>
@endif

{{-- Actions bar --}}
<div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:14px;">
    <form wire:submit.prevent="addBrand" style="display:flex; gap:6px; align-items:center;">
        <input wire:model="newBrandName" type="text" placeholder="Nama brand baru…"
               style="font-size:12px; border:1px solid #d1d5db; border-radius:6px;
                      padding:5px 12px; width:200px; outline:none; color:#111827;">
        <button type="submit"
                style="font-size:12px; background:#2563eb; color:#fff; border:none;
                       padding:5px 14px; border-radius:6px; cursor:pointer; font-weight:600;">
            <i class="fas fa-plus me-1"></i> Tambah
        </button>
    </form>
    <button wire:click="syncFromProducts" wire:loading.attr="disabled"
            style="font-size:12px; background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;
                   padding:5px 14px; border-radius:6px; cursor:pointer; font-weight:600;">
        <span wire:loading.remove wire:target="syncFromProducts">
            <i class="fas fa-sync me-1"></i> Sync dari Produk
        </span>
        <span wire:loading wire:target="syncFromProducts">
            <i class="fas fa-circle-notch fa-spin me-1"></i> Syncing…
        </span>
    </button>
</div>

<x-admin.data-table
    title="Master Brand Loket Bayar"
    :paginator="$brands"
    :col-count="3"
    search-placeholder="Cari brand…"
>
    <x-slot:thead>
        <tr>
            <th style="width:40px;">#</th>
            <th>Nama Brand</th>
            <th class="text-center" style="width:130px;">Jumlah Produk</th>
            <th class="text-center" style="width:80px;">Aksi</th>
        </tr>
    </x-slot:thead>

    <x-slot:tbody>
        @forelse($brands as $i => $brand)
        <tr wire:key="brand-{{ $brand->id }}">
            <td class="text-muted">{{ $brands->firstItem() + $i }}</td>
            <td>
                <input type="text"
                       x-data="{ orig: '{{ addslashes($brand->name) }}' }"
                       value="{{ $brand->name }}"
                       x-on:focus="orig = $el.value"
                       x-on:blur="if ($el.value.trim() !== orig && $el.value.trim() !== '') $wire.call('updateBrand', {{ $brand->id }}, $el.value.trim())"
                       x-on:keydown.enter="$el.blur()"
                       x-on:keydown.escape="$el.value = orig; $el.blur()"
                       style="font-size:12px; font-weight:600; color:#1e293b;
                              border:1px solid #d1d5db; border-radius:5px;
                              padding:3px 8px; width:100%; background:#fff;
                              box-sizing:border-box; outline:none;"
                       x-on:focus.once="$el.style.borderColor='#3b82f6'; $el.style.background='#eff6ff'"
                       x-on:blur.once="$el.style.borderColor='#d1d5db'; $el.style.background='#fff'">
            </td>
            <td class="text-center">
                <span style="font-size:11px; background:#dbeafe; color:#1d4ed8;
                             padding:2px 10px; border-radius:10px; font-weight:600;">
                    {{ number_format($productCounts[$brand->name] ?? 0) }}
                </span>
            </td>
            <td class="text-center">
                <button wire:click="deleteBrand({{ $brand->id }})"
                        wire:confirm="Hapus brand '{{ $brand->name }}'? Operator produk yang terhubung akan jadi kosong."
                        style="font-size:11px; background:#fef2f2; color:#991b1b;
                               border:1px solid #fecaca; padding:3px 10px;
                               border-radius:5px; cursor:pointer;">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="4" class="text-center text-muted py-5" style="font-size:12px;">
                <i class="fas fa-layer-group mb-2 d-block" style="font-size:24px; opacity:.3;"></i>
                Belum ada brand. Klik "Sync dari Produk" atau tambah manual.
            </td>
        </tr>
        @endforelse
    </x-slot:tbody>
</x-admin.data-table>

</div>
