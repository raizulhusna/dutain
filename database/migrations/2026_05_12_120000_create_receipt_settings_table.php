<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('receipt_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('store_name')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('province_code', 10)->nullable();
            $table->string('province_name')->nullable();
            $table->string('regency_code', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('district_code', 15)->nullable();
            $table->string('district')->nullable();
            $table->string('village_code', 20)->nullable();
            $table->string('village')->nullable();
            $table->string('street', 500)->nullable();
            $table->string('thanks_message', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipt_settings');
    }
};
