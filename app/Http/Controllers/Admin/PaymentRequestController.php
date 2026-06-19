<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentRequest;

class PaymentRequestController extends Controller
{
    public function index()
    {
        $requests = PaymentRequest::with(['requester', 'target'])->latest()->get();

        return view('admin.payment-requests.index', compact('requests'));
    }
}
