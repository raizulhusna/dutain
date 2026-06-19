<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Read-only transaction history for the mobile app.
 *
 * Channel-based payment creation has been removed: top-up now flows through
 * `TopupController` (OnixPayz QRIS) and PPOB purchases flow through their
 * dedicated controllers.
 */
class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()
            ->transactions()
            ->whereNotIn('category', ['qris_payment', 'qris_withdraw'])
            ->latest();

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        return response()->json($query->paginate(25));
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();

        // Support lookup by primary key (numeric) atau order_id (string).
        // Mobile client mengirim order_id (mis. "PPOB-XXXXXXXXXXXX").
        $query = $user->transactions();
        $transaction = is_numeric($id)
            ? $query->find($id)
            : $query->where('order_id', $id)->first();

        if (!$transaction) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        // Decode `note` JSON jadi array agar client tidak perlu parse manual.
        // `note` menyimpan PLN meta (token, kwh, customer_name, meter_no,
        // tariff_daya, dll) yang di-set oleh webhook Digiflazz.
        $note = $transaction->note;
        $noteData = null;
        if (is_string($note) && $note !== '') {
            $decoded = json_decode($note, true);
            if (is_array($decoded)) {
                $noteData = $decoded;
            }
        }

        $meta = $noteData ?? [];

        return response()->json([
            'status' => 'success',
            'transaction' => $transaction,
            'data' => array_merge($transaction->toArray(), [
                'note_data' => $noteData,
                'meta' => $meta,
            ]),
        ]);
    }

    public function updateNote(Request $request, $id)
    {
        $request->validate([
            'note' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $query = $user->transactions();
        $transaction = is_numeric($id)
            ? $query->find($id)
            : $query->where('order_id', $id)->first();

        if (!$transaction) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        $transaction->update(['note' => $request->note]);

        return response()->json([
            'message' => 'Catatan berhasil diperbarui',
            'transaction' => $transaction,
        ]);
    }
}
