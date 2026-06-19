<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReceiptSetting;
use Illuminate\Http\Request;

class ReceiptSettingsController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $settings = ReceiptSetting::firstOrNew(['user_id' => $user->id]);

        return response()->json([
            'status' => 'success',
            'data' => $this->formatSettings($settings),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'store_name'     => 'nullable|string|max:255',
            'phone'          => 'nullable|string|max:30',
            'province_code'  => 'nullable|string|max:10',
            'province_name'  => 'nullable|string|max:255',
            'regency_code'   => 'nullable|string|max:10',
            'city'           => 'nullable|string|max:255',
            'district_code'  => 'nullable|string|max:15',
            'district'       => 'nullable|string|max:255',
            'village_code'   => 'nullable|string|max:20',
            'village'        => 'nullable|string|max:255',
            'street'         => 'nullable|string|max:500',
            'thanks_message' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $settings = ReceiptSetting::updateOrCreate(
            ['user_id' => $user->id],
            $validated
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaturan struk disimpan',
            'data'    => $this->formatSettings($settings),
        ]);
    }

    private function formatSettings(ReceiptSetting $settings): array
    {
        return [
            'store_name'     => (string) ($settings->store_name ?? ''),
            'phone'          => (string) ($settings->phone ?? ''),
            'province_code'  => (string) ($settings->province_code ?? ''),
            'province_name'  => (string) ($settings->province_name ?? ''),
            'regency_code'   => (string) ($settings->regency_code ?? ''),
            'city'           => (string) ($settings->city ?? ''),
            'district_code'  => (string) ($settings->district_code ?? ''),
            'district'       => (string) ($settings->district ?? ''),
            'village_code'   => (string) ($settings->village_code ?? ''),
            'village'        => (string) ($settings->village ?? ''),
            'street'         => (string) ($settings->street ?? ''),
            'thanks_message' => (string) ($settings->thanks_message ?? 'Terimakasih telah berbelanja'),
        ];
    }
}
