<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QrisTransaction;

class QrisTransactionController extends Controller
{
    public function index()
    {
        $transactions = QrisTransaction::with(['merchant', 'payer'])->latest()->get();

        return view('admin.qris-transactions.index', compact('transactions'));
    }
}
