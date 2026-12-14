<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\NotificationPreference;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Create an in-app (database) notification for a user.
     * Integrates with Laravel's notifications table via a simple DB insert
     * so we don't need custom Notification classes for every event.
     */
    public function send(User|int $user, string $key, array $data = [], ?string $channel = 'database'): void
    {
        $userId = $user instanceof User ? $user->id : $user;
        $user = $user instanceof User ? $user : User::find($userId);
        if (!$user) return;

        $template = NotificationTemplate::where('key', $key)->where('is_active', true)->first();

        $title = $data['title'] ?? $this->render($template?->subject, $data) ?? 'Notification';
        $body = $data['message'] ?? $this->render($template?->body, $data) ?? '';

        // Respect per-user channel preferences
        $prefs = NotificationPreference::firstOrCreate(['user_id' => $userId]);
        $payload = [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\\Notifications\\PlatformNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $userId,
            'data' => json_encode([
                'key' => $key,
                'title' => $title,
                'message' => $body,
                'action_url' => $data['action_url'] ?? null,
                'data' => $data,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('notifications')->insert($payload);

        // Push via FCM if enabled and user allows push
        if (($prefs->push_enabled ?? true) && config('services.fcm.enabled', false)) {
            $this->sendPush($user, $title, $body, $data);
        }
    }

    /**
     * Send the same notification to multiple users.
     */
    public function sendToMany(iterable $userIds, string $key, array $data = []): int
    {
        $count = 0;
        foreach ($userIds as $id) {
            $this->send((int) $id, $key, $data);
            $count++;
        }
        return $count;
    }

    /**
     * Get a user's unread count (used in layouts).
     */
    public function unreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    /**
     * FCM push — stubbed unless FIREBASE_CREDENTIALS configured.
     */
    private function sendPush(User $user, string $title, string $body, array $data = []): void
    {
        $tokens = $user->deviceTokens()->where('is_active', true)->pluck('token');
        if ($tokens->isEmpty()) return;

        $credentials = config('services.fcm.credentials');
        if (!$credentials || !file_exists($credentials)) {
            Log::debug('FCM push skipped — credentials not configured.');
            return;
        }

        // Lazy Firebase send; wrapped so failures never break the flow
        try {
            app(\App\Services\FirebaseService::class)->sendToTokens(
                $tokens->toArray(), $title, $body, $data
            );
        } catch (\Throwable $e) {
            Log::warning('FCM push failed: ' . $e->getMessage());
        }
    }

    private function render(?string $template, array $data): ?string
    {
        if (!$template) return null;
        foreach ($data as $k => $v) {
            if (is_scalar($v)) {
                $template = str_replace('{' . $k . '}', (string) $v, $template);
            }
        }
        $template = str_replace('{site_name}', config('app.name'), $template);
        return $template;
    }
}
