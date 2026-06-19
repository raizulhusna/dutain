<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;

class BankTransferController extends Controller
{
    public function index()
    {
        $transfers = BankTransfer::with('user')->latest()->get();

        return view('admin.bank-transfers.index', compact('transfers'));
    }
}
