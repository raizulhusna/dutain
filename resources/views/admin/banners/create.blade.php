@extends('admin.layouts.app')
@section('title', 'Tambah Banner')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.banners.index') }}">Banner</a></li>
<li class="breadcrumb-item active">Tambah</li>
@endsection

@push('css')
<style>
    .form-section-title {
        font-size: .78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #94A3B8;
        margin-bottom: .75rem;
    }
    .form-label { font-size: .84rem; font-weight: 600; color: #374151; margin-bottom: .35rem; }
    .form-control, .form-select {
        border-radius: 9px;
        border-color: #E2E8F0;
        font-size: .875rem;
        padding: .5rem .75rem;
    }
    .form-control:focus, .form-select:focus {
        border-color: #2563EB;
        box-shadow: 0 0 0 3px rgba(37,99,235,.1);
    }
    .upload-zone {
        border: 2px dashed #CBD5E1;
        border-radius: 12px;
        padding: 1.75rem 1rem;
        text-align: center;
        cursor: pointer;
        transition: border-color .2s, background .2s;
        background: #F8FAFC;
        position: relative;
    }
    .upload-zone:hover, .upload-zone.drag-over {
        border-color: #2563EB;
        background: #EFF6FF;
    }
    .upload-zone input[type=file] {
        position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
    }
    .upload-zone .upload-icon {
        width: 48px; height: 48px;
        background: #EFF6FF;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto .75rem;
        font-size: 1.3rem;
        color: #2563EB;
    }
    .upload-zone .upload-hint  { font-size: .78rem; color: #94A3B8; margin-top: .25rem; }
    .upload-zone .upload-label { font-size: .875rem; font-weight: 600; color: #374151; }

    .preview-banner {
        height: 180px;
        border-radius: 12px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        background: linear-gradient(135deg, #0D47A1, #1E88E5);
        transition: background .3s;
    }
    .preview-banner img {
        width: 100%; height: 100%;
        object-fit: cover;
        position: absolute; inset: 0;
        display: none;
    }
    .preview-banner .preview-text {
        text-align: center;
        color: rgba(255,255,255,.7);
        font-size: .825rem;
        z-index: 1;
        pointer-events: none;
    }
    .preview-banner .preview-text i { font-size: 2rem; display: block; margin-bottom: .5rem; }

    .color-input-wrap {
        display: flex;
        align-items: center;
        gap: .6rem;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
        padding: .35rem .6rem;
        background: #fff;
    }
    .color-input-wrap input[type=color] {
        width: 32px; height: 32px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        padding: 2px;
        background: none;
    }
    .color-input-wrap input[type=text] {
        border: none;
        font-size: .875rem;
        color: #374151;
        width: 90px;
        padding: 0;
        outline: none;
        font-family: monospace;
    }

    .toggle-switch {
        display: flex;
        align-items: center;
        gap: .6rem;
        cursor: pointer;
        user-select: none;
    }
    .toggle-switch input { display: none; }
    .toggle-track {
        width: 44px; height: 24px;
        border-radius: 100px;
        background: #E2E8F0;
        position: relative;
        transition: background .2s;
        flex-shrink: 0;
    }
    .toggle-track::after {
        content: '';
        position: absolute;
        top: 3px; left: 3px;
        width: 18px; height: 18px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 1px 3px rgba(0,0,0,.2);
        transition: left .2s;
    }
    .toggle-switch input:checked + .toggle-track { background: #16A34A; }
    .toggle-switch input:checked + .toggle-track::after { left: 23px; }
    .toggle-label { font-size: .875rem; font-weight: 500; color: #374151; }

    .sidebar-card {
        background: #fff;
        border: 1px solid var(--border-color);
        border-radius: 14px;
        overflow: hidden;
    }
    .sidebar-card-header {
        padding: .875rem 1.1rem;
        border-bottom: 1px solid var(--border-color);
        font-size: .84rem;
        font-weight: 700;
        color: #374151;
    }
    .sidebar-card-body { padding: 1.1rem; }

    .gradient-preview-bar {
        height: 8px;
        border-radius: 4px;
        margin-top: .5rem;
        transition: background .3s;
    }
</style>
@endpush

@section('content')

<form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data" id="bannerForm">
@csrf
<div class="row g-3">

    {{-- Left: Main Form --}}
    <div class="col-lg-8">

        {{-- Basic Info --}}
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0"><i class="fas fa-info-circle me-2 text-muted" style="font-size:.85rem"></i>Informasi Banner</h6></div>
            <div class="card-body" style="padding:1.25rem">
                <div class="mb-3">
                    <label class="form-label">Judul <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title') }}" required maxlength="100" placeholder="Masukkan judul banner">
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Deskripsi <span class="text-muted fw-normal" style="font-size:.78rem">(opsional)</span></label>
                    <input type="text" name="description" class="form-control @error('description') is-invalid @enderror"
                           value="{{ old('description') }}" maxlength="255" placeholder="Deskripsi singkat">
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label">URL Tautan <span class="text-muted fw-normal" style="font-size:.78rem">(opsional)</span></label>
                    <div class="input-group">
                        <span class="input-group-text" style="border-radius:9px 0 0 9px; border-color:#E2E8F0; color:#94A3B8; font-size:.875rem">
                            <i class="fas fa-link"></i>
                        </span>
                        <input type="url" name="url" class="form-control @error('url') is-invalid @enderror"
                               value="{{ old('url') }}" placeholder="https://" style="border-radius:0 9px 9px 0">
                        @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Image Upload --}}
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0"><i class="fas fa-image me-2 text-muted" style="font-size:.85rem"></i>Gambar Banner</h6></div>
            <div class="card-body" style="padding:1.25rem">
                @error('image')
                    <div class="app-alert app-alert-error mb-3">{{ $message }}</div>
                @enderror
                <div class="upload-zone" id="uploadZone">
                    <input type="file" name="image" id="imageInput" accept="image/jpeg,image/png,image/webp" required>
                    <div class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                    <div class="upload-label" id="uploadLabel">Klik atau drag gambar ke sini</div>
                    <div class="upload-hint">JPG, PNG, WebP — maks. 2 MB &nbsp;·&nbsp; Rekomendasi 800×300 px</div>
                </div>
            </div>
        </div>

        {{-- Gradient --}}
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0"><i class="fas fa-palette me-2 text-muted" style="font-size:.85rem"></i>Warna Latar (Gradient)</h6></div>
            <div class="card-body" style="padding:1.25rem">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label">Warna Awal</label>
                        <div class="color-input-wrap">
                            <input type="color" id="colorStart" value="{{ old('color_start', '#0D47A1') }}" onchange="syncColor('start', this.value)">
                            <input type="text" id="colorStartText" name="color_start" value="{{ old('color_start', '#0D47A1') }}" maxlength="7" oninput="syncColorText('start', this.value)">
                        </div>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Warna Akhir</label>
                        <div class="color-input-wrap">
                            <input type="color" id="colorEnd" value="{{ old('color_end', '#1E88E5') }}" onchange="syncColor('end', this.value)">
                            <input type="text" id="colorEndText" name="color_end" value="{{ old('color_end', '#1E88E5') }}" maxlength="7" oninput="syncColorText('end', this.value)">
                        </div>
                    </div>
                </div>
                <div class="gradient-preview-bar" id="gradientBar" style="background: linear-gradient(135deg, {{ old('color_start','#0D47A1') }}, {{ old('color_end','#1E88E5') }})"></div>
            </div>
        </div>

    </div>

    {{-- Right: Sidebar --}}
    <div class="col-lg-4">

        {{-- Preview --}}
        <div class="sidebar-card mb-3">
            <div class="sidebar-card-header"><i class="fas fa-eye me-2 text-muted" style="font-size:.8rem"></i>Pratinjau Banner</div>
            <div class="sidebar-card-body">
                <div class="preview-banner" id="previewBanner">
                    <img id="previewImg" src="" alt="">
                    <div class="preview-text" id="previewPlaceholder">
                        <i class="fas fa-image"></i>
                        Pratinjau gambar
                    </div>
                </div>
            </div>
        </div>

        {{-- Publish Settings --}}
        <div class="sidebar-card mb-3">
            <div class="sidebar-card-header"><i class="fas fa-cog me-2 text-muted" style="font-size:.8rem"></i>Pengaturan</div>
            <div class="sidebar-card-body">
                <div class="mb-3">
                    <label class="form-label d-block">Urutan Tampil</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', 0) }}" min="0" style="width:100px">
                    <small class="text-muted d-block mt-1" style="font-size:.75rem">Angka kecil tampil lebih awal</small>
                </div>
                <div>
                    <label class="form-label d-block mb-2">Status</label>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" id="isActive" {{ old('is_active', true) ? 'checked' : '' }}>
                        <span class="toggle-track"></span>
                        <span class="toggle-label" id="toggleLabel">Aktif</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary" style="padding:.6rem">
                <i class="fas fa-save me-1"></i> Simpan Banner
            </button>
            <a href="{{ route('admin.banners.index') }}" class="btn btn-secondary" style="padding:.6rem">
                Batal
            </a>
        </div>

    </div>
</div>
</form>

@endsection

@push('js')
<script>
const previewBanner  = document.getElementById('previewBanner');
const previewImg     = document.getElementById('previewImg');
const previewHolder  = document.getElementById('previewPlaceholder');
const uploadZone     = document.getElementById('uploadZone');
const imageInput     = document.getElementById('imageInput');
const uploadLabel    = document.getElementById('uploadLabel');
const gradientBar    = document.getElementById('gradientBar');
const toggleInput    = document.getElementById('isActive');
const toggleLabel    = document.getElementById('toggleLabel');

function updateGradient() {
    const s = document.getElementById('colorStartText').value;
    const e = document.getElementById('colorEndText').value;
    const grad = `linear-gradient(135deg, ${s}, ${e})`;
    previewBanner.style.background = grad;
    gradientBar.style.background   = grad;
}

function syncColor(side, val) {
    document.getElementById(side === 'start' ? 'colorStartText' : 'colorEndText').value = val;
    updateGradient();
}

function syncColorText(side, val) {
    if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
        document.getElementById(side === 'start' ? 'colorStart' : 'colorEnd').value = val;
        updateGradient();
    }
}

imageInput.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    uploadLabel.textContent = file.name;
    const reader = new FileReader();
    reader.onload = e => {
        previewImg.src = e.target.result;
        previewImg.style.display = 'block';
        previewHolder.style.display = 'none';
    };
    reader.readAsDataURL(file);
});

uploadZone.addEventListener('dragover', e => { e.preventDefault(); uploadZone.classList.add('drag-over'); });
uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('drag-over'));
uploadZone.addEventListener('drop', e => {
    e.preventDefault();
    uploadZone.classList.remove('drag-over');
    const file = e.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) {
        const dt = new DataTransfer();
        dt.items.add(file);
        imageInput.files = dt.files;
        imageInput.dispatchEvent(new Event('change'));
    }
});

toggleInput.addEventListener('change', () => {
    toggleLabel.textContent = toggleInput.checked ? 'Aktif' : 'Nonaktif';
});
toggleLabel.textContent = toggleInput.checked ? 'Aktif' : 'Nonaktif';

updateGradient();
</script>
@endpush
