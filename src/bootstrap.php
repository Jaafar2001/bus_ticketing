<?php
declare(strict_types=1);

if (!is_file(__DIR__ . '/../vendor/autoload.php')) {
    exit('Libraries are missing. Run "composer install" in the project folder.');
}
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/bookings.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/layout.php';

date_default_timezone_set('Africa/Lagos');

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    set_exception_handler(function (Throwable $ex): void {
        error_log((string) $ex);
        http_response_code(500);
        echo '<!doctype html><meta charset="utf-8"><title>Something went wrong</title>'
           . '<h1>Something went wrong</h1><p>The page could not be loaded. Please try again. '
           . 'If you run this site, check the PHP error log, and that setup.php has been run.</p>';
    });

    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; "
         . "base-uri 'self'; frame-ancestors 'none'; form-action 'self' https://checkout.paystack.com");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => is_https(),
    ]);
    session_name('bus_session');
    session_start();
}
