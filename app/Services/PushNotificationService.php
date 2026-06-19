<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FcmNotification;

class PushNotificationService
{
    public function sendToUser(User $user, string $title, string $message, ?string $icon = null, ?string $color = null, array $data = []): void
    {
        Notification::create([
            'user_id' => $user->id,
            'title' => $title,
            'message' => $message,
            'icon' => $icon,
            'color' => $color,
            'is_read' => false,
        ]);

        if (!$user->fcm_token) {
            return;
        }

        try {
            $serviceAccountPath = config('services.fcm.service_account_json');

            if (!$serviceAccountPath || !file_exists($serviceAccountPath)) {
                throw new \RuntimeException('FCM service account file not found.');
            }

            $messaging = (new Factory)
                ->withServiceAccount($serviceAccountPath)
                ->createMessaging();

            $cloudMessage = CloudMessage::new()
                ->withToken($user->fcm_token)
                ->withNotification(FcmNotification::create($title, $message))
                ->withData(collect($data)->map(fn ($v) => (string) $v)->toArray());

            $messaging->send($cloudMessage);

            Log::info('FCM push sent successfully', ['user_id' => $user->id]);
        } catch (\Throwable $e) {
            Log::warning('Failed to send FCM push', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
