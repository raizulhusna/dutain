@extends('admin.layouts.app')
@section('title', 'Kategori')
@section('breadcrumb')
<li class="breadcrumb-item active">Kategori</li>
@endsection

@push('css')
<style>
    .sortable-ghost { opacity: 0.4; background: #c8ebfb; }
    .sort-handle { cursor: grab; }
    .sort-handle:active { cursor: grabbing; }
    .category-card { transition: all 0.2s; }
    .category-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
</style>
@endpush

@section('content')
<div class="row mb-3">
    <div class="col-md-12 text-right">
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">
            <i class="fas fa-plus mr-1"></i> Tambah Kategori
        </a>
    </div>
</div>

{{-- Pembelian --}}
<div class="card">
    <div class="card-header bg-info">
        <h3 class="card-title"><i class="fas fa-shopping-cart mr-1"></i> Pembelian</h3>
        <div class="card-tools">
            <span class="badge badge-light">{{ $pembelian->count() }} item</span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th width="40"></th>
                        <th>Nama</th>
                        <th>Icon</th>
                        <th>Warna</th>
                        <th>Kategori</th>
                        <th>Brand</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th width="100">Aksi</th>
                    </tr>
                </thead>
                <tbody id="sortable-pembelian" data-type="pembelian">
                    @forelse($pembelian as $cat)
                    <tr data-id="{{ $cat->id }}" class="category-card">
                        <td class="sort-handle text-center"><i class="fas fa-grip-vertical text-muted"></i></td>
                        <td><strong>{{ $cat->name }}</strong></td>
                        <td><code>{{ $cat->icon ?? '-' }}</code></td>
                        <td><span class="badge" style="background-color: {{ $cat->color }}; color: #fff;">{{ $cat->color }}</span></td>
                        <td>{{ $cat->category ?? '-' }}</td>
                        <td>{{ $cat->brand ?? $cat->initial_brand ?? '-' }}</td>
                        <td><span class="badge badge-secondary">{{ $cat->sort_order }}</span></td>
                        <td>
                            @if($cat->is_active)
                                <span class="badge badge-success">Aktif</span>
                            @else
                                <span class="badge badge-danger">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.categories.edit', $cat) }}" class="btn btn-xs btn-warning"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center text-muted py-3">Belum ada kategori pembelian</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Pembayaran --}}
<div class="card">
    <div class="card-header bg-success">
        <h3 class="card-title"><i class="fas fa-file-invoice-dollar mr-1"></i> Pembayaran</h3>
        <div class="card-tools">
            <span class="badge badge-light">{{ $pembayaran->count() }} item</span>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th width="40"></th>
                        <th>Nama</th>
                        <th>Icon</th>
                        <th>Warna</th>
                        <th>Brand</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th width="100">Aksi</th>
                    </tr>
                </thead>
                <tbody id="sortable-pembayaran" data-type="pembayaran">
                    @forelse($pembayaran as $cat)
                    <tr data-id="{{ $cat->id }}" class="category-card">
                        <td class="sort-handle text-center"><i class="fas fa-grip-vertical text-muted"></i></td>
                        <td><strong>{{ $cat->name }}</strong></td>
                        <td><code>{{ $cat->icon ?? '-' }}</code></td>
                        <td><span class="badge" style="background-color: {{ $cat->color }}; color: #fff;">{{ $cat->color }}</span></td>
                        <td>{{ $cat->brand ?? '-' }}</td>
                        <td><span class="badge badge-secondary">{{ $cat->sort_order }}</span></td>
                        <td>
                            @if($cat->is_active)
                                <span class="badge badge-success">Aktif</span>
                            @else
                                <span class="badge badge-danger">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.categories.edit', $cat) }}" class="btn btn-xs btn-warning"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">Belum ada kategori pembayaran</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.querySelectorAll('[id^="sortable-"]').forEach(function(el) {
    new Sortable(el, {
        handle: '.sort-handle',
        animation: 150,
        ghostClass: 'sortable-ghost',
        onEnd: function() {
            var ids = [];
            el.querySelectorAll('tr[data-id]').forEach(function(row) {
                ids.push(parseInt(row.dataset.id));
            });
            fetch('{{ route("admin.categories.reorder") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ids: ids })
            }).then(function(r) { return r.json(); }).then(function(data) {
                // Update sort order badges
                el.querySelectorAll('tr[data-id]').forEach(function(row, idx) {
                    var badge = row.querySelector('.badge-secondary');
                    if (badge) badge.textContent = idx + 1;
                });
            });
        }
    });
});
</script>
@endpush
