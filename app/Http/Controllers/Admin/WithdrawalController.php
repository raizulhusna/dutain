<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;

class WithdrawalController extends Controller
{
    public function index()
    {
        $withdrawals = Transaction::with('user')
            ->where('category', 'withdrawal')
            ->latest()
            ->get();

        return view('admin.withdrawals.index', compact('withdrawals'));
    }
}
