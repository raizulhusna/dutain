<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE topups MODIFY COLUMN `type` ENUM('credit_card', 'phone', 'qris') NOT NULL");
        DB::statement("ALTER TABLE topups MODIFY COLUMN `status` ENUM('pending', 'completed', 'failed', 'expired') NOT NULL DEFAULT 'completed'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE topups MODIFY COLUMN `type` ENUM('credit_card', 'phone') NOT NULL");
        DB::statement("ALTER TABLE topups MODIFY COLUMN `status` ENUM('pending', 'completed', 'failed') NOT NULL DEFAULT 'completed'");
    }
};
