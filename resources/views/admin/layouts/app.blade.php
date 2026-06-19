<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title')@else{{ $pageTitle ?? 'Admin Panel' }}@endif — Modipay</title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">

    {{-- Icons --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    {{-- Bootstrap 5 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

    {{-- DataTables (Bootstrap 5) --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

    @livewireStyles
    @stack('css')

    {{-- Scripts in <head> — preserved across wire:navigate SPA navigations --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <script>
        // Destroy stale DataTable instances BEFORE leaving the current page,
        // so the arriving page's scripts can re-init them cleanly.
        document.addEventListener('livewire:navigate', function () {
            if (typeof $ !== 'undefined' && $.fn.DataTable) {
                $.fn.dataTable.tables({ visible: true, api: true }).destroy();
            }
        });

        // Refresh CSRF token after SPA navigation completes.
        document.addEventListener('livewire:navigated', function () {
            if (typeof $ !== 'undefined') {
                $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
            }
        });
    </script>

    <style>
        /* ── Design tokens ── */
        :root {
            --sidebar-width: 260px;
            --navbar-height: 60px;
            --sidebar-bg: #1E293B;
            --sidebar-text: #94A3B8;
            --sidebar-hover-bg: rgba(255,255,255,.08);
            --sidebar-active-bg: rgba(255,255,255,.12);
            --sidebar-active-text: #FFFFFF;
            --sidebar-section-color: #475569;
            --content-bg: #F1F5F9;
            --app-primary: #2563EB;
            --app-primary-dark: #1D4ED8;
            --app-success: #16A34A;
            --app-warning: #D97706;
            --app-danger: #DC2626;
            --app-info: #0891B2;
            --border-color: #E2E8F0;
        }

        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--content-bg);
            color: #0F172A;
            overflow-x: hidden;
        }

        /* ── Navbar ── */
        .app-navbar {
            height: var(--navbar-height);
            background: #FFFFFF;
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,.05);
            position: fixed;
            top: 0; left: 0; right: 0;
            z-index: 1040;
            display: flex;
            align-items: center;
            padding: 0 1.25rem;
            gap: 1rem;
        }
        .app-navbar .nav-brand {
            font-size: 1rem;
            font-weight: 700;
            color: #0F172A;
            text-decoration: none;
            white-space: nowrap;
        }
        .app-navbar .nav-brand span { color: var(--app-primary); }
        .app-navbar .nav-divider {
            width: 1px; height: 20px; background: var(--border-color); flex-shrink: 0;
        }
        .app-navbar .page-title-nav {
            font-size: 0.875rem;
            font-weight: 600;
            color: #475569;
            display: none;
        }
        @media (min-width: 992px) { .app-navbar .page-title-nav { display: block; } }

        .navbar-btn {
            background: none;
            border: none;
            color: #64748B;
            padding: 0.45rem 0.55rem;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            line-height: 1;
            transition: background .15s, color .15s;
        }
        .navbar-btn:hover { background: #F1F5F9; color: #0F172A; }

        .user-dropdown-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: none;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 0.35rem 0.75rem;
            color: #374151;
            font-size: 0.8125rem;
            font-weight: 500;
            cursor: pointer;
            transition: background .15s;
        }
        .user-dropdown-btn:hover { background: #F8FAFC; }
        .user-avatar {
            width: 28px; height: 28px; border-radius: 50%;
            background: var(--app-primary);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.75rem; font-weight: 700;
            flex-shrink: 0;
        }

        /* ── Sidebar ── */
        .app-sidebar {
            position: fixed;
            top: var(--navbar-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--navbar-height));
            background: var(--sidebar-bg);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1030;
            transition: transform .25s;
            scrollbar-width: thin;
            scrollbar-color: #334155 transparent;
        }
        .app-sidebar::-webkit-scrollbar { width: 4px; }
        .app-sidebar::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }

        /* Hide desktop sidebar on mobile */
        @media (max-width: 991.98px) { .app-sidebar { display: none !important; } }

        /* ── Offcanvas sidebar (mobile) ── */
        .offcanvas-sidebar {
            background: var(--sidebar-bg) !important;
            width: var(--sidebar-width) !important;
        }
        .offcanvas-sidebar .btn-close { filter: invert(1) grayscale(1) brightness(2); }

        /* ── Sidebar Nav ── */
        .sidebar-header {
            padding: 1.25rem 1.25rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-bottom: 1px solid #2D3B50;
        }
        .sidebar-brand {
            font-size: 0.9375rem;
            font-weight: 700;
            color: #FFFFFF;
            text-decoration: none;
        }
        .sidebar-brand span { color: #60A5FA; }
        .sidebar-nav-list {
            list-style: none;
            padding: 0.75rem 0;
            margin: 0;
            flex: 1;
        }
        .sidebar-section-header {
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: .08em;
            color: var(--sidebar-section-color);
            text-transform: uppercase;
            padding: 1.1rem 1.25rem 0.35rem;
            margin: 0;
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.575rem 1rem;
            margin: 1px 0.625rem;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 0.84375rem;
            font-weight: 500;
            border-radius: 8px;
            transition: background .15s, color .15s;
            white-space: nowrap;
            position: relative;
        }
        .sidebar-link i { width: 1.1rem; text-align: center; flex-shrink: 0; font-size: 0.875rem; }
        .sidebar-link:hover { background: var(--sidebar-hover-bg); color: #FFFFFF; text-decoration: none; }
        .sidebar-link { text-decoration: none !important; }
        .sidebar-link.active {
            background: var(--sidebar-active-bg);
            color: var(--sidebar-active-text);
            font-weight: 600;
        }
        .sidebar-link.active::before {
            content: '';
            position: absolute;
            left: -0.625rem;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 60%;
            background: var(--app-primary);
            border-radius: 0 3px 3px 0;
        }
        /* Collapse arrow */
        .sidebar-arrow { font-size: 0.65rem !important; flex-shrink: 0; transition: transform .2s; }
        .sidebar-link-collapse:not(.collapsed) .sidebar-arrow { transform: rotate(90deg); }
        .sidebar-link-collapse { cursor: pointer; }

        /* Sub-menu */
        .sidebar-submenu { list-style: none; padding: 0; margin: 0; }
        .sidebar-submenu .sidebar-link {
            padding-left: 2.5rem;
            font-size: 0.8125rem;
            color: #64748B;
        }
        .sidebar-submenu .sidebar-link::before { display: none; }
        .sidebar-submenu .sidebar-link.active { color: #FFFFFF; font-weight: 600; }
        .sidebar-submenu .sidebar-link:hover { color: #FFFFFF; }

        /* ── Page Wrapper ── */
        .app-wrapper {
            display: flex;
            padding-top: var(--navbar-height);
            min-height: 100vh;
        }
        .app-sidebar-space {
            width: var(--sidebar-width);
            flex-shrink: 0;
        }
        @media (max-width: 991.98px) { .app-sidebar-space { display: none; } }

        /* ── Content Area ── */
        .app-content {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            min-height: calc(100vh - var(--navbar-height));
        }

        /* ── Content Header ── */
        .content-header {
            background: #FFFFFF;
            border-bottom: 1px solid var(--border-color);
            padding: 0.875rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .content-header-title {
            font-size: 1rem;
            font-weight: 700;
            color: #0F172A;
            margin: 0;
        }
        .app-breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8125rem;
            color: #94A3B8;
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .app-breadcrumb li + li::before { content: '/'; color: #CBD5E1; }
        .app-breadcrumb a { color: #64748B; text-decoration: none; }
        .app-breadcrumb a:hover { color: var(--app-primary); }

        /* ── Content Body ── */
        .content-body {
            flex: 1;
            padding: 1.5rem;
        }

        /* ── Footer ── */
        .app-footer {
            background: #FFFFFF;
            border-top: 1px solid var(--border-color);
            padding: 0.875rem 1.5rem;
            font-size: 0.8125rem;
            color: #94A3B8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        /* ── Cards (global) ── */
        .card { border: 1px solid var(--border-color); border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
        .card-header { background: #FFFFFF; border-bottom: 1px solid var(--border-color); border-radius: 12px 12px 0 0 !important; padding: 1rem 1.25rem; }
        .card-header h5, .card-header h6, .card-header .card-title { margin: 0; font-weight: 600; font-size: 0.9375rem; }

        /* ── Alerts ── */
        .app-alert { border-radius: 10px; border: 1px solid; border-left-width: 4px; padding: 0.9rem 1rem; margin-bottom: 1rem; }
        .app-alert-success { background:#f0fdf4; border-color:#bbf7d0; border-left-color:#16A34A; color:#166534; }
        .app-alert-error   { background:#fef2f2; border-color:#fecaca; border-left-color:#DC2626; color:#991b1b; }
        .app-alert-warning { background:#fffbeb; border-color:#fde68a; border-left-color:#D97706; color:#92400e; }
        .app-alert-info    { background:#ecfeff; border-color:#a5f3fc; border-left-color:#0891B2; color:#155e75; }

        /* ── Bootstrap 4 → 5 compat (for existing pages) ── */
        .mr-1 { margin-right:.25rem!important } .mr-2 { margin-right:.5rem!important }
        .mr-3 { margin-right:1rem!important }   .mr-4 { margin-right:1.5rem!important }
        .ml-1 { margin-left:.25rem!important }  .ml-2 { margin-left:.5rem!important }
        .ml-3 { margin-left:1rem!important }    .ml-4 { margin-left:1.5rem!important }
        .float-right { float:right!important }  .float-left { float:left!important }
        .text-right  { text-align:right!important }
        .float-sm-right { float:right!important }
        .form-inline { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem }
        /* Badge compat */
        .badge-primary { background-color:#0d6efd!important; color:#fff!important }
        .badge-success { background-color:#198754!important; color:#fff!important }
        .badge-danger  { background-color:#dc3545!important; color:#fff!important }
        .badge-warning { background-color:#ffc107!important; color:#000!important }
        .badge-info    { background-color:#0dcaf0!important; color:#000!important }
        .badge-secondary { background-color:#6c757d!important; color:#fff!important }
        /* card-tools compat */
        .card-tools { float:right; display:flex; align-items:center; gap:.25rem }
        /* input-group BS4 compat */
        .input-group-append, .input-group-prepend { display:flex }
        .input-group-append .btn, .input-group-prepend .btn { border-radius:0 }
        .input-group > .input-group-append > .btn { border-top-right-radius:.375rem!important; border-bottom-right-radius:.375rem!important }
        .input-group > .input-group-prepend > .btn { border-top-left-radius:.375rem!important; border-bottom-left-radius:.375rem!important }

        /* ── Buttons ── */
        .btn { font-weight: 500; border-radius: 8px; }
        .btn-primary { background: var(--app-primary); border-color: var(--app-primary); }
        .btn-primary:hover { background: var(--app-primary-dark); border-color: var(--app-primary-dark); }
        .btn:focus { box-shadow: none; }

        /* ── DataTables custom ── */
        .dataTables_wrapper .dataTables_filter input { border-radius: 8px; }
        .dataTables_wrapper .dataTables_length select { border-radius: 8px; }
        table.dataTable { border-collapse: collapse !important; }
    </style>
</head>
<body>

{{-- ════════════════════════════════════════════════════════════
     TOP NAVBAR
═══════════════════════════════════════════════════════════════ --}}
<header class="app-navbar">

    {{-- Mobile sidebar toggle --}}
    <button class="navbar-btn d-lg-none" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Menu">
        <i class="fas fa-bars"></i>
    </button>

    {{-- Brand --}}
    <a href="{{ route('admin.dashboard') }}" wire:navigate class="nav-brand">
        Modi<span>pay</span>
    </a>

    <div class="nav-divider d-none d-lg-block"></div>

    {{-- Page title (desktop) --}}
    <span class="page-title-nav">
        @hasSection('title')@yield('title')@else{{ $pageTitle ?? '' }}@endif
    </span>

    {{-- Right side --}}
    <div class="ms-auto d-flex align-items-center gap-2">

        {{-- Refresh / fullscreen --}}
        <button class="navbar-btn d-none d-sm-flex" type="button" title="Layar penuh"
                onclick="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()">
            <i class="fas fa-expand-arrows-alt"></i>
        </button>

        {{-- User dropdown --}}
        <div class="dropdown">
            <button class="user-dropdown-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</div>
                <span class="d-none d-sm-inline">{{ auth()->user()->name ?? 'Admin' }}</span>
                <i class="fas fa-chevron-down" style="font-size:.65rem; color:#9CA3AF"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="border-radius:10px; min-width:160px">
                <li>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2 py-2">
                            <i class="fas fa-sign-out-alt"></i> Keluar
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

{{-- ════════════════════════════════════════════════════════════
     MOBILE SIDEBAR (Offcanvas)
═══════════════════════════════════════════════════════════════ --}}
<div class="offcanvas offcanvas-start offcanvas-sidebar" tabindex="-1" id="mobileSidebar">
    <div class="offcanvas-header border-bottom" style="border-color:#2D3B50!important">
        <span class="sidebar-brand">Modi<span>pay</span> <small style="font-size:.75rem;font-weight:400;color:#94A3B8">Admin</small></span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0" style="overflow-x:hidden">
        @include('admin.partials.sidebar-nav', ['idPrefix' => 'mob'])
    </div>
</div>

{{-- ════════════════════════════════════════════════════════════
     PAGE WRAPPER
═══════════════════════════════════════════════════════════════ --}}
<div class="app-wrapper">

    {{-- Desktop Sidebar --}}
    <aside class="app-sidebar d-none d-lg-flex">
        <div class="sidebar-header">
            <a href="{{ route('admin.dashboard') }}" wire:navigate class="sidebar-brand">
                Modi<span>pay</span>
                <small style="font-size:.7rem; font-weight:400; color:#64748B; margin-left:.4rem">Admin</small>
            </a>
        </div>
        @include('admin.partials.sidebar-nav', ['idPrefix' => 'dsk'])
    </aside>
    <div class="app-sidebar-space"></div>

    {{-- Main Content --}}
    <div class="app-content">

        {{-- Content Header --}}
        <div class="content-header">
            <h1 class="content-header-title">
                @hasSection('title')@yield('title')@else{{ $pageTitle ?? 'Dashboard' }}@endif
            </h1>
            <ol class="app-breadcrumb">
                <li><a href="{{ route('admin.dashboard') }}" wire:navigate>Home</a></li>
                @yield('breadcrumb')
            </ol>
        </div>

        {{-- Flash Messages --}}
        @if(session('success') || session('error'))
        <div class="px-4 pt-3">
            @if(session('success'))
                <div class="app-alert app-alert-success alert-dismissible d-flex align-items-center gap-2" role="alert">
                    <i class="fas fa-check-circle"></i>
                    <div><strong>Berhasil.</strong> {{ session('success') }}</div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="app-alert app-alert-error alert-dismissible d-flex align-items-center gap-2" role="alert">
                    <i class="fas fa-times-circle"></i>
                    <div><strong>Gagal.</strong> {{ session('error') }}</div>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                </div>
            @endif
        </div>
        @endif

        {{-- Page Content --}}
        <div class="content-body">
            @hasSection('content')
                @yield('content')
            @else
                {{ $slot ?? '' }}
            @endif
        </div>

        {{-- Footer --}}
        <footer class="app-footer">
            <span>&copy; {{ date('Y') }} <strong>Modipay</strong> Admin Panel.</span>
            <span style="color:#CBD5E1">Version 1.0</span>
        </footer>

    </div>{{-- .app-content --}}

</div>{{-- .app-wrapper --}}

{{-- Scripts --}}
<script>
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
</script>
@stack('js')
@livewireScripts
</body>
</html>
