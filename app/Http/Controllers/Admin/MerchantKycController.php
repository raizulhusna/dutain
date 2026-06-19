<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MerchantKyc;
use App\Models\Transaction;
use Illuminate\Http\Request;

class MerchantKycController extends Controller
{

    public function detail(MerchantKyc $merchant)
    {
        $merchant->load("user");
        $user = $merchant->user;

        // Limit info
        $kreditLimit = (float) ($user->kredit_limit ?? 0);
        $usedLimit = 0.0; // TODO: calculate from actual usage

        // Recent transactions
        $transactions = Transaction::where("user_id", $user->id)
            ->orderBy("created_at", "desc")
            ->limit(20)
            ->get();

        return view("admin.merchant-kyc.detail", compact("merchant", "kreditLimit", "usedLimit", "transactions"));
    }

    public function show(MerchantKyc $merchant)
    {
        $merchant->load("user");
        return view("admin.merchant-kyc.show", compact("merchant"));
    }

    public function approve(Request $request, MerchantKyc $merchant)
    {
        $limit = $request->input("limit", 500000);

        $merchant->update([
            "status" => "approved",
            "kredit_limit" => $limit,
        ]);

        $merchant->user->update([
            "kredit_verified" => true,
            "kredit_limit" => $limit,
            "name" => $merchant->owner_name,
        ]);

        return redirect()->route("admin.merchant-kyc.index")
            ->with("success", "Merchant {$merchant->store_name} berhasil disetujui dengan limit Rp " . number_format($limit, 0, ",", "."));
    }

    public function reject(Request $request, MerchantKyc $merchant)
    {
        $request->validate(["reason" => "required|string|max:200"]);

        $merchant->update([
            "status" => "rejected",
            "rejected_reason" => $request->reason,
        ]);

        return redirect()->route("admin.merchant-kyc.index")
            ->with("success", "Merchant {$merchant->store_name} ditolak.");
    }
}
