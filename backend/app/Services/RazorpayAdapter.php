<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Razorpay REST adapter — avoids the SDK dependency.
 * Order creation + payment signature verification.
 */
class RazorpayAdapter
{
    private const BASE = 'https://api.razorpay.com/v1';

    public function __construct(
        private ?string $key,
        private ?string $secret,
    ) {}

    public function createOrder(array $payload): array
    {
        if (!$this->key || !$this->secret) {
            throw new RuntimeException('Razorpay credentials not configured.');
        }

        $response = Http::withBasicAuth($this->key, $this->secret)
            ->post(self::BASE . '/orders', $payload);

        if (!$response->successful()) {
            throw new RuntimeException('Razorpay order creation failed: ' . $response->body());
        }

        return $response->json();
    }

    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $this->secret);
        return hash_equals($expected, $signature);
    }

    public function fetchPayment(string $paymentId): array
    {
        $response = Http::withBasicAuth($this->key, $this->secret)
            ->get(self::BASE . '/payments/' . $paymentId);

        return $response->successful() ? $response->json() : [];
    }
}
