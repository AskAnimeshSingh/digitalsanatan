<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Thin Razorpay REST client. Credentials come from admin settings. */
class Razorpay
{
    public function mode(): string
    {
        return setting('razorpay.mode', 'test') === 'live' ? 'live' : 'test';
    }

    public function keyId(): ?string
    {
        return setting('razorpay.'.$this->mode().'_key_id');
    }

    private function secret(): ?string
    {
        return setting('razorpay.'.$this->mode().'_key_secret');
    }

    public function configured(): bool
    {
        return filled($this->keyId()) && filled($this->secret());
    }

    private function http(): PendingRequest
    {
        if (! $this->configured()) {
            throw new RuntimeException('Online payment is not configured yet. Please contact us.');
        }

        return Http::baseUrl('https://api.razorpay.com/v1')->withBasicAuth($this->keyId(), $this->secret())
            ->acceptJson()->asJson()->timeout(20)->connectTimeout(8);
    }

    public function createOrder(int $paise, string $receipt, string $currency = 'INR'): array
    {
        return $this->http()->post('orders', ['amount' => $paise, 'currency' => $currency, 'receipt' => $receipt, 'payment_capture' => 1])->throw()->json();
    }

    public function payment(string $id): array
    {
        return $this->http()->get('payments/'.$id)->throw()->json();
    }

    public function capture(string $id, int $paise, string $currency = 'INR'): array
    {
        return $this->http()->post("payments/{$id}/capture", ['amount' => $paise, 'currency' => $currency])->throw()->json();
    }

    public function orderPayments(string $orderId): array
    {
        return $this->http()->get("orders/{$orderId}/payments")->throw()->json('items', []);
    }

    public function refund(string $paymentId, int $paise, string $idempotency): array
    {
        return $this->http()->withHeaders(['X-Refund-Idempotency' => $idempotency])
            ->post("payments/{$paymentId}/refund", ['amount' => $paise, 'receipt' => $idempotency])->throw()->json();
    }

    public function validCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        return filled($this->secret()) && hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $this->secret()), $signature);
    }

    public function validWebhookSignature(string $rawBody, string $signature): bool
    {
        $secret = setting('razorpay.webhook_secret');

        return filled($secret) && hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature);
    }
}
