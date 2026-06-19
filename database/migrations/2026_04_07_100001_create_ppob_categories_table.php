<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppob_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('icon')->nullable();
            $table->string('color', 7)->default('#1E88E5');
            $table->string('type')->default('pembelian'); // pembelian or pembayaran
            $table->string('category')->nullable(); // maps to digiflazz category
            $table->string('brand')->nullable(); // for postpaid items
            $table->string('cmd')->default('prepaid');
            $table->string('inquiry_type')->nullable(); // pln, emoney
            $table->string('initial_brand')->nullable(); // e.g. TELKOMSEL
            $table->boolean('is_postpaid')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppob_categories');
    }
};
