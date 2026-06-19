<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ppob_categories', function (Blueprint $table) {
            // Tipe screen di mobile (generic / inquiry / emoney_picker / topup_game_list / bank_transfer / qris / nfc_toll).
            // 'generic' = screen produk biasa (Pulsa, Paket Data, Token Listrik, dll).
            $table->string('screen_type', 30)->default('generic')->after('type');

            // Input config
            $table->string('input_label', 50)->nullable()->after('initial_brand');
            $table->string('input_hint', 100)->nullable()->after('input_label');
            $table->string('input_keyboard', 20)->default('number')->after('input_hint'); // number | text
            $table->unsignedSmallInteger('input_min_length')->nullable()->after('input_keyboard');
            $table->unsignedSmallInteger('input_max_length')->nullable()->after('input_min_length');

            // Layout produk
            $table->string('product_layout', 10)->default('grid')->after('input_max_length'); // grid | list
            $table->unsignedTinyInteger('product_columns')->default(2)->after('product_layout'); // 1..3
            $table->boolean('show_brand_tabs')->default(true)->after('product_columns');
            $table->boolean('auto_detect_brand')->default(false)->after('show_brand_tabs'); // Pulsa: detect prefix
        });
    }

    public function down(): void
    {
        Schema::table('ppob_categories', function (Blueprint $table) {
            $table->dropColumn([
                'screen_type', 'input_label', 'input_hint', 'input_keyboard',
                'input_min_length', 'input_max_length',
                'product_layout', 'product_columns', 'show_brand_tabs', 'auto_detect_brand',
            ]);
        });
    }
};
