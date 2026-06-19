<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QrisMerchant;
use App\Models\QrisTransaction;
use App\Models\User;
use Illuminate\Http\Request;

class QrisMerchantController extends Controller
{
    public function index(Request $request)
    {
        $query = QrisMerchant::with('user');

        $status = $request->get('status', 'pending');
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('business_name', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $merchants = $query->orderBy('created_at', 'desc')->paginate(25);

        return view('admin.qris.index', compact('merchants', 'status'));
    }

    public function show(QrisMerchant $merchant)
    {
        $merchant->load('user');
        $transactions = QrisTransaction::where('merchant_user_id', $merchant->user_id)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('admin.qris.show', compact('merchant', 'transactions'));
    }

    public function approve(QrisMerchant $merchant)
    {
        $merchant->update(['status' => 'approved']);
        $merchant->user->update(['qris_merchant_active' => true]);

        return redirect()->route('admin.qris.index')->with('success', "Merchant {$merchant->business_name} berhasil disetujui.");
    }

    public function reject(Request $request, QrisMerchant $merchant)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $merchant->update([
            'status' => 'rejected',
            'reject_reason' => $request->reason,
        ]);

        return redirect()->route('admin.qris.index')->with('success', "Merchant {$merchant->business_name} ditolak.");
    }
}
