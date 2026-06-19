<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('device_name')->nullable()->after('device_id');
            $table->string('device_platform', 32)->nullable()->after('device_name');
            $table->string('device_app_version', 64)->nullable()->after('device_platform');
            $table->string('last_login_ip', 45)->nullable()->after('device_app_version');
            $table->timestamp('last_login_at')->nullable()->after('last_login_ip');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'device_name',
                'device_platform',
                'device_app_version',
                'last_login_ip',
                'last_login_at',
            ]);
        });
    }
};
