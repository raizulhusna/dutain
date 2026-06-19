<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->decimal('promo_price', 12, 2)->nullable()->after('price_platinum');
            $table->timestamp('promo_start')->nullable()->after('promo_price');
            $table->timestamp('promo_end')->nullable()->after('promo_start');
        });
    }

    public function down(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropColumn(['promo_price', 'promo_start', 'promo_end']);
        });
    }
};
