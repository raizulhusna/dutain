<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel untuk OTP reset PIN. Sengaja dipisah dari OTP register/login
     * agar gampang track lifecycle & rate limit-nya.
     *
     *  - `otp_hash`      : SHA-256 dari OTP (jangan simpan plain)
     *  - `attempts`      : counter input salah → kalau >= 5, tolak verifikasi
     *  - `verified_at`   : ditandai saat OTP berhasil verify
     *  - `consumed_at`   : ditandai saat reset_token sudah dipakai (single-use)
     *  - `reset_token`   : token short-lived (5 menit) yang dikeluarkan
     *                       setelah OTP terverifikasi, dipakai untuk submit PIN baru
     *  - `reset_token_expires_at` : expiry token reset
     */
    public function up(): void
    {
        Schema::create('pin_reset_otps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('phone', 30);
            $table->string('otp_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->string('reset_token', 80)->nullable();
            $table->timestamp('reset_token_expires_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('device_id', 100)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('phone');
            $table->index('reset_token');
            $table->index(['phone', 'created_at']);
        });

        Schema::create('pin_reset_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('phone', 30);
            $table->string('action', 50); // send_otp, verify_otp, reset_success, reset_failed
            $table->string('result', 20); // success, failed, throttled, expired, invalid
            $table->string('ip', 45)->nullable();
            $table->string('device_id', 100)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('phone');
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pin_reset_logs');
        Schema::dropIfExists('pin_reset_otps');
    }
};
