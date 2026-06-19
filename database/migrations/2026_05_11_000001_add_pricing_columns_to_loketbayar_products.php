<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('loketbayar_products', function (Blueprint $table) {
            $table->decimal('price_level_2', 15, 2)->nullable()->after('price');
            $table->decimal('price_level_3', 15, 2)->nullable()->after('price_level_2');
            $table->decimal('promo_price', 15, 2)->nullable()->after('price_level_3');
            $table->date('promo_start_date')->nullable()->after('promo_price');
            $table->date('promo_end_date')->nullable()->after('promo_start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loketbayar_products', function (Blueprint $table) {
            $table->dropColumn([
                'price_level_2',
                'price_level_3',
                'promo_price',
                'promo_start_date',
                'promo_end_date',
            ]);
        });
    }
};
