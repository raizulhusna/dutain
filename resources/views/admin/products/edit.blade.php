@extends('admin.layouts.app')
@section('title', 'Edit Produk')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">Produk</a></li>
<li class="breadcrumb-item active">{{ $product->buyer_sku_code }}</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $product->product_name }}</h3>
            </div>
            <form action="{{ route('admin.products.update', $product) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>SKU Code</label>
                                <input type="text" class="form-control" value="{{ $product->buyer_sku_code }}" disabled>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kategori / Brand</label>
                                <input type="text" class="form-control" value="{{ $product->category }} / {{ $product->brand }}" disabled>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kategori Lokal</label>
                                <input type="text" name="local_category" class="form-control" list="localCategoryOptions" value="{{ old('local_category', $product->local_category) }}" placeholder="Contoh: PLN Prabayar">
                                <small class="text-muted">Boleh diubah manual untuk memindahkan produk ke tab kategori yang benar.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kategori Provider</label>
                                <input type="text" class="form-control" value="{{ $product->category }}" disabled>
                                <small class="text-muted">Kategori asli dari Digiflazz tetap disimpan sebagai referensi.</small>
                            </div>
                        </div>
                    </div>

                    <datalist id="localCategoryOptions">
                        @foreach($categoryOptions as $categoryOption)
                            <option value="{{ $categoryOption }}"></option>
                        @endforeach
                    </datalist>

                    <hr>
                    <h5>Harga Jual</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Harga Beli (Modal)</label>
                                <input type="number" name="price" class="form-control" value="{{ $product->price }}" step="1" required>
                                <small class="text-muted">Harga dari Digiflazz</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Harga Bronze</label>
                                <input type="number" name="price_bronze" class="form-control" value="{{ $product->price_bronze }}" step="1">
                                @if($product->price_bronze && $product->price)
                                    <small class="text-success">Margin: Rp {{ number_format($product->price_bronze - $product->price, 0, ',', '.') }}</small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Harga Gold</label>
                                <input type="number" name="price_gold" class="form-control" value="{{ $product->price_gold }}" step="1">
                                @if($product->price_gold && $product->price)
                                    <small class="text-success">Margin: Rp {{ number_format($product->price_gold - $product->price, 0, ',', '.') }}</small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Harga Platinum</label>
                                <input type="number" name="price_platinum" class="form-control" value="{{ $product->price_platinum }}" step="1">
                                @if($product->price_platinum && $product->price)
                                    <small class="text-success">Margin: Rp {{ number_format($product->price_platinum - $product->price, 0, ',', '.') }}</small>
                                @endif
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5><i class="fas fa-fire text-danger mr-1"></i> Promo</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Harga Promo</label>
                                <input type="number" name="promo_price" class="form-control" value="{{ $product->promo_price }}" step="1" placeholder="Kosongkan jika tidak promo">
                                <small class="text-muted">Kosongkan untuk menonaktifkan promo</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Mulai Promo</label>
                                <input type="datetime-local" name="promo_start" class="form-control" value="{{ $product->promo_start ? $product->promo_start->format('Y-m-d\TH:i') : '' }}">
                                <small class="text-muted">Opsional</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Akhir Promo</label>
                                <input type="datetime-local" name="promo_end" class="form-control" value="{{ $product->promo_end ? $product->promo_end->format('Y-m-d\TH:i') : '' }}">
                                <small class="text-muted">Opsional</small>
                            </div>
                        </div>
                    </div>
                    @if($product->isPromoActive())
                        <div class="alert alert-success py-2"><i class="fas fa-check-circle mr-1"></i> Promo aktif — Harga promo: Rp {{ number_format($product->promo_price, 0, ',', '.') }}</div>
                    @elseif($product->promo_price)
                        <div class="alert alert-warning py-2"><i class="fas fa-clock mr-1"></i> Promo tidak aktif (diluar periode)</div>
                    @endif

                    <hr>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Admin Fee</label>
                                <input type="number" name="admin" class="form-control" value="{{ $product->admin ?? 0 }}" step="1">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Coins Reward</label>
                                <input type="number" name="coins_reward" class="form-control" value="{{ $product->coins_reward ?? 0 }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="buyer_product_status" class="form-control">
                                    <option value="1" {{ $product->buyer_product_status ? 'selected' : '' }}>Aktif</option>
                                    <option value="0" {{ !$product->buyer_product_status ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-default">Kembali</a>
                </div>
            </form>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Info Produk</h3></div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr><td>Seller</td><td>{{ $product->seller_name }}</td></tr>
                    <tr><td>Type</td><td>{{ $product->type }}</td></tr>
                    <tr><td>CMD</td><td><code>{{ $product->cmd }}</code></td></tr>
                    <tr><td>Kategori Lokal</td><td>{{ $product->local_category ?: '-' }}</td></tr>
                    <tr><td>Multi</td><td>{{ $product->multi ? 'Ya' : 'Tidak' }}</td></tr>
                    <tr><td>Stok</td><td>{{ $product->unlimited_stock ? 'Unlimited' : ($product->stock ?? '-') }}</td></tr>
                    <tr><td>Cut Off</td><td>{{ $product->start_cut_off ?? '-' }} - {{ $product->end_cut_off ?? '-' }}</td></tr>
                    <tr><td>Seller Status</td><td>{!! $product->seller_product_status ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-danger">Nonaktif</span>' !!}</td></tr>
                </table>
                @if($product->desc)
                    <hr>
                    <small class="text-muted">{{ $product->desc }}</small>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
