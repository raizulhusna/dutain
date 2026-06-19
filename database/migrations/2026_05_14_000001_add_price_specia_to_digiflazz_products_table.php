<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->decimal('price_specia', 12, 2)->nullable()->after('price_platinum');
        });
    }

    public function down(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropColumn('price_specia');
        });
    }
};
