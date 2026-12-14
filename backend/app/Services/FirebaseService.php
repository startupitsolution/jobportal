<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging sender (HTTP v1).
 * Requires FIREBASE_CREDENTIALS env pointing to a service-account JSON file.
 * Degrades gracefully when not configured.
 */
class FirebaseService
{
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): int
    {
        $accessToken = $this->accessToken();
        if (!$accessToken) {
            Log::debug('FCM skipped: credentials not configured.');
            return 0;
        }

        $projectId = $this->projectId();
        $sent = 0;
        foreach (array_chunk($tokens, 50) as $chunk) {
            foreach ($chunk as $token) {
                $response = Http::withToken($accessToken)
                    ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                        'message' => [
                            'token' => $token,
                            'notification' => ['title' => $title, 'body' => $body],
                            'data' => array_map('strval', $data),
                        ],
                    ]);
                if ($response->successful()) $sent++;
            }
        }
        return $sent;
    }

    private function accessToken(): ?string
    {
        $credentials = config('services.fcm.credentials');
        if (!$credentials || !file_exists($credentials)) return null;

        try {
            $client = new \Google\Client();
            $client->setAuthConfig($credentials);
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            $client->fetchAccessTokenWithRefreshToken();
            return $client->getAccessToken()['access_token'] ?? null;
        } catch (\Throwable $e) {
            Log::warning('FCM auth failed: ' . $e->getMessage());
            return null;
        }
    }

    private function projectId(): string
    {
        $credentials = config('services.fcm.credentials');
        $json = $credentials && file_exists($credentials) ? json_decode(file_get_contents($credentials), true) : [];
        return $json['project_id'] ?? 'jobportal';
    }
}
