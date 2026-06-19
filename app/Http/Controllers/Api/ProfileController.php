<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    public function levelDetail(Request $request)
    {
        $user = $request->user();
        $user->recalculateLevel();
        $user->refresh();

        $levels = [
            'bronze' => [
                'name' => 'Bronze',
                'min_topup' => 0,
                'kyc_required' => false,
                'benefits' => [
                    'Akses pembelian pulsa, data, dan layanan PPOB',
                    'Harga standar untuk semua produk',
                ],
            ],
            'gold' => [
                'name' => 'Gold',
                'min_topup' => 500000,
                'kyc_required' => true,
                'benefits' => [
                    'Harga produk lebih murah dari Bronze',
                    'Akses fitur transfer dan pembayaran premium',
                    'Prioritas customer support',
                ],
            ],
            'platinum' => [
                'name' => 'Platinum',
                'min_topup' => 2500000,
                'kyc_required' => true,
                'benefits' => [
                    'Harga produk paling murah',
                    'Akses semua fitur premium',
                    'Customer support prioritas tertinggi',
                    'Cashback khusus untuk transaksi tertentu',
                ],
            ],
        ];

        return response()->json([
            'status' => 'success',
            'data' => [
                'current_level' => $user->level ?? 'bronze',
                'kyc_verified' => (bool) $user->kyc_verified,
                'total_topup' => (float) $user->total_topup,
                'levels' => $levels,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|nullable|email|max:255|unique:users,email,' . $request->user()->id,
            'phone' => 'sometimes|string|max:20',
            'date_of_birth' => 'sometimes|date',
            'gender' => 'sometimes|in:male,female',
            'address' => 'sometimes|string|max:500',
            'language' => 'sometimes|string|max:10',
            'face_id_enabled' => 'sometimes|boolean',
            'dark_mode' => 'sometimes|boolean',
        ]);

        $request->user()->update($request->only([
            'name', 'email', 'phone', 'date_of_birth', 'gender',
            'address', 'language', 'face_id_enabled', 'dark_mode',
        ]));

        return response()->json([
            'message' => 'Profile updated',
            'user' => $request->user()->fresh(),
        ]);
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate(['avatar' => 'required|image|max:2048']);

        $path = $request->file('avatar')->store('avatars', 'public');
        $request->user()->update(['avatar' => $path]);

        return response()->json([
            'message' => 'Avatar uploaded',
            'avatar' => $path,
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|confirmed|min:6',
        ]);

        if (!Hash::check($request->current_password, $request->user()->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $request->user()->update(['password' => $request->password]);

        return response()->json(['message' => 'Password changed successfully']);
    }

    public function uploadKyc(Request $request)
    {
        $request->validate([
            'kyc_ktp' => 'required|image|max:5120',
            'kyc_selfie' => 'required|image|max:5120',
        ]);

        $user = $request->user();

        if ($user->kyc_status === 'approved') {
            return response()->json(['message' => 'KYC sudah diverifikasi'], 422);
        }

        $ktpPath = $request->file('kyc_ktp')->store('kyc', 'public');
        $selfiePath = $request->file('kyc_selfie')->store('kyc', 'public');

        $user->update([
            'kyc_ktp' => $ktpPath,
            'kyc_selfie' => $selfiePath,
            'kyc_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'KYC berhasil diupload, menunggu verifikasi',
            'kyc_status' => 'pending',
        ]);
    }

    public function kycStatus(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'data' => [
                'kyc_status' => $user->kyc_status ?? 'none',
                'kyc_verified' => (bool) $user->kyc_verified,
            ],
        ]);
    }

    public function approveKyc(Request $request)
    {
        $request->validate(['user_id' => 'required|exists:users,id']);

        $user = \App\Models\User::findOrFail($request->user_id);
        $user->update([
            'kyc_status' => 'approved',
            'kyc_verified' => true,
        ]);
        $user->recalculateLevel();

        return response()->json(['message' => 'KYC approved']);
    }
}
