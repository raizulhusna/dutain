<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Transfer;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransferController extends Controller
{
    public function __construct(private PushNotificationService $pushNotificationService)
    {
    }

    public function store(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:255',
            'pin' => 'nullable|string',
            'biometric_auth' => 'nullable|boolean',
            'scheduled_at' => 'nullable|date|after:now',
        ]);

        $sender = $request->user();

        if ($sender->pin_required && !$request->boolean('biometric_auth') && $sender->pin !== $request->pin) {
            return response()->json(['message' => 'PIN salah'], 422);
        }

        if ($sender->balance < $request->amount) {
            return response()->json(['message' => 'Insufficient balance'], 422);
        }

        $receiver = User::findOrFail($request->receiver_id);

        $transfer = DB::transaction(function () use ($sender, $receiver, $request) {
            $sender->decrement('balance', $request->amount);
            $receiver->increment('balance', $request->amount);

            $transfer = Transfer::create([
                'sender_id' => $sender->id,
                'receiver_id' => $receiver->id,
                'amount' => $request->amount,
                'notes' => $request->notes,
                'status' => $request->scheduled_at ? 'pending' : 'completed',
                'scheduled_at' => $request->scheduled_at,
            ]);

            Transaction::create([
                'user_id' => $sender->id,
                'name' => 'Transfer to ' . $receiver->name,
                'amount' => $request->amount,
                'type' => 'expense',
                'category' => 'transfer',
                'order_id' => 'TRF-' . $transfer->id,
            ]);

            Transaction::create([
                'user_id' => $receiver->id,
                'name' => 'Transfer from ' . $sender->name,
                'amount' => $request->amount,
                'type' => 'income',
                'category' => 'transfer',
                'order_id' => 'TRF-' . $transfer->id,
            ]);

            return $transfer;
        });

        $this->pushNotificationService->sendToUser(
            $sender->fresh(),
            'Transfer berhasil',
            'Transfer ke ' . $receiver->name . ' sebesar Rp ' . number_format((float) $request->amount, 0, ',', '.'),
            'transfer',
            '#1565C0',
            [
                'type' => 'transfer_out',
                'amount' => (string) $request->amount,
                'transfer_id' => (string) $transfer->id,
            ]
        );

        $this->pushNotificationService->sendToUser(
            $receiver->fresh(),
            'Dana masuk',
            'Anda menerima transfer dari ' . $sender->name . ' sebesar Rp ' . number_format((float) $request->amount, 0, ',', '.'),
            'transfer',
            '#2E7D32',
            [
                'type' => 'transfer_in',
                'amount' => (string) $request->amount,
                'transfer_id' => (string) $transfer->id,
            ]
        );

        return response()->json(['message' => 'Transfer successful', 'transfer' => $transfer]);
    }

    public function index(Request $request)
    {
        $transfers = Transfer::where('sender_id', $request->user()->id)
            ->orWhere('receiver_id', $request->user()->id)
            ->with(['sender:id,name', 'receiver:id,name'])
            ->latest()
            ->paginate(25);

        return response()->json($transfers);
    }
}
