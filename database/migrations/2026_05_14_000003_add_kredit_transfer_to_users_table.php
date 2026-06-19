<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('kredit_verified')->default(false)->after('kyc_verified');
            $table->decimal('kredit_limit', 15, 2)->nullable()->after('kredit_verified');
            $table->boolean('transfer_verified')->default(false)->after('kredit_limit');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kredit_verified', 'kredit_limit', 'transfer_verified']);
        });
    }
};
