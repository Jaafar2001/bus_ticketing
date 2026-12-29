<?php
// Paystack calls this address when a payment succeeds, even if the customer closed the browser.
require __DIR__ . '/../src/bootstrap.php';
$body = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
if (config('paystack_secret') === '' || !hash_equals(hash_hmac('sha512', $body, config('paystack_secret')), $signature)) {
    http_response_code(401);
    exit;
}
$event = json_decode($body, true);
if (($event['event'] ?? '') === 'charge.success') {
    verify_paystack((string) ($event['data']['reference'] ?? ''));
}
echo 'ok';
