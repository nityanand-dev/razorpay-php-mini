# razorpay-php-mini

Accept Razorpay payments in plain PHP. One small class and a working example, with no framework needed.

It covers the three steps people often miss: setting the price on the server, checking the payment before delivery, and handling the webhook.

This is not an official Razorpay library. The official one is [razorpay/razorpay-php](https://github.com/razorpay/razorpay-php).

## Try the example

Needs PHP 8.1 or newer with cURL, and [test keys](https://dashboard.razorpay.com/app/keys) from your Razorpay dashboard.

1. Copy `example/config.sample.php` to `example/config.php` and add your test keys.
2. Start a local server from this folder:

```
php -S localhost:8000
```

3. Open `http://localhost:8000/example/` and pay with Razorpay's test card or test UPI.

## How it works

| File | Step |
|---|---|
| `example/create-order.php` | Creates the order with the price from your server |
| `example/index.html` | Opens Razorpay Checkout |
| `example/verify.php` | Checks the signature, order, amount and status |
| `example/webhook.php` | Confirms the payment even if the customer closes the page |

## Use only the class

Install it with Composer, or copy `src/Razorpay.php` to your project.

```
composer require nityanand-dev/razorpay-php-mini
```

```php
use NityanandDev\Razorpay;

require 'vendor/autoload.php'; // or 'src/Razorpay.php' if you copied the file

$razorpay = new Razorpay($keyId, $keySecret);

$order = $razorpay->createOrder(49900, 'invoice-101'); // 499 rupees, in paise

if ($razorpay->isValidPayment($savedOrderId, $paymentId, $signature)) {
    $payment = $razorpay->getPayment($paymentId);
}
```

## Before you go live

- Save orders in a database. The example keeps them in the session only to stay short.
- Fill in the marked places in `verify.php` and `webhook.php` to mark an order as paid.
- The same webhook can arrive more than once, so deliver each order only once.
- Keep `config.php` outside your public website folder, and never commit it.
- Use HTTPS, and turn on automatic capture in your Razorpay dashboard.

## Tests

```
php tests/run.php
```

The tests use a fake Razorpay server, so they need no keys and move no money.

## Author

<img src="images/nityanand.jpg" alt="Nityanand" width="90">

**Nityanand**, web and app developer in Lucknow, founder of [2nd Code](https://2ndcode.com/).
More of my work: [nityanand.dev](https://nityanand.dev/)

Razorpay is a trademark of its owner. This project is not affiliated with Razorpay.

## License

[MIT](LICENSE)
