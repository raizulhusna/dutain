@extends('admin.layouts.app')
@section('title', 'Log OTP')
@section('breadcrumb')
<li class="breadcrumb-item active">Log OTP</li>
@endsection

@section('content')
{{-- Tab Nav --}}
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" data-toggle="tab" href="#tabOtps" role="tab">OTP Pengguna</a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#tabOtpCodes" role="tab">OTP Kode (Guest)</a>
    </li>
</ul>

<div class="tab-content">
    {{-- Tab 1: OTP (user-linked) --}}
    <div class="tab-pane fade show active" id="tabOtps" role="tabpanel">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">OTP Pengguna</h3>
            </div>
            <div class="card-body">
                <table id="otpsTable" class="table table-hover table-sm w-100">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pengguna</th>
                            <th>Phone</th>
                            <th>Tipe</th>
                            <th>OTP ID</th>
                            <th>Terpakai</th>
                            <th>Kedaluwarsa</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($otps as $otp)
                        <tr>
                            <td>{{ $otp->id }}</td>
                            <td>{{ $otp->user->name ?? '-' }}</td>
                            <td>{{ $otp->phone }}</td>
                            <td>{{ $otp->type ?? '-' }}</td>
                            <td><small>{{ $otp->otp_id ?? '-' }}</small></td>
                            <td>
                                @if($otp->is_used)
                                    <span class="badge badge-success">Ya</span>
                                @else
                                    <span class="badge badge-secondary">Tidak</span>
                                @endif
                            </td>
                            <td>{{ $otp->expires_at ? \Carbon\Carbon::parse($otp->expires_at)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $otp->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Tab 2: OTP Codes (phone-only) --}}
    <div class="tab-pane fade" id="tabOtpCodes" role="tabpanel">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">OTP Kode (Guest)</h3>
            </div>
            <div class="card-body">
                <table id="otpCodesTable" class="table table-hover table-sm w-100">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Phone</th>
                            <th>Terverifikasi</th>
                            <th>Kedaluwarsa</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($otpCodes as $code)
                        <tr>
                            <td>{{ $code->id }}</td>
                            <td>{{ $code->phone }}</td>
                            <td>
                                @if($code->verified)
                                    <span class="badge badge-success">Ya</span>
                                @else
                                    <span class="badge badge-secondary">Tidak</span>
                                @endif
                            </td>
                            <td>{{ $code->expires_at ? \Carbon\Carbon::parse($code->expires_at)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $code->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    var dtOpts = {
        pageLength: 25,
        order: [[0, 'desc']],
        responsive: true,
        language: {
            search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data', zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
    };
    if ($.fn.DataTable.isDataTable('#otpsTable')) {
        $('#otpsTable').DataTable().destroy();
    }
    $('#otpsTable').DataTable(dtOpts);
    // Init second table when tab is shown (DataTables needs visible container)
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        if ($(e.target).attr('href') === '#tabOtpCodes') {
            if (!$.fn.DataTable.isDataTable('#otpCodesTable')) {
                $('#otpCodesTable').DataTable(dtOpts);
            }
        }
    });
});
</script>
@endpush
