<?php
// Step 1: create the order on the server.
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

startSession();
$input = requirePost();
$productId = is_string($input['product'] ?? null) ? $input['product'] : '';
$product = $config['products'][$productId] ?? null;
if (!$product) {
    sendJson(['error' => 'Unknown product'], 400);
}

try {
    $order = $razorpay->createOrder($product['amount'], 'order_' . bin2hex(random_bytes(8)));
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    sendJson(['error' => 'Could not start the payment. Please try again.'], 502);
}

// In a real shop, save this order in your database with the status "pending".
$_SESSION['order'] = ['id' => $order['id'], 'amount' => $product['amount']];

sendJson([
    'key' => $config['key_id'],
    'order_id' => $order['id'],
    'amount' => $product['amount'],
    'name' => $product['name'],
]);
