<?php
// Paystack sends the customer back here after checkout.
require __DIR__ . '/../src/bootstrap.php';
$reference = get('reference');
$booking = value('SELECT b.reference FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.reference = ?', [$reference]);
if (!$booking) {
    not_found('We could not find that payment.');
}
try {
    if (!verify_paystack($reference)) {
        flash('That payment was not completed. You can try again while your seats are held.', 'bad');
    } elseif (value('SELECT status FROM bookings WHERE reference = ?', [$booking]) === 'paid') {
        flash('Payment received. Your ticket is ready.');
    } else {
        flash('Your payment arrived after the seats were released, so a full refund is due.', 'bad');
    }
} catch (RuntimeException $ex) {
    error_log((string) $ex);
    flash('We could not confirm your payment yet. Reload this page in a minute. Do not pay again.', 'bad');
}
redirect('booking.php?ref=' . $booking);
