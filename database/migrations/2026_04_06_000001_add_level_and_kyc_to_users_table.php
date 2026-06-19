<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('level', 20)->default('bronze')->after('balance');
            $table->boolean('kyc_verified')->default(false)->after('level');
            $table->decimal('total_topup', 15, 2)->default(0)->after('kyc_verified');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['level', 'kyc_verified', 'total_topup']);
        });
    }
};
