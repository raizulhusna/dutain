<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class KycController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->whereNotNull('kyc_status');

        $status = $request->get('status', 'pending');
        if ($status !== 'all') {
            $query->where('kyc_status', $status);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('updated_at', 'desc')->paginate(25);

        return view('admin.kyc.index', compact('users', 'status'));
    }

    public function show(User $user)
    {
        return view('admin.kyc.show', compact('user'));
    }

    public function approve(User $user)
    {
        $user->update([
            'kyc_verified' => true,
            'kyc_status' => 'approved',
        ]);

        return redirect()->route('admin.kyc.index')->with('success', "KYC {$user->name} berhasil disetujui.");
    }

    public function reject(Request $request, User $user)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $user->update([
            'kyc_verified' => false,
            'kyc_status' => 'rejected',
        ]);

        return redirect()->route('admin.kyc.index')->with('success', "KYC {$user->name} ditolak.");
    }
}
