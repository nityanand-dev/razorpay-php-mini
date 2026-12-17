<?php
// Stands in for Razorpay during tests.
header('Content-Type: application/json');
if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'rzp_test_key' || ($_SERVER['PHP_AUTH_PW'] ?? '') !== 'secret') {
    http_response_code(401);
    exit('{"error":{"description":"Authentication failed"}}');
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/orders') {
    $input = json_decode(file_get_contents('php://input'), true);
    exit(json_encode(['id' => 'order_test1', 'amount' => $input['amount'], 'currency' => $input['currency']]));
}
$payments = [
    '/payments/pay_ok' => ['order_id' => 'order_test1', 'amount' => 49900, 'currency' => 'INR', 'status' => 'captured'],
    '/payments/pay_wait' => ['order_id' => 'order_test1', 'amount' => 49900, 'currency' => 'INR', 'status' => 'authorized'],
    '/payments/pay_cheap' => ['order_id' => 'order_test1', 'amount' => 100, 'currency' => 'INR', 'status' => 'captured'],
];
if (isset($payments[$path])) {
    exit(json_encode($payments[$path]));
}
http_response_code(404);
echo '{"error":{"description":"Not found"}}';
