<?php
// Step 3: Razorpay calls this even if the customer closes the browser after paying.
declare(strict_types=1);
use NityanandDev\Razorpay;

require __DIR__ . '/bootstrap.php';

$body = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

if (!Razorpay::isValidWebhook($body, $signature, $config['webhook_secret'])) {
    sendJson(['error' => 'Invalid signature'], 400);
}

$event = json_decode($body, true);
if (($event['event'] ?? '') === 'payment.captured') {
    $payment = $event['payload']['payment']['entity'] ?? [];
    // Find the order by $payment['order_id'], check the amount, and mark it as paid.
    // The same event can arrive more than once, so skip orders that are already paid.
}

sendJson(['ok' => true]);
