<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'phone', 'date_of_birth', 'gender', 'address', 'avatar', 'pin', 'pin_required', 'balance', 'level', 'kyc_verified', 'kyc_ktp', 'kyc_selfie', 'kyc_status', 'total_topup', 'coins', 'qris_balance', 'qris_merchant_active', 'kredit_verified', 'kredit_limit', 'transfer_verified', 'is_admin', 'admin_access_mode', 'language', 'face_id_enabled', 'dark_mode', 'device_id', 'device_name', 'device_platform', 'device_app_version', 'last_login_ip', 'last_login_at', 'fcm_token'])]
#[Hidden(['password', 'remember_token', 'pin'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    protected $appends = ['has_pin', 'pin_required'];

    protected $hidden = ['password', 'remember_token', 'pin', 'kyc_ktp', 'kyc_selfie'];

    public function getHasPinAttribute(): bool
    {
        return !empty($this->pin);
    }

    public function getPinRequiredAttribute(): bool
    {
        return (bool) ($this->attributes['pin_required'] ?? true);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'balance' => 'decimal:2',
            'total_topup' => 'decimal:2',
            'coins' => 'integer',
            'qris_balance' => 'decimal:2',
            'qris_merchant_active' => 'boolean',
            'kyc_verified' => 'boolean',
            'kredit_verified' => 'boolean',
            'kredit_limit' => 'decimal:2',
            'transfer_verified' => 'boolean',
            'face_id_enabled' => 'boolean',
            'dark_mode' => 'boolean',
            'pin_required' => 'boolean',
            'is_admin' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isReadOnlyAdmin(): bool
    {
        return (bool) $this->is_admin && $this->admin_access_mode === 'read-only';
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function topups()
    {
        return $this->hasMany(Topup::class);
    }

    public function contacts()
    {
        return $this->hasMany(Contact::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Recalculate and update user level based on total_topup and kyc_verified.
     */
    public function recalculateLevel(): string
    {
        $totalTopup = (float) $this->total_topup;
        $kyc = (bool) $this->kyc_verified;

        if ($kyc && $totalTopup >= 2500000) {
            $level = 'platinum';
        } elseif ($kyc && $totalTopup >= 500000) {
            $level = 'gold';
        } else {
            $level = 'bronze';
        }

        if ($this->level !== $level) {
            $this->update(['level' => $level]);
        }

        return $level;
    }

    /**
     * Get the price field name for this user's level.
     */
    public function getPriceField(): string
    {
        return 'price_' . ($this->level ?? 'bronze');
    }

    /**
     * Verify input PIN terhadap PIN tersimpan.
     *
     * Mendukung dua mode:
     *  - Hashed (bcrypt): kalau `pin_hashed_at` ada, pakai password_verify.
     *  - Legacy plain   : kalau null, bandingkan langsung. Setelah cocok,
     *                      otomatis re-hash & update agar next call pakai mode hashed.
     *
     * Return true kalau cocok, false kalau tidak.
     */
    public function checkPin(?string $input): bool
    {
        $input = trim((string) $input);
        if ($input === '' || empty($this->pin)) return false;

        // Mode hashed (bcrypt punya prefix $2y$ / $argon2)
        $stored = (string) $this->pin;
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon')) {
            return password_verify($input, $stored);
        }

        // Legacy plain
        if (hash_equals($stored, $input)) {
            // Re-hash transparan supaya next time sudah aman.
            $this->setPin($input, isInitialHash: true);
            return true;
        }
        return false;
    }

    /**
     * Set PIN baru (di-hash bcrypt). Update timestamp.
     *
     * @param  bool  $isInitialHash  true kalau ini cuma migrasi plain→hash
     *                                (jangan update pin_changed_at agar tidak
     *                                 trigger cooling period palsu).
     */
    public function setPin(string $newPin, bool $isInitialHash = false): void
    {
        $hashed = password_hash($newPin, PASSWORD_BCRYPT);
        $update = [
            'pin' => $hashed,
            'pin_hashed_at' => now(),
        ];
        if (!$isInitialHash) {
            $update['pin_changed_at'] = now();
        }
        $this->forceFill($update)->save();
        // Refresh in-memory
        $this->pin = $hashed;
        $this->pin_hashed_at = $update['pin_hashed_at'];
        if (!$isInitialHash) {
            $this->pin_changed_at = $update['pin_changed_at'];
        }
    }

    /**
     * Cek apakah user sedang dalam cooling period (24 jam) setelah reset PIN.
     * Kalau true, transaksi besar (transfer/withdraw) di-block atau di-cap.
     */
    public function isInPinCooling(): bool
    {
        if (!$this->pin_changed_at) return false;
        return now()->diffInHours($this->pin_changed_at, false) < 24;
    }
}
