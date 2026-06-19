<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("qris_transactions", function (Blueprint $table) {
            $table->text("note")->nullable()->after("paid_at");
        });
    }

    public function down(): void
    {
        Schema::table("qris_transactions", function (Blueprint $table) {
            $table->dropColumn("note");
        });
    }
};
