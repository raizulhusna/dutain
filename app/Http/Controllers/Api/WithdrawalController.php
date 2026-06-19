<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WithdrawalController extends Controller
{
    private const MIN_AMOUNT = 10000;

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'contact_id' => 'required|integer|exists:contacts,id',
            'amount' => 'required|numeric|min:' . self::MIN_AMOUNT,
            'pin' => 'nullable|string',
            'biometric_auth' => 'nullable|boolean',
        ]);

        $user = $request->user();

        if ($user->pin_required && !$request->boolean('biometric_auth') && $user->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        $contact = Contact::query()
            ->where('id', $request->integer('contact_id'))
            ->where('user_id', $user->id)
            ->where('category', 'bank')
            ->first();

        if (!$contact) {
            return response()->json(['message' => 'Rekening bank tidak valid'], 422);
        }

        $amount = (float) $request->amount;
        $orderId = 'WDR-' . Str::upper(Str::random(10));

        $transaction = DB::transaction(function () use ($user, $contact, $amount, $orderId) {
            return Transaction::create([
                'user_id' => $user->id,
                'name' => 'Penarikan ke ' . ($contact->email ?: 'Bank'),
                'description' => sprintf(
                    'Request penarikan ke %s - %s (%s)',
                    $contact->name,
                    $contact->phone,
                    $contact->email ?: 'Bank'
                ),
                'amount' => $amount,
                'type' => 'expense',
                'category' => 'withdrawal',
                'order_id' => $orderId,
                'status' => 'pending',
                'customer_no' => $contact->phone,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Permintaan penarikan dibuat. Menunggu konfirmasi admin.',
            'transaction' => $transaction,
        ]);
    }
}
