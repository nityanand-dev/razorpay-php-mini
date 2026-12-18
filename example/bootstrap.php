<?php
declare(strict_types=1);
use NityanandDev\Razorpay;

require_once __DIR__ . '/../src/Razorpay.php';

$config = require __DIR__ . '/config.php';
$razorpay = new Razorpay(
    $config['key_id'],
    $config['key_secret'],
    $config['base_url'] ?? 'https://api.razorpay.com/v1'
);

function sendJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

function startSession(): void
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'cookie_secure' => $https]);
}

function requirePost(): array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJson(['error' => 'Use POST'], 405);
    }
    $input = json_decode(file_get_contents('php://input'), true);
    return is_array($input) ? $input : [];
}
