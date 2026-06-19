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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female'])->nullable();
            $table->string('address')->nullable();
            $table->string('avatar')->nullable();
            $table->string('pin', 4)->nullable();
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('language')->default('en');
            $table->boolean('face_id_enabled')->default(false);
            $table->boolean('dark_mode')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'date_of_birth', 'gender', 'address', 'avatar', 'pin', 'balance', 'language', 'face_id_enabled', 'dark_mode']);
        });
    }
};
