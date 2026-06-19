<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->string('local_category')->nullable()->after('category');
            $table->string('local_subcategory')->nullable()->after('local_category');

            $table->index('local_category');
            $table->index(['cmd', 'local_category']);
        });

        // Backfill existing records so old data still appears in local tabs.
        \Illuminate\Support\Facades\DB::statement('UPDATE digiflazz_products SET local_category = category WHERE local_category IS NULL');
    }

    public function down(): void
    {
        Schema::table('digiflazz_products', function (Blueprint $table) {
            $table->dropIndex(['cmd', 'local_category']);
            $table->dropIndex(['local_category']);
            $table->dropColumn(['local_category', 'local_subcategory']);
        });
    }
};
