<div class="card-body">
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Nama <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $category->name ?? '') }}" required>
                <small class="text-muted">Nama yang ditampilkan di mobile (contoh: Pulsa, Paket Data)</small>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Tipe <span class="text-danger">*</span></label>
                <select name="type" class="form-control" required>
                    <option value="pembelian" {{ old('type', $category->type ?? 'pembelian') === 'pembelian' ? 'selected' : '' }}>Pembelian</option>
                    <option value="pembayaran" {{ old('type', $category->type ?? '') === 'pembayaran' ? 'selected' : '' }}>Pembayaran</option>
                </select>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <label>Warna</label>
                <input type="color" name="color" class="form-control" value="{{ old('color', $category->color ?? '#1E88E5') }}" style="height: 38px;">
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Icon (Material Icon name)</label>
                <input type="text" name="icon" class="form-control" value="{{ old('icon', $category->icon ?? '') }}" placeholder="phone_android">
                <small class="text-muted">Nama icon Flutter Material Icons</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Kategori Digiflazz</label>
                <input type="text" name="category" class="form-control" value="{{ old('category', $category->category ?? '') }}" placeholder="Pulsa">
                <small class="text-muted">Nama kategori produk di Digiflazz</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>CMD</label>
                <select name="cmd" class="form-control">
                    <option value="prepaid" {{ old('cmd', $category->cmd ?? 'prepaid') === 'prepaid' ? 'selected' : '' }}>Prepaid</option>
                    <option value="pasca" {{ old('cmd', $category->cmd ?? '') === 'pasca' ? 'selected' : '' }}>Pascabayar</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="form-group">
                <label>Brand (untuk Pascabayar)</label>
                <input type="text" name="brand" class="form-control" value="{{ old('brand', $category->brand ?? '') }}" placeholder="PLN PASCABAYAR">
                <small class="text-muted">Brand untuk item pascabayar</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Tipe Inquiry</label>
                <select name="inquiry_type" class="form-control">
                    <option value="" {{ old('inquiry_type', $category->inquiry_type ?? '') === '' ? 'selected' : '' }}>Tidak ada</option>
                    <option value="pln" {{ old('inquiry_type', $category->inquiry_type ?? '') === 'pln' ? 'selected' : '' }}>PLN</option>
                    <option value="emoney" {{ old('inquiry_type', $category->inquiry_type ?? '') === 'emoney' ? 'selected' : '' }}>E-Money</option>
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Initial Brand</label>
                <input type="text" name="initial_brand" class="form-control" value="{{ old('initial_brand', $category->initial_brand ?? '') }}" placeholder="TELKOMSEL">
                <small class="text-muted">Auto-select brand ini saat masuk</small>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3">
            <div class="form-group">
                <div class="custom-control custom-switch">
                    <input type="hidden" name="is_postpaid" value="0">
                    <input type="checkbox" class="custom-control-input" id="is_postpaid" name="is_postpaid" value="1"
                        {{ old('is_postpaid', $category->is_postpaid ?? false) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="is_postpaid">Pascabayar</label>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                <div class="custom-control custom-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                        {{ old('is_active', $category->is_active ?? true) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="is_active">Aktif</label>
                </div>
            </div>
        </div>
    </div>
</div>
