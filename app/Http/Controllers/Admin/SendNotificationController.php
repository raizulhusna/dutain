<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class SendNotificationController extends Controller
{
    public function index()
    {
        $notifications = Notification::with('user:id,name,phone')
            ->latest()
            ->paginate(30);

        $users = User::select('id', 'name', 'phone')
            ->where('is_admin', false)
            ->orderBy('name')
            ->get();

        $totalUsers = User::where('is_admin', false)->count();

        return view('admin.notifications.index', compact('notifications', 'users', 'totalUsers'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'target' => 'required|in:all,single',
            'user_id' => 'required_if:target,single|nullable|exists:users,id',
            'icon' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:7',
        ]);

        $pushService = app(PushNotificationService::class);
        $sent = 0;

        if ($request->target === 'single') {
            $user = User::findOrFail($request->user_id);
            $pushService->sendToUser(
                $user,
                $request->title,
                $request->message,
                $request->icon,
                $request->color,
                ['type' => 'admin_broadcast']
            );
            $sent = 1;
        } else {
            // Mass notification — send to all non-admin users
            User::where('is_admin', false)->chunk(100, function ($users) use ($pushService, $request, &$sent) {
                foreach ($users as $user) {
                    $pushService->sendToUser(
                        $user,
                        $request->title,
                        $request->message,
                        $request->icon,
                        $request->color,
                        ['type' => 'admin_broadcast']
                    );
                    $sent++;
                }
            });
        }

        return redirect()->route('admin.notifications.index')
            ->with('success', "Notifikasi berhasil dikirim ke {$sent} pengguna.");
    }
}
