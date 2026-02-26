<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class FirebaseService
{
    private ?array $credentials = null;

    /**
     * Send a push notification to a specific FCM token.
     */
    public function sendToToken(string $fcmToken, string $title, string $body, array $data = []): bool
    {
        try {
            $credentials = $this->getCredentials();
            $projectId = $credentials['project_id'];
            $accessToken = $this->getAccessToken();

            if (!$accessToken) {
                Log::error('Firebase: Failed to obtain access token');
                return false;
            }

            $message = [
                'message' => [
                    'token' => $fcmToken,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                ],
            ];

            if (!empty($data)) {
                $message['message']['data'] = array_map('strval', $data);
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->post(
                "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send",
                $message
            );

            if ($response->successful()) {
                Log::info('Firebase: Notification sent successfully', [
                    'token' => substr($fcmToken, 0, 20) . '...',
                    'title' => $title,
                ]);
                return true;
            }

            Log::error('Firebase: Failed to send notification', [
                'status' => $response->status(),
                'response' => $response->json(),
                'token' => substr($fcmToken, 0, 20) . '...',
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('Firebase: Exception while sending notification', [
                'error' => $e->getMessage(),
                'token' => substr($fcmToken, 0, 20) . '...',
            ]);
            return false;
        }
    }

    /**
     * Get an OAuth2 access token for Firebase Cloud Messaging.
     * Tokens are cached for 55 minutes (they expire after 60).
     */
    private function getAccessToken(): ?string
    {
        return Cache::remember('firebase_access_token', 3300, function () {
            try {
                $credentials = $this->getCredentials();
                $jwt = $this->createJwt($credentials);

                $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

                if ($response->successful()) {
                    return $response->json('access_token');
                }

                Log::error('Firebase: Failed to exchange JWT for access token', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                return null;
            } catch (\Exception $e) {
                Log::error('Firebase: Exception while getting access token', [
                    'error' => $e->getMessage(),
                ]);
                return null;
            }
        });
    }

    /**
     * Create a signed JWT for Google OAuth2.
     */
    private function createJwt(array $credentials): string
    {
        $now = time();

        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => $credentials['client_email'],
            'sub' => $credentials['client_email'],
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        ];

        $headerEncoded = $this->base64UrlEncode(json_encode($header));
        $payloadEncoded = $this->base64UrlEncode(json_encode($payload));

        $dataToSign = $headerEncoded . '.' . $payloadEncoded;

        $privateKey = openssl_pkey_get_private($credentials['private_key']);
        if (!$privateKey) {
            throw new \RuntimeException('Firebase: Invalid private key in credentials file');
        }

        $signature = '';
        if (!openssl_sign($dataToSign, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Firebase: Failed to sign JWT');
        }

        return $dataToSign . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * Base64 URL-safe encoding.
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Load and cache the Firebase service account credentials.
     */
    private function getCredentials(): array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $credentialsFile = config('services.fcm.credentials_file');

        if (!file_exists($credentialsFile)) {
            throw new \RuntimeException("Firebase credentials file not found: {$credentialsFile}");
        }

        $contents = file_get_contents($credentialsFile);
        $decoded = json_decode($contents, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException('Firebase: Invalid JSON in credentials file');
        }

        $requiredKeys = ['project_id', 'client_email', 'private_key'];
        foreach ($requiredKeys as $key) {
            if (empty($decoded[$key])) {
                throw new \RuntimeException("Firebase: Missing required key '{$key}' in credentials file");
            }
        }

        $this->credentials = $decoded;

        return $this->credentials;
    }
}
