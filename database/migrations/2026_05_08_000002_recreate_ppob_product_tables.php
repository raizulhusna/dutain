<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('digiflazz_products');

        Schema::create('digiflazz_products', function (Blueprint $table) {
            $table->id();
            $table->string('buyer_sku_code')->unique();
            $table->string('product_name');
            $table->string('category');
            $table->string('local_category')->nullable()->index();
            $table->string('local_subcategory')->nullable();
            $table->string('brand');
            $table->string('type')->nullable();
            $table->string('seller_name');
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('price_bronze', 15, 2)->nullable();
            $table->decimal('price_gold', 15, 2)->nullable();
            $table->decimal('price_platinum', 15, 2)->nullable();
            $table->decimal('promo_price', 12, 2)->nullable();
            $table->timestamp('promo_start')->nullable();
            $table->timestamp('promo_end')->nullable();
            $table->integer('coins_reward')->default(0);
            $table->decimal('admin', 15, 2)->default(0);
            $table->decimal('commission', 15, 2)->default(0);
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

        Schema::create('loketbayar_products', function (Blueprint $table) {
            $table->id();
            $table->string('product_code')->unique();
            $table->string('product_name');
            $table->string('category')->index();
            $table->string('group_name')->nullable();
            $table->decimal('price', 15, 2)->default(0);
            $table->decimal('admin', 15, 2)->default(0);
            $table->decimal('fee', 15, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->enum('cmd', ['prepaid', 'pasca'])->default('prepaid')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loketbayar_products');
        Schema::dropIfExists('digiflazz_products');
    }
};
