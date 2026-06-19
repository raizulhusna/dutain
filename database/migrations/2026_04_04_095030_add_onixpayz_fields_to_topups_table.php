<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            $table->string('onixpayz_id')->nullable()->after('status');
            $table->string('reference_id')->nullable()->after('onixpayz_id');
            $table->text('qris_string')->nullable()->after('reference_id');
            $table->timestamp('expires_at')->nullable()->after('qris_string');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('topups', function (Blueprint $table) {
            $table->dropColumn(['onixpayz_id', 'reference_id', 'qris_string', 'expires_at']);
        });
    }
};
