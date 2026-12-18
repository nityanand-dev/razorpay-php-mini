<?php
declare(strict_types=1);

namespace NityanandDev;

/** Minimal Razorpay client: create an order, read a payment, and check signatures. */
final class Razorpay
{
    public function __construct(
        private string $keyId,
        private string $keySecret,
        private string $baseUrl = 'https://api.razorpay.com/v1'
    ) {
        if ($keyId === '' || $keySecret === '') {
            throw new \InvalidArgumentException('Razorpay key ID and secret are required');
        }
    }

    /** @param int $amount Amount in paise: 49900 means 499 rupees */
    public function createOrder(int $amount, string $receipt): array
    {
        if ($amount < 100) {
            throw new \InvalidArgumentException('Amount must be at least 100 paise');
        }
        return $this->request('POST', '/orders', [
            'amount' => $amount,
            'currency' => 'INR',
            'receipt' => $receipt, // up to 40 characters
        ]);
    }

    public function getPayment(string $paymentId): array
    {
        return $this->request('GET', '/payments/' . rawurlencode($paymentId));
    }

    /** Use the order ID saved on your server, never the one sent by the browser. */
    public function isValidPayment(string $orderId, string $paymentId, string $signature): bool
    {
        return $orderId !== '' && $paymentId !== ''
            && hash_equals(hash_hmac('sha256', $orderId . '|' . $paymentId, $this->keySecret), $signature);
    }

    /** $rawBody must be the exact request body, before json_decode. */
    public static function isValidWebhook(string $rawBody, string $signature, string $webhookSecret): bool
    {
        return $webhookSecret !== ''
            && hash_equals(hash_hmac('sha256', $rawBody, $webhookSecret), $signature);
    }

    private function request(string $method, string $path, ?array $body = null): array
    {
        $curl = curl_init($this->baseUrl . $path);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $this->keyId . ':' . $this->keySecret,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);
        if ($body !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
            curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        }
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($response === false) {
            throw new \RuntimeException('Could not reach Razorpay: ' . curl_error($curl));
        }
        $data = json_decode($response, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            $reason = is_array($data) ? ($data['error']['description'] ?? 'unknown error') : 'unreadable reply';
            throw new \RuntimeException("Razorpay error ($status): $reason");
        }
        return $data;
    }
}
