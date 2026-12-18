<?php
// Run with: php tests/run.php  (uses a fake Razorpay server, no real keys or money)
declare(strict_types=1);
use NityanandDev\Razorpay;

require __DIR__ . '/../src/Razorpay.php';

$work = sys_get_temp_dir() . '/rzp-test-' . bin2hex(random_bytes(4));
mkdir("$work/example", 0700, true);
mkdir("$work/src");
copy(__DIR__ . '/../src/Razorpay.php', "$work/src/Razorpay.php");
foreach (['bootstrap', 'create-order', 'verify', 'webhook'] as $name) {
    copy(__DIR__ . "/../example/$name.php", "$work/example/$name.php");
}
file_put_contents("$work/example/config.php", "<?php return ['key_id'=>'rzp_test_key','key_secret'=>'secret','webhook_secret'=>'hook','base_url'=>'http://127.0.0.1:8971','products'=>['starter'=>['name'=>'Starter','amount'=>49900]]];");

$quiet = [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']];
$servers = [
    proc_open([PHP_BINARY, '-S', '127.0.0.1:8971', __DIR__ . '/fake-api.php'], $quiet, $pipes1),
    proc_open([PHP_BINARY, '-S', '127.0.0.1:8972', '-t', "$work/example"], $quiet, $pipes2),
];
foreach ([8971, 8972] as $port) {
    for ($i = 0; $i < 50 && !($socket = @fsockopen('127.0.0.1', $port)); $i++) { usleep(100000); }
    if ($socket) { fclose($socket); }
}

$failed = 0;
function check(string $name, bool $ok): void { global $failed; echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n"; $failed += $ok ? 0 : 1; }
function send(string $page, string $body, array $headers = []): array
{
    global $work;
    $curl = curl_init("http://127.0.0.1:8972/$page");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => $body, CURLOPT_PROXY => '',
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers),
        CURLOPT_COOKIEFILE => "$work/cookies", CURLOPT_COOKIEJAR => "$work/cookies"]);
    $reply = json_decode((string) curl_exec($curl), true);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    unset($curl);
    return [$status, $reply];
}
function verify(string $paymentId, ?string $signature = null): array
{
    return send('verify.php', json_encode([
        'razorpay_order_id' => 'order_other',
        'razorpay_payment_id' => $paymentId,
        'razorpay_signature' => $signature ?? hash_hmac('sha256', "order_test1|$paymentId", 'secret'),
    ]));
}

try {
    check('verify without an order is refused', verify('pay_ok')[0] === 400);
    check('unknown product is refused', send('create-order.php', '{"product":"free"}')[0] === 400);
    [$status, $order] = send('create-order.php', '{"product":"starter","amount":1}');
    check('order uses the server price', $status === 200 && $order['amount'] === 49900 && $order['order_id'] === 'order_test1');
    check('secret is not sent to the browser', !str_contains(json_encode($order), 'secret'));
    check('wrong signature is refused', verify('pay_ok', 'wrong')[0] === 400);
    check('wrong amount is refused', verify('pay_cheap')[0] === 400);
    check('uncaptured payment stays pending', verify('pay_wait')[0] === 202);
    check('good payment is accepted', verify('pay_ok') === [200, ['status' => 'paid']]);
    check('same payment cannot be used twice', verify('pay_ok')[0] === 400);

    $body = '{"event":"payment.captured"}';
    check('good webhook is accepted', send('webhook.php', $body, ['X-Razorpay-Signature: ' . hash_hmac('sha256', $body, 'hook')])[0] === 200);
    check('fake webhook is refused', send('webhook.php', $body, ['X-Razorpay-Signature: fake'])[0] === 400);

    try { (new Razorpay('rzp_test_key', 'bad', 'http://127.0.0.1:8971'))->createOrder(100, 'x'); $text = ''; }
    catch (RuntimeException $error) { $text = $error->getMessage(); }
    check('wrong key gives a clear error', str_contains($text, 'Authentication failed'));
} finally {
    foreach ($servers as $server) { proc_terminate($server); }
    foreach (["$work/example", "$work/src", $work] as $dir) { array_map('unlink', array_filter(glob("$dir/*"), 'is_file')); }
    rmdir("$work/example"); rmdir("$work/src"); rmdir($work);
}
exit($failed ? 1 : 0);
