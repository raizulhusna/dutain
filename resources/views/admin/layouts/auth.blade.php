<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Login' }} - Modipay Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    @livewireStyles
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F0F2F5;
        }
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .auth-card {
            width: 100%;
            max-width: 900px;
            border-radius: 20px;
            overflow: hidden;
            min-height: 520px;
            border: none;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
        }
        .auth-brand {
            background-color: #1E293B;
        }
        .brand-badge {
            background-color: #0F172A;
            border: 1px solid #334155;
            border-radius: 50px;
            padding: 8px 16px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .brand-badge i { color: #60A5FA; font-size: 12px; }
        .brand-badge span { color: #94A3B8; font-size: 12px; font-weight: 500; }
        .brand-logo {
            width: 180px;
            filter: brightness(0) invert(1);
            opacity: 0.92;
        }
        .brand-subtitle { font-size: 13px; color: #94A3B8; line-height: 1.6; }
        .brand-divider { width: 40px; height: 2px; background-color: #334155; border-radius: 2px; }
        .form-control {
            border: 1.5px solid #E2E8F0;
            border-radius: 10px;
            font-size: 14px;
            background-color: #F8FAFC;
            padding: 0.65rem 0.85rem;
            transition: border-color 0.2s, background-color 0.2s;
        }
        .form-control:focus {
            border-color: #60A5FA;
            background-color: #fff;
            box-shadow: none;
        }
        .form-control.is-invalid { border-color: #dc3545; }
        .input-group-text {
            background-color: #F8FAFC;
            border: 1.5px solid #E2E8F0;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: #CBD5E1;
        }
        .input-group .form-control { border-left: none; border-radius: 0 10px 10px 0; }
        .input-group .form-control.is-invalid + .invalid-feedback { display: block; }
        .input-group-append .btn {
            background-color: #F8FAFC;
            border: 1.5px solid #E2E8F0;
            border-left: none;
            border-radius: 0 10px 10px 0;
            color: #CBD5E1;
        }
        .input-group-append .btn:hover { color: #64748B; background-color: #F8FAFC; }
        .input-group .form-control:not(.is-invalid) + .input-group-append .btn { border-color: #E2E8F0; }
        .btn-login {
            background-color: #3B82F6;
            border-color: #3B82F6;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            padding: 13px;
            letter-spacing: 0.2px;
            transition: background-color 0.2s, box-shadow 0.2s;
        }
        .btn-login:hover { background-color: #2563EB; border-color: #2563EB; box-shadow: 0 4px 12px rgba(59,130,246,0.25); }
        .btn-login:active { background-color: #1D4ED8; border-color: #1D4ED8; }
        .btn-login:disabled { opacity: 0.7; cursor: not-allowed; }
        label { font-size: 13px; font-weight: 600; color: #374151; }
        .form-copyright { font-size: 12px; color: #CBD5E1; }
    </style>
</head>
<body>
<div class="auth-wrapper">
    {{ $slot }}
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
@livewireScripts
</body>
</html>
