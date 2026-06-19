<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DigiflazzProduct;
use App\Models\Transaction;
use App\Services\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DigiflazzWebhookController extends Controller
{
    public function handle(Request $request, PushNotificationService $pushNotificationService): JsonResponse
    {
        $data = $request->input('data', []);

        Log::info('Digiflazz webhook received', ['data' => $data]);

        $refId = $data['ref_id'] ?? null;
        $status = $data['status'] ?? null;
        $serialNumber = $data['sn'] ?? $data['serial_number'] ?? null;

        if (!$refId || !$status) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        $transaction = Transaction::where('order_id', $refId)->first();

        if (!$transaction) {
            Log::warning('Digiflazz webhook: transaction not found', ['ref_id' => $refId]);
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        if ($transaction->status === 'completed') {
            return response()->json(['message' => 'Already processed']);
        }

        if ($status === 'Sukses') {
            // Parse SN untuk produk PLN Prabayar (Token).
            // Format Digiflazz: <token>/<customer_name>/<tariff>/<daya>/<kwh>
            //   contoh: "0827-3488-7423-6552-3677/BLOK D27/R1M/900/3,4KWH"
            // Untuk produk lain (pulsa/data), SN biasanya string tunggal
            // (tidak mengandung "/"), jadi parse-nya di-skip.
            $plnMeta = $this->parsePlnSerialNumber($serialNumber, $transaction);

            $updateData = [
                'status' => 'completed',
                'provider_ref' => $serialNumber,
            ];

            if (!empty($plnMeta)) {
                // Merge dengan note existing (kalau ada) supaya tidak
                // overwrite data lain yang sudah disimpan saat purchase.
                $existing = [];
                if (is_string($transaction->note) && $transaction->note !== '') {
                    $decoded = json_decode($transaction->note, true);
                    if (is_array($decoded)) {
                        $existing = $decoded;
                    }
                }
                $merged = array_merge($existing, $plnMeta);
                $updateData['note'] = json_encode(
                    array_filter($merged, fn ($v) => $v !== null && $v !== '')
                );
            }

            $transaction->update($updateData);

            // Award coins from product
            $skuCode = $data['buyer_sku_code'] ?? null;
            if ($skuCode) {
                $product = DigiflazzProduct::where('buyer_sku_code', $skuCode)->first();
                if ($product && $product->coins_reward > 0) {
                    $transaction->user->increment('coins', $product->coins_reward);
                }
            }

            Log::info('Digiflazz transaction completed', [
                'transaction_id' => $transaction->id,
                'ref_id' => $refId,
                'sn' => $serialNumber,
            ]);

            $pushNotificationService->sendToUser(
                $transaction->user,
                'Transaksi berhasil',
                $transaction->name . ' berhasil diproses',
                'ppob',
                '#43A047',
                [
                    'type' => 'ppob_completed',
                    'transaction_id' => (string) $transaction->id,
                ]
            );
        } elseif ($status === 'Gagal') {
            // Refund balance
            $transaction->user->increment('balance', $transaction->amount);
            $transaction->update(['status' => 'failed']);

            Log::info('Digiflazz transaction failed, refunded', [
                'transaction_id' => $transaction->id,
                'ref_id' => $refId,
                'amount_refunded' => $transaction->amount,
            ]);

            $pushNotificationService->sendToUser(
                $transaction->user,
                'Transaksi gagal',
                $transaction->name . ' gagal. Saldo dikembalikan.',
                'ppob',
                '#E53935',
                [
                    'type' => 'ppob_failed',
                    'transaction_id' => (string) $transaction->id,
                ]
            );
        }

        return response()->json(['message' => 'OK']);
    }

    /**
     * Parse SN PLN Prabayar dari Digiflazz menjadi field-field detail.
     *
     * Format SN PLN: <token>/<customer_name>/<tariff>/<daya>/<kwh>
     *   contoh: "0827-3488-7423-6552-3677/BLOK D27/R1M/900/3,4KWH"
     *
     * Untuk transaksi non-PLN (pulsa, data, e-money, voucher), SN tidak
     * mengikuti format ini, jadi method mengembalikan array kosong.
     *
     * Heuristik deteksi PLN: kategori transaksi mengandung "pln"/"listrik"/
     * "token" ATAU SN punya >= 4 segmen yang dipisah "/" dan segmen pertama
     * pakai pola token PLN (4 grup angka 4 digit dipisah "-").
     */
    private function parsePlnSerialNumber(?string $sn, Transaction $transaction): array
    {
        if (!is_string($sn) || $sn === '' || !str_contains($sn, '/')) {
            return [];
        }

        $parts = array_map('trim', explode('/', $sn));
        if (count($parts) < 4) {
            return [];
        }

        $category = strtolower((string) $transaction->category);
        $name = strtolower((string) $transaction->name);
        $isPlnLike = str_contains($category, 'pln')
            || str_contains($category, 'listrik')
            || str_contains($category, 'token')
            || str_contains($name, 'pln')
            || str_contains($name, 'listrik')
            || str_contains($name, 'token');

        // Token PLN selalu 20 digit dipisah "-" jadi 5 grup x 4 digit.
        $tokenLooksValid = (bool) preg_match('/^\d{4}-\d{4}-\d{4}-\d{4}-\d{4}$/', $parts[0]);

        if (!$isPlnLike && !$tokenLooksValid) {
            return [];
        }

        // Format Digiflazz: token / customer_name / tariff / daya / kwh
        $token        = $parts[0] ?? null;
        $customerName = $parts[1] ?? null;
        $tariff       = $parts[2] ?? null;
        $daya         = $parts[3] ?? null;
        $kwhRaw       = $parts[4] ?? null;

        // Normalisasi kwh: hilangkan suffix "KWH" dan ganti koma jadi titik.
        $kwh = null;
        if (is_string($kwhRaw) && $kwhRaw !== '') {
            $cleaned = preg_replace('/\s*kwh\s*$/i', '', $kwhRaw);
            $kwh = str_replace(',', '.', (string) $cleaned);
        }

        // Tariff/Daya gabungan untuk display (mis. "R1M/900VA" atau "R1/1300").
        // Daya kadang sudah punya suffix VA, kadang belum. Biarkan apa adanya.
        $tariffDaya = null;
        if ($tariff && $daya) {
            $tariffDaya = $tariff . '/' . $daya;
        }

        return array_filter([
            'token'         => $token,
            'customer_name' => $customerName,
            'tariff'        => $tariff,
            'daya'          => $daya,
            'tariff_daya'   => $tariffDaya,
            'kwh'           => $kwh,
            'serial_number' => $sn,
            // Field meter_no tidak ada di SN Digiflazz; akan tetap kosong
            // kecuali sudah disimpan saat purchase / inquiry.
        ], fn ($v) => $v !== null && $v !== '');
    }
}
