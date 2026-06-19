<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('bank_code', 20);
            $table->string('bank_name', 100);
            $table->string('account_number', 50);
            $table->string('account_name', 255)->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('fee', 15, 2)->default(3300);
            $table->decimal('total', 15, 2);
            $table->string('notes', 255)->nullable();
            $table->string('status', 20)->default('completed'); // completed, pending, failed
            $table->string('reference_id', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfers');
    }
};
