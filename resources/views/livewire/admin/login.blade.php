<div class="card auth-card">
    <div class="row no-gutters" style="min-height: 520px;">

        {{-- Left Branding Panel --}}
        <div class="col-md-5 auth-brand d-none d-md-flex flex-column align-items-center justify-content-center text-center p-5">
            <img src="/images/logo_modipay.png" alt="Modipay" class="brand-logo mb-3">
            <div class="brand-divider my-3"></div>
            <p class="brand-subtitle px-2">Platform manajemen pembayaran digital yang aman dan efisien.</p>
            <div class="brand-badge mt-3">
                <i class="fa-solid fa-circle-check"></i>
                <span>Admin Dashboard v1.0</span>
            </div>
        </div>

        {{-- Right Form Panel --}}
        <div class="col-md-7 d-flex flex-column justify-content-center p-5">
            <div class="mb-4">
                <h2 class="font-weight-bold mb-1" style="color:#0F172A; font-size:24px; letter-spacing:-0.4px;">Selamat Datang</h2>
                <p class="text-muted mb-0" style="font-size:14px;">Masuk dengan akun admin Anda</p>
            </div>

            @if($errors->any())
                <div class="alert alert-danger py-2 px-3" style="border-radius:10px; font-size:13px;">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form wire:submit.prevent="login">
                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="far fa-envelope"></i></span>
                        </div>
                        <input
                            type="email"
                            id="email"
                            wire:model="email"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="admin@example.com"
                            autofocus
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group" x-data="{ show: false }">
                    <label for="password">Password</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        </div>
                        <input
                            :type="show ? 'text' : 'password'"
                            id="password"
                            wire:model="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="••••••••"
                        >
                        <div class="input-group-append">
                            <button type="button" class="btn" @click="show = !show" tabindex="-1">
                                <i :class="show ? 'fa-eye-slash' : 'fa-eye'" class="far"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" id="remember" wire:model="remember" class="form-check-input">
                        <label class="form-check-label font-weight-normal" for="remember" style="color:#64748B;">
                            Ingat saya
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-login" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">Masuk ke Dashboard</span>
                    <span wire:loading wire:target="login">
                        <span class="spinner-border spinner-border-sm mr-1" role="status"></span>
                        Memproses...
                    </span>
                </button>
            </form>

            <p class="text-center form-copyright mt-4 mb-0">
                &copy; {{ date('Y') }} Modipay. All rights reserved.
            </p>
        </div>

    </div>
</div>
