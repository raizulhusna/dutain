@extends('admin.layouts.app')
@section('title', 'Kelola Banner')
@section('breadcrumb')
<li class="breadcrumb-item active">Banner</li>
@endsection

@push('css')
<style>
    .banner-card {
        border: 1px solid var(--border-color);
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 1px 4px rgba(0,0,0,.05);
        transition: box-shadow .2s, transform .2s;
        background: #fff;
    }
    .banner-card:hover {
        box-shadow: 0 6px 20px rgba(0,0,0,.1);
        transform: translateY(-2px);
    }
    .banner-thumb {
        height: 160px;
        position: relative;
        overflow: hidden;
    }
    .banner-thumb img {
        width: 100%; height: 100%;
        object-fit: cover;
        transition: transform .3s;
    }
    .banner-card:hover .banner-thumb img { transform: scale(1.04); }
    .banner-status-badge {
        position: absolute;
        top: 10px; right: 10px;
        font-size: 0.7rem;
        font-weight: 600;
        padding: 3px 10px;
        border-radius: 20px;
        letter-spacing: .03em;
    }
    .status-active   { background: rgba(22,163,74,.9);  color:#fff; }
    .status-inactive { background: rgba(100,116,139,.85); color:#fff; }
    .banner-order-badge {
        position: absolute;
        top: 10px; left: 10px;
        background: rgba(0,0,0,.45);
        color: #fff;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 20px;
    }
    .banner-info { padding: 14px 16px 10px; }
    .banner-title {
        font-size: 0.9rem;
        font-weight: 700;
        color: #0F172A;
        margin-bottom: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .banner-desc {
        font-size: 0.78rem;
        color: #64748B;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .banner-actions {
        padding: 10px 16px 14px;
        display: flex;
        gap: 8px;
    }
    .banner-actions .btn {
        flex: 1;
        font-size: 0.78rem;
        padding: 6px 0;
        border-radius: 8px;
        font-weight: 600;
    }
    .stat-card {
        background: #fff;
        border: 1px solid var(--border-color);
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: 0 1px 3px rgba(0,0,0,.04);
    }
    .stat-icon {
        width: 46px; height: 46px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .stat-label { font-size: 0.78rem; color: #64748B; font-weight: 500; }
    .stat-value { font-size: 1.5rem; font-weight: 700; color: #0F172A; line-height: 1; }
    .empty-state {
        text-align: center;
        padding: 4rem 1rem;
        color: #94A3B8;
    }
    .empty-state .empty-icon {
        width: 80px; height: 80px;
        background: #F1F5F9;
        border-radius: 20px;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 1.25rem;
        font-size: 2rem;
        color: #CBD5E1;
    }
    .empty-state h5 { color: #475569; font-weight: 700; margin-bottom: .4rem; }
    .empty-state p  { font-size: .875rem; margin-bottom: 1.5rem; }
</style>
@endpush

@section('content')

{{-- Header Row --}}
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h5 class="mb-0 fw-bold" style="color:#0F172A">Manajemen Banner</h5>
        <small class="text-muted">Kelola banner yang tampil di aplikasi.</small>
    </div>
    <a href="{{ route('admin.banners.create') }}" class="btn btn-primary d-flex align-items-center gap-2" style="font-size:.875rem">
        <i class="fas fa-plus"></i> Tambah Banner
    </a>
</div>

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#EFF6FF; color:#2563EB">
                <i class="fas fa-images"></i>
            </div>
            <div>
                <div class="stat-label">Total</div>
                <div class="stat-value">{{ $banners->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#F0FDF4; color:#16A34A">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <div class="stat-label">Aktif</div>
                <div class="stat-value">{{ $banners->where('is_active', true)->count() }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#FFF7ED; color:#D97706">
                <i class="fas fa-eye-slash"></i>
            </div>
            <div>
                <div class="stat-label">Nonaktif</div>
                <div class="stat-value">{{ $banners->where('is_active', false)->count() }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Banner Grid --}}
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h6 class="mb-0"><i class="fas fa-th-large me-2 text-muted" style="font-size:.85rem"></i>Daftar Banner</h6>
        <small class="text-muted">{{ $banners->count() }} banner</small>
    </div>
    <div class="card-body" style="padding:1.25rem">
        @if($banners->isEmpty())
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-images"></i></div>
                <h5>Belum ada banner</h5>
                <p>Klik tombol tambah banner untuk memulai menambahkan banner promosi.</p>
                <a href="{{ route('admin.banners.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Tambah Banner Pertama
                </a>
            </div>
        @else
            <div class="row g-3">
                @foreach($banners as $banner)
                <div class="col-sm-6 col-lg-4">
                    <div class="banner-card">
                        <div class="banner-thumb" style="background: linear-gradient(135deg, {{ $banner->color_start }}, {{ $banner->color_end }});">
                            @if($banner->image_path)
                                <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}">
                            @endif
                            <span class="banner-order-badge">#{{ $banner->sort_order }}</span>
                            <span class="banner-status-badge {{ $banner->is_active ? 'status-active' : 'status-inactive' }}">
                                {{ $banner->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="banner-info">
                            <div class="banner-title">{{ $banner->title }}</div>
                            <div class="banner-desc">{{ $banner->description ?: 'Tidak ada deskripsi' }}</div>
                            @if($banner->url)
                                <div class="mt-2">
                                    <small class="text-muted" style="font-size:.72rem">
                                        <i class="fas fa-link me-1"></i>
                                        <span style="max-width:180px;display:inline-block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:bottom">{{ $banner->url }}</span>
                                    </small>
                                </div>
                            @endif
                        </div>
                        <div class="banner-actions">
                            <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-warning">
                                <i class="fas fa-edit me-1"></i> Edit
                            </a>
                            <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST"
                                  onsubmit="return confirm('Hapus banner &quot;{{ addslashes($banner->title) }}&quot;?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger w-100">
                                    <i class="fas fa-trash me-1"></i> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@endsection
