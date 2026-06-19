@extends('admin.layouts.app')
@section('title', 'Top-Up')
@section('breadcrumb')
<li class="breadcrumb-item active">Top-Up</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Riwayat Top-Up</h3>
        <div class="card-tools">
            <form action="" method="GET" class="form-inline">
                <select name="status" class="form-control form-control-sm mr-1" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
                    <option value="failed"  {{ request('status') === 'failed'  ? 'selected' : '' }}>Failed</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
                <select name="type" class="form-control form-control-sm mr-1" onchange="this.form.submit()">
                    <option value="">Semua Tipe</option>
                    @foreach($types as $t)
                        <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ Str::upper($t) }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" class="form-control form-control-sm mr-1"
                       value="{{ request('date_from') }}" onchange="this.form.submit()">
                <input type="date" name="date_to" class="form-control form-control-sm mr-1"
                       value="{{ request('date_to') }}" onchange="this.form.submit()">
                <div class="input-group input-group-sm">
                    <input type="text" name="search" class="form-control"
                           placeholder="Cari..." value="{{ request('search') }}">
                    <div class="input-group-append">
                        <button class="btn btn-default" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pengguna</th>
                        <th>Jumlah</th>
                        <th>Tipe</th>
                        <th>Bank / Metode</th>
                        <th>Status</th>
                        <th>Reference ID</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topups as $topup)
                    <tr>
                        <td>{{ $topup->id }}</td>
                        <td>
                            @if($topup->user)
                                <a href="{{ route('admin.users.show', $topup->user) }}">{{ $topup->user->name }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td>Rp {{ number_format($topup->amount, 0, ',', '.') }}</td>
                        <td><span class="badge badge-light">{{ Str::upper($topup->type ?? '-') }}</span></td>
                        <td>{{ $topup->bank_name ?? '-' }}</td>
                        <td>
                            @php
                                $sc = ['success'=>'success','pending'=>'warning','failed'=>'danger','expired'=>'secondary'];
                            @endphp
                            <span class="badge badge-{{ $sc[$topup->status] ?? 'secondary' }}">
                                {{ ucfirst($topup->status ?? '-') }}
                            </span>
                        </td>
                        <td><code>{{ $topup->reference_id ?? '-' }}</code></td>
                        <td>{{ $topup->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data top-up</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer">{{ $topups->appends(request()->query())->links() }}</div>
</div>
@endsection
