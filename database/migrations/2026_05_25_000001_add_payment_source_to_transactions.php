<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom `payment_source` di table `transactions` untuk tracking
     * sumber pembayaran. Nilai: 'saldo' (default) atau 'limit' (PPOB pakai
     * fasilitas kredit limit yang nanti ditagih).
     *
     * Backfill: tx yang punya pasangan BankTransfer dengan bank_code=LIMIT
     * (di-create saat purchase via limit) → set 'limit'. Lainnya 'saldo'.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_source', 20)
                ->default('saldo')
                ->after('status');
        });

        // Backfill berdasarkan keberadaan BankTransfer LIMIT untuk order_id.
        $limitOrderIds = DB::table('bank_transfers')
            ->where('bank_code', 'LIMIT')
            ->pluck('reference_id')
            ->filter()
            ->all();

        if (!empty($limitOrderIds)) {
            DB::table('transactions')
                ->whereIn('order_id', $limitOrderIds)
                ->update(['payment_source' => 'limit']);
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('payment_source');
        });
    }
};
