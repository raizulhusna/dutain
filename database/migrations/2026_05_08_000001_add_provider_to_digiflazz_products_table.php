<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->enum('provider', ['digiflazz', 'loketbayar'])
                ->default('digiflazz')
                ->after('id')
                ->index();
        });

        DB::statement("UPDATE digiflazz_products SET provider = 'digiflazz' WHERE provider IS NULL OR provider = ''");

        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropUnique('digiflazz_products_buyer_sku_code_unique');
        });

        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->unique(['provider', 'buyer_sku_code'], 'digiflazz_products_provider_sku_unique');
        });
    }

    public function down(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropUnique('digiflazz_products_provider_sku_unique');
        });

        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->unique('buyer_sku_code', 'digiflazz_products_buyer_sku_code_unique');
            $table->dropColumn('provider');
        });
    }
};
