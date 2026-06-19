<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add 'transfer' value to cmd enum on loketbayar_products.
     *
     * Alasan: produk Transfer Bank disimpan di table yang sama dengan
     * produk PPOB lainnya, tapi flow inquiry/payment-nya berbeda
     * (disbursement). Pakai cmd terpisah supaya filter & detection mudah.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE loketbayar_products MODIFY cmd ENUM('prepaid','pasca','transfer') NOT NULL DEFAULT 'prepaid'");
    }

    public function down(): void
    {
        // Pastikan tidak ada baris ber-cmd 'transfer' sebelum revert agar
        // ALTER tidak gagal. Kalau ada, biarkan migration yang dependent
        // yang menghapus rows-nya.
        DB::statement("ALTER TABLE loketbayar_products MODIFY cmd ENUM('prepaid','pasca') NOT NULL DEFAULT 'prepaid'");
    }
};
