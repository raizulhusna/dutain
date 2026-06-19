<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Seed defaults
        DB::table('settings')->insert([
            ['key' => 'app_name', 'value' => 'Modipay', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'app_version', 'value' => '1.0.0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'maintenance_mode', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'min_topup', 'value' => '10000', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'min_transfer', 'value' => '1000', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'transfer_fee', 'value' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'bank_transfer_fee', 'value' => '3300', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
