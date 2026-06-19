<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;
use Illuminate\Http\Request;

class PaymentRequestController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'target_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        $paymentRequest = PaymentRequest::create([
            'requester_id' => $request->user()->id,
            'target_id' => $request->target_id,
            'amount' => $request->amount,
            'notes' => $request->notes,
        ]);

        return response()->json(['message' => 'Payment request sent', 'request' => $paymentRequest], 201);
    }

    public function index(Request $request)
    {
        $requests = PaymentRequest::where('requester_id', $request->user()->id)
            ->orWhere('target_id', $request->user()->id)
            ->with(['requester:id,name', 'target:id,name'])
            ->latest()
            ->paginate(25);

        return response()->json($requests);
    }
}
