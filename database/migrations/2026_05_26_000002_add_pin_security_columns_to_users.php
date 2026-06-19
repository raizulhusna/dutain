<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     *  - `pin_hashed_at`  : timestamp saat PIN di-hash (bcrypt). Kalau null,
     *                       artinya PIN masih plain (legacy) — saat next
     *                       check, system akan re-hash transparan.
     *  - `pin_changed_at` : last time PIN diubah. Dipakai untuk cooling
     *                       period 24 jam pada transfer/withdraw setelah
     *                       reset PIN (anti SIM-swap).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('pin_hashed_at')->nullable()->after('pin');
            $table->timestamp('pin_changed_at')->nullable()->after('pin_hashed_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pin_hashed_at', 'pin_changed_at']);
        });
    }
};
