<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->boolean('token_listrik')->default(false)->index()->after('cmd');
        });

        Schema::table('loketbayar_products', function (Blueprint $table) {
            $table->boolean('token_listrik')->default(false)->index()->after('cmd');
        });

        DB::table('digiflazz_products')
            ->where('cmd', 'prepaid')
            ->where('local_category', 'Token Listrik')
            ->update(['token_listrik' => true]);

        DB::table('loketbayar_products')
            ->where('cmd', 'prepaid')
            ->where('category', 'PLN')
            ->where('group_name', 'PLNPREPAID')
            ->update(['token_listrik' => true]);
    }

    public function down(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropColumn('token_listrik');
        });

        Schema::table('loketbayar_products', function (Blueprint $table) {
            $table->dropColumn('token_listrik');
        });
    }
};
