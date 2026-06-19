<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ppob_categories', function (Blueprint $table) {
            $table->string('inquiry_sku', 100)->nullable()->after('inquiry_type');
            $table->string('inquiry_provider', 30)->nullable()->after('inquiry_sku');
        });

        // Default untuk Token PLN: pakai SKU Loket Bayar
        DB::table('ppob_categories')
            ->where('name', 'Token PLN')
            ->update([
                'inquiry_sku'      => 'PLNPRE300020',
                'inquiry_provider' => 'loketbayar',
            ]);
    }

    public function down(): void
    {
        Schema::table('ppob_categories', function (Blueprint $table) {
            $table->dropColumn(['inquiry_sku', 'inquiry_provider']);
        });
    }
};
