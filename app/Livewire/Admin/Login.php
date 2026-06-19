<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('admin.layouts.auth')]
#[Title('Login - Modipay Admin')]
class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    protected array $rules = [
        'email'    => 'required|email',
        'password' => 'required',
    ];

    protected array $messages = [
        'email.required'    => 'Email wajib diisi.',
        'email.email'       => 'Format email tidak valid.',
        'password.required' => 'Password wajib diisi.',
    ];

    public function mount(): void
    {
        if (Auth::check() && Auth::user()->is_admin) {
            $this->redirect(route('admin.dashboard'), navigate: true);
        }
    }

    public function login(): void
    {
        $this->validate();

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            if (!Auth::user()->is_admin) {
                Auth::logout();
                $this->addError('email', 'Akun ini tidak memiliki akses admin.');
                return;
            }
            session()->regenerate();
            $this->redirect(route('admin.dashboard'), navigate: true);
            return;
        }

        $this->addError('email', 'Email atau password salah.');
    }

    public function render()
    {
        return view('livewire.admin.login');
    }
}
