<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('kyc_ktp', 500)->nullable()->after('kyc_verified');
            $table->string('kyc_selfie', 500)->nullable()->after('kyc_ktp');
            $table->string('kyc_status', 20)->default('none')->after('kyc_selfie'); // none, pending, approved, rejected
            $table->integer('coins')->default(0)->after('total_topup');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['kyc_ktp', 'kyc_selfie', 'kyc_status', 'coins']);
        });
    }
};
