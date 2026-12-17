<?php
// Copy this file to config.php and fill in your own values. Never commit config.php.
return [
    'key_id' => 'rzp_test_your_key_id',
    'key_secret' => 'your_key_secret',
    'webhook_secret' => 'your_webhook_secret',
    // Prices live on the server, in paise, so nobody can change them in the browser.
    'products' => [
        'starter' => ['name' => 'Starter plan', 'amount' => 49900],
    ],
];
