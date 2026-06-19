<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->decimal('price_bronze', 15, 2)->nullable()->after('price');
            $table->decimal('price_gold', 15, 2)->nullable()->after('price_bronze');
            $table->decimal('price_platinum', 15, 2)->nullable()->after('price_gold');
        });

        // Set default tier prices based on current price with markup
        // Bronze = price + 5%, Gold = price + 3%, Platinum = price (base)
        \Illuminate\Support\Facades\DB::statement("
            UPDATE digiflazz_products
            SET price_bronze = ROUND(price * 1.05, 2),
                price_gold = ROUND(price * 1.03, 2),
                price_platinum = price
        ");
    }

    public function down(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropColumn(['price_bronze', 'price_gold', 'price_platinum']);
        });
    }
};
