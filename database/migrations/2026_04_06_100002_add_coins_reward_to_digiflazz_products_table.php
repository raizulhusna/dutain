<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->integer('coins_reward')->default(0)->after('price_platinum');
        });

        // Set default coins: 1 coin per 10.000 of price
        \Illuminate\Support\Facades\DB::statement("
            UPDATE digiflazz_products
            SET coins_reward = GREATEST(1, FLOOR(price / 10000))
        ");
    }

    public function down(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropColumn('coins_reward');
        });
    }
};
