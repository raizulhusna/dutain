{{--
  Partial: sidebar-nav
  Param $idPrefix (string) — unique prefix for collapse IDs, e.g. 'dsk' or 'mob'
--}}
@php
    $pfx          = $idPrefix ?? 'nav';
    $pendingKyc   = \App\Models\User::where('kyc_status', 'pending')->count();
    $pendingQris  = \App\Models\QrisMerchant::where("status", "pending")->count();
    $pendingMerchantKyc = \App\Models\MerchantKyc::where("status", "pending")->count();
    $pendingVerif = $pendingKyc + $pendingQris + $pendingMerchantKyc;

    $produkOpen   = request()->routeIs('admin.products.*');
    $txOpen       = request()->routeIs('admin.transactions.*') || request()->routeIs('admin.topups.*')       || request()->routeIs('admin.withdrawals.*');
    $transferOpen = request()->routeIs('admin.transfers.*')    || request()->routeIs('admin.bank-transfers.*') || request()->routeIs('admin.payment-requests.*');
    $kontenOpen   = request()->routeIs('admin.banners.*')      || request()->routeIs('admin.notifications.*');
    $monitorOpen  = request()->routeIs('admin.otp-logs.*');
@endphp

<ul class="sidebar-nav-list">

    {{-- Dashboard --}}
    <li>
        <a href="{{ route('admin.dashboard') }}" wire:navigate
           class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
    </li>

    {{-- ── MANAJEMEN ── --}}
    <li class="sidebar-section-header">MANAJEMEN</li>

    <li>
        <a href="{{ route('admin.users.index') }}" wire:navigate
           class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <i class="fas fa-users"></i>
            <span>User</span>
        </a>
    </li>

    <li>
        <a href="{{ route("admin.merchants.index") }}" wire:navigate
           class="sidebar-link {{ request()->routeIs("admin.merchants.*") ? "active" : "" }}">
            <i class="fas fa-store"></i>
            <span>Merchant</span>
        </a>
    </li>

    <li>
        <a href="{{ route("admin.merchant-kyc.index") }}" wire:navigate
           class="sidebar-link {{ request()->routeIs("admin.merchant-kyc.*") ? "active" : "" }}">
            <i class="fas fa-user-check"></i>
            <span>Verifikasi</span>
            @if($pendingMerchantKyc > 0)
                <span class="badge bg-danger ms-auto">{{ $pendingMerchantKyc }}</span>
            @endif
        </a>
    </li>

    {{-- ── KATALOG PPOB ── --}}
    <li class="sidebar-section-header">KATALOG PPOB</li>

    <li>
        <a class="sidebar-link sidebar-link-collapse {{ $produkOpen ? '' : 'collapsed' }}"
           data-bs-toggle="collapse" data-bs-target="#{{ $pfx }}ColProduk"
           aria-expanded="{{ $produkOpen ? 'true' : 'false' }}" href="#">
            <i class="fas fa-box-open"></i>
            <span>Produk</span>
            <i class="fas fa-chevron-right sidebar-arrow ms-auto"></i>
        </a>
        <div class="collapse {{ $produkOpen ? 'show' : '' }}" id="{{ $pfx }}ColProduk">
            <ul class="sidebar-submenu">
                <li>
                    <a href="{{ route('admin.products.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.products.index') || request()->routeIs('admin.products.edit') ? 'active' : '' }}">
                        <span>Digiflazz</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.products.loketbayar') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.products.loketbayar') ? 'active' : '' }}">
                        <span>Loket Bayar</span>
                    </a>
                </li>
            </ul>
        </div>
    </li>

    <li>
        <a href="{{ route('admin.categories.index') }}" wire:navigate
           class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
            <i class="fas fa-tags"></i>
            <span>Kategori</span>
        </a>
    </li>
    <li>
        <a href="{{ route('admin.brands.index') }}" wire:navigate
           class="sidebar-link {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
            <i class="fas fa-layer-group"></i>
            <span>Brand</span>
        </a>
    </li>

    {{-- ── KEUANGAN ── --}}
    <li class="sidebar-section-header">KEUANGAN</li>

    <li>
        <a class="sidebar-link sidebar-link-collapse {{ $txOpen ? '' : 'collapsed' }}"
           data-bs-toggle="collapse" data-bs-target="#{{ $pfx }}ColTx"
           aria-expanded="{{ $txOpen ? 'true' : 'false' }}" href="#">
            <i class="fas fa-receipt"></i>
            <span>Transaksi</span>
            <i class="fas fa-chevron-right sidebar-arrow ms-auto"></i>
        </a>
        <div class="collapse {{ $txOpen ? 'show' : '' }}" id="{{ $pfx }}ColTx">
            <ul class="sidebar-submenu">
                <li>
                    <a href="{{ route('admin.transactions.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.transactions.*') ? 'active' : '' }}">
                        <span>Semua Transaksi</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.topups.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.topups.*') ? 'active' : '' }}">
                        <span>Top-up</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.withdrawals.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.withdrawals.*') ? 'active' : '' }}">
                        <span>Penarikan</span>
                    </a>
                </li>
            </ul>
        </div>
    </li>

    <li>
        <a class="sidebar-link sidebar-link-collapse {{ $transferOpen ? '' : 'collapsed' }}"
           data-bs-toggle="collapse" data-bs-target="#{{ $pfx }}ColTransfer"
           aria-expanded="{{ $transferOpen ? 'true' : 'false' }}" href="#">
            <i class="fas fa-exchange-alt"></i>
            <span>Transfer</span>
            <i class="fas fa-chevron-right sidebar-arrow ms-auto"></i>
        </a>
        <div class="collapse {{ $transferOpen ? 'show' : '' }}" id="{{ $pfx }}ColTransfer">
            <ul class="sidebar-submenu">
                <li>
                    <a href="{{ route('admin.transfers.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.transfers.*') ? 'active' : '' }}">
                        <span>Transfer P2P</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.bank-transfers.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.bank-transfers.*') ? 'active' : '' }}">
                        <span>Transfer Bank</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.payment-requests.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.payment-requests.*') ? 'active' : '' }}">
                        <span>Permintaan Bayar</span>
                    </a>
                </li>
            </ul>
        </div>
    </li>

    <li>
        <a href="{{ route('admin.qris-transactions.index') }}" wire:navigate
           class="sidebar-link {{ request()->routeIs('admin.qris-transactions.*') ? 'active' : '' }}">
            <i class="fas fa-qrcode"></i>
            <span>Transaksi QRIS</span>
        </a>
    </li>
    <li>
        <a href="{{ route('admin.reports.index') }}" wire:navigate
           class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
            <i class="fas fa-chart-line"></i>
            <span>Laporan & Laba</span>
        </a>
    </li>

    {{-- ── SISTEM ── --}}
    <li class="sidebar-section-header">SISTEM</li>

    <li>
        <a class="sidebar-link sidebar-link-collapse {{ $kontenOpen ? '' : 'collapsed' }}"
           data-bs-toggle="collapse" data-bs-target="#{{ $pfx }}ColKonten"
           aria-expanded="{{ $kontenOpen ? 'true' : 'false' }}" href="#">
            <i class="fas fa-bullhorn"></i>
            <span>Konten & Promosi</span>
            <i class="fas fa-chevron-right sidebar-arrow ms-auto"></i>
        </a>
        <div class="collapse {{ $kontenOpen ? 'show' : '' }}" id="{{ $pfx }}ColKonten">
            <ul class="sidebar-submenu">
                <li>
                    <a href="{{ route('admin.banners.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">
                        <span>Banner</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.notifications.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                        <span>Push Notifikasi</span>
                    </a>
                </li>
            </ul>
        </div>
    </li>

    <li>
        <a class="sidebar-link sidebar-link-collapse {{ $monitorOpen ? '' : 'collapsed' }}"
           data-bs-toggle="collapse" data-bs-target="#{{ $pfx }}ColMonitor"
           aria-expanded="{{ $monitorOpen ? 'true' : 'false' }}" href="#">
            <i class="fas fa-desktop"></i>
            <span>Monitoring</span>
            <i class="fas fa-chevron-right sidebar-arrow ms-auto"></i>
        </a>
        <div class="collapse {{ $monitorOpen ? 'show' : '' }}" id="{{ $pfx }}ColMonitor">
            <ul class="sidebar-submenu">
                <li>
                    <a href="{{ route('admin.otp-logs.index') }}" wire:navigate
                       class="sidebar-link {{ request()->routeIs('admin.otp-logs.*') ? 'active' : '' }}">
                        <span>Log OTP</span>
                    </a>
                </li>
            </ul>
        </div>
    </li>

    <li>
        <a href="{{ route('admin.settings.index') }}" wire:navigate
           class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <i class="fas fa-cog"></i>
            <span>Pengaturan</span>
        </a>
    </li>

</ul>
