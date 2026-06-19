<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transfer;

class TransferController extends Controller
{
    public function index()
    {
        $transfers = Transfer::with(['sender', 'receiver'])->latest()->get();

        return view('admin.transfers.index', compact('transfers'));
    }
}
