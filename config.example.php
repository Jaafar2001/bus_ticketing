<?php
// Copy this file to config.php and change what you need.
// config.php is ignored by git, so keep passwords and secret keys there, never here.
return [
    // Branding
    'app_name'  => 'NARTO',
    'app_long'  => 'National Association of Road Transport Owners',
    // Public address of the site, e.g. https://tickets.example.com
    // Leave empty on your own computer. Set it before going live.
    'app_url'   => '',

    // Database (these are the XAMPP defaults)
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'bus_ticketing',
    'db_user' => 'root',
    'db_pass' => '',

    // Payments: 'demo' charges nobody; 'paystack' takes real or Paystack-test payments.
    'payment_mode'    => 'demo',
    'paystack_secret' => '',
    'paystack_base'   => 'https://api.paystack.co',

    // Booking rules
    'hold_minutes'        => 15,  // how long unpaid seats stay reserved
    'max_seats'           => 6,   // seats per booking
    'sales_close_minutes' => 30,  // online sales stop this long before departure

    // Refund rules: [hours before departure, percent refunded], largest first
    'refund_rules' => [[24, 90], [6, 50]],
];
