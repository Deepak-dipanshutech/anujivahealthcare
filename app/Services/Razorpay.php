<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class Razorpay
{
    public function enabled(): bool
    {
        return filled($this->key()) && filled(config('services.razorpay.secret'))
            && (! app()->isProduction() || filled(config('services.razorpay.webhook_secret')));
    }

    public function key(): ?string
    {
        return config('services.razorpay.key');
    }

    public static function paise(float|string $rupees): int
    {
        return (int) round((float) $rupees * 100);
    }

    /** Returns the Razorpay order id. */
    public function createOrder(string $receipt, float|string $amount): string
    {
        return Http::withBasicAuth($this->key(), config('services.razorpay.secret'))
            ->timeout(20)
            ->post('https://api.razorpay.com/v1/orders', [
                'receipt' => $receipt,
                'amount' => self::paise($amount),
                'currency' => 'INR',
                'payment_capture' => 1,
            ])
            ->throw()
            ->json('id');
    }

    public function validPayment(string $orderId, string $paymentId, string $signature): bool
    {
        return hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('services.razorpay.secret')), $signature);
    }

    public function validWebhook(string $body, string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');

        return $secret !== '' && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }
}
