<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("merchant_kyc", function (Blueprint $table) {
            $table->id();
            $table->foreignId("user_id")->constrained()->onDelete("cascade");
            $table->string("store_name");
            $table->string("owner_name");
            $table->string("phone");
            $table->string("account_number");
            $table->text("address");
            $table->string("ktp_photo");
            $table->string("selfie_photo");
            $table->string("business_type");
            $table->enum("status", ["pending", "approved", "rejected"])->default("pending");
            $table->string("rejected_reason")->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("merchant_kyc");
    }
};
