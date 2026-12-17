<?php
// Step 2: check the payment on the server before you deliver anything.
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

startSession();
$input = requirePost();
$order = $_SESSION['order'] ?? null;
$paymentId = is_string($input['razorpay_payment_id'] ?? null) ? $input['razorpay_payment_id'] : '';
$signature = is_string($input['razorpay_signature'] ?? null) ? $input['razorpay_signature'] : '';

if (!$order || !$razorpay->isValidPayment($order['id'], $paymentId, $signature)) {
    sendJson(['error' => 'Payment could not be verified'], 400);
}

try {
    $payment = $razorpay->getPayment($paymentId);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    sendJson(['status' => 'pending', 'message' => 'Payment received. Confirmation is taking longer than usual.'], 202);
}

if (($payment['order_id'] ?? '') !== $order['id'] || (int) ($payment['amount'] ?? 0) !== $order['amount']
    || ($payment['currency'] ?? '') !== 'INR') {
    sendJson(['error' => 'Payment does not match the order'], 400);
}

if (($payment['status'] ?? '') !== 'captured') {
    sendJson(['status' => 'pending', 'message' => 'Payment received, waiting for confirmation.'], 202);
}

// Mark the order as paid in your database here.
unset($_SESSION['order']);
sendJson(['status' => 'paid']);
