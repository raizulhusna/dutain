<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digiflazz_products', function (Blueprint $table) {
            $table->id();
            $table->string('buyer_sku_code')->unique();
            $table->string('product_name');
            $table->string('category');
            $table->string('brand');
            $table->string('type')->nullable(); // prepaid only
            $table->string('seller_name');
            $table->decimal('price', 15, 2)->default(0); // prepaid
            $table->decimal('admin', 15, 2)->default(0); // pasca
            $table->decimal('commission', 15, 2)->default(0); // pasca
            $table->boolean('buyer_product_status')->default(true);
            $table->boolean('seller_product_status')->default(true);
            $table->boolean('unlimited_stock')->default(false);
            $table->integer('stock')->default(0);
            $table->boolean('multi')->default(false);
            $table->string('start_cut_off')->nullable();
            $table->string('end_cut_off')->nullable();
            $table->text('desc')->nullable();
            $table->enum('cmd', ['prepaid', 'pasca'])->default('prepaid');
            $table->timestamps();

            $table->index('category');
            $table->index('brand');
            $table->index('cmd');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digiflazz_products');
    }
};
