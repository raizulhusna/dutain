<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Modipay Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F0F2F5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 900px;
            background: #FFFFFF;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            min-height: 520px;
        }

        /* ── Left Panel ── */
        .login-brand {
            flex: 1;
            background-color: #1E293B;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 48px 40px;
            gap: 20px;
        }

        .brand-logo {
            width: 200px;
            filter: brightness(0) invert(1);
            opacity: 0.92;
        }

        .brand-subtitle {
            font-size: 13px;
            color: #94A3B8;
            text-align: center;
            line-height: 1.6;
            max-width: 220px;
            letter-spacing: 0.5px;
        }

        .brand-divider {
            width: 40px;
            height: 2px;
            background-color: #334155;
            border-radius: 2px;
        }

        .brand-badge {
            display: flex;
            align-items: center;
            gap: 8px;
            background-color: #0F172A;
            border: 1px solid #334155;
            border-radius: 50px;
            padding: 8px 16px;
        }

        .brand-badge i {
            font-size: 12px;
            color: #60A5FA;
        }

        .brand-badge span {
            font-size: 12px;
            color: #94A3B8;
            font-weight: 500;
        }

        /* ── Right Panel ── */
        .login-form-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 52px 48px;
        }

        .form-header {
            margin-bottom: 36px;
        }

        .form-header h2 {
            font-size: 24px;
            font-weight: 700;
            color: #0F172A;
            letter-spacing: -0.4px;
            margin-bottom: 6px;
        }

        .form-header p {
            font-size: 14px;
            color: #94A3B8;
        }

        .alert-error {
            background-color: #FEF2F2;
            border: 1px solid #FECACA;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }

        .alert-error p {
            font-size: 13px;
            color: #DC2626;
            margin: 0;
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 15px;
            color: #CBD5E1;
            pointer-events: none;
        }

        .input-wrap input {
            width: 100%;
            padding: 12px 14px 12px 40px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: #0F172A;
            background-color: #F8FAFC;
            border: 1.5px solid #E2E8F0;
            border-radius: 10px;
            outline: none;
            transition: border-color 0.2s, background-color 0.2s;
        }

        .input-wrap input::placeholder {
            color: #CBD5E1;
        }

        .input-wrap input:focus {
            border-color: #60A5FA;
            background-color: #FFFFFF;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #CBD5E1;
            font-size: 14px;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: #64748B;
        }

        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }

        .remember-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .remember-wrap input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #3B82F6;
            cursor: pointer;
        }

        .remember-wrap span {
            font-size: 13px;
            color: #64748B;
            font-weight: 500;
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            color: #FFFFFF;
            background-color: #3B82F6;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: background-color 0.2s, box-shadow 0.2s;
            letter-spacing: 0.2px;
        }

        .btn-login:hover {
            background-color: #2563EB;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
        }

        .btn-login:active {
            background-color: #1D4ED8;
        }

        .form-copyright {
            margin-top: 32px;
            font-size: 12px;
            color: #CBD5E1;
            text-align: center;
        }

        /* ── Responsive ── */
        @media (max-width: 640px) {
            .login-brand { display: none; }
            .login-form-panel { padding: 40px 28px; }
            .login-wrapper { max-width: 420px; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <!-- Left: Branding -->
    <div class="login-brand">
        <img src="/images/logo_modipay.png" alt="Modipay" class="brand-logo">
        <div class="brand-divider"></div>
        <p class="brand-subtitle">Platform manajemen pembayaran digital yang aman dan efisien.</p>
        <div class="brand-badge">
            <i class="fa-solid fa-circle-check"></i>
            <span>Admin Dashboard v1.0</span>
        </div>
    </div>

    <!-- Right: Form -->
    <div class="login-form-panel">
        <div class="form-header">
            <h2>Selamat Datang</h2>
            <p>Masuk dengan akun admin Anda</p>
        </div>

        @if($errors->any())
            <div class="alert-error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.login.post') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="email">Alamat Email</label>
                <div class="input-wrap">
                    <i class="fa-regular fa-envelope"></i>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="admin@example.com"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        required
                    >
                    <i class="fa-regular fa-eye toggle-password" id="togglePassword"></i>
                </div>
            </div>

            <div class="form-footer">
                <label class="remember-wrap">
                    <input type="checkbox" name="remember">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="btn-login">
                Masuk ke Dashboard
            </button>
        </form>

        <p class="form-copyright">&copy; {{ date('Y') }} Modipay. All rights reserved.</p>
    </div>

</div>

<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        this.classList.toggle('fa-eye', !isPassword);
        this.classList.toggle('fa-eye-slash', isPassword);
    });
</script>

</body>
</html>
