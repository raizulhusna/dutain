<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PpobProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        $settings = DB::table('settings')->pluck('value', 'key')->toArray();
        $adminUsers = User::where('is_admin', true)->get();

        return view('admin.settings.index', compact('settings', 'adminUsers'));
    }

    public function update(Request $request)
    {
        $fields = [
            "app_name", "app_version", "maintenance_mode",
            "min_topup", "min_transfer", "transfer_fee",
            "bank_transfer_fee", "limit_service_fee", "ppob_active_provider",
        ];

        foreach ($fields as $key) {
            if ($request->has($key)) {
                DB::table("settings")->updateOrInsert(
                    ["key" => $key],
                    ["value" => $request->input($key) ?? "", "updated_at" => now()]
                );
            }
        }

        return redirect()->route("admin.settings.index")->with("success", "Pengaturan berhasil disimpan.");
    }

    public function createAdmin(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        User::where('id', $request->user_id)->update([
            'is_admin' => true,
            'admin_access_mode' => 'full',
        ]);

        return redirect()->route('admin.settings.index')->with('success', 'Admin berhasil ditambahkan.');
    }

    public function removeAdmin(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.settings.index')->with('error', 'Tidak bisa menghapus diri sendiri.');
        }

        $user->update([
            'is_admin' => false,
            'admin_access_mode' => null,
        ]);

        return redirect()->route('admin.settings.index')->with('success', 'Admin berhasil dihapus.');
    }

    public function switchPpobProvider(Request $request)
    {
        $data = $request->validate([
            'ppob_active_provider' => 'required|in:digiflazz,loketbayar',
        ]);

        DB::table('settings')->updateOrInsert(
            ['key' => 'ppob_active_provider'],
            ['value' => $data['ppob_active_provider'], 'updated_at' => now()]
        );

        app(PpobProductService::class)->flushCache();

        $label = $data['ppob_active_provider'] === 'loketbayar' ? 'Loket Bayar' : 'Digiflazz';

        return redirect()->route('admin.settings.index')
            ->with('success', "Provider PPOB diubah ke {$label}.");
    }
}
