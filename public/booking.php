<?php
require __DIR__ . '/../src/bootstrap.php';
$booking = require_booking(get('ref'));
$reference = $booking['reference'];
$back = 'booking.php?ref=' . $reference;

if (is_post()) {
    if (post('action') === 'cancel') {
        try {
            $refund = cancel_booking((int) $booking['id']);
            flash('Your booking is cancelled.' . ($refund ? ' Your refund of ' . money($refund) . ' is waiting for our staff to send it.' : ''));
        } catch (BookingError $ex) {
            flash($ex->getMessage(), 'bad');
        }
        redirect($back);
    }
    if ($booking['status'] !== 'pending') {
        redirect($back);
    }
    if (post('action') === 'cash' && is_staff()) {
        complete_payment(start_payment($booking, 'cash'), (int) $booking['amount']);
        flash('Cash payment recorded.');
    } elseif (post('action') === 'pay' && config('payment_mode') === 'demo') {
        complete_payment(start_payment($booking, 'demo'), (int) $booking['amount']);
        flash('Test payment complete. Your ticket is ready.');
    } elseif (post('action') === 'pay') {
        try {
            $checkout = paystack_checkout($booking);
        } catch (RuntimeException $ex) {
            error_log((string) $ex);
            flash('We could not open the payment page. Your seats are still held, so please try again.', 'bad');
            redirect($back);
        }
        header('Location: ' . $checkout);
        exit;
    }
    redirect($back);
}

$seats = booking_seats((int) $booking['id']);
$refunds = rows('SELECT * FROM refunds WHERE booking_id = ? ORDER BY id', [$booking['id']]);
$upcoming = strtotime($booking['departs_at']) > time();
$percent = refund_percent($booking['departs_at']);
page_start('Booking ' . $reference);
?>
<div class="ticket">
  <div class="ticket-main">
    <div class="ticket-top"><?= status_tag($booking['status']) ?><span><?= money($booking['amount']) ?></span></div>
    <h1><?= e($booking['origin']) ?> <span class="arrow" aria-label="to">→</span> <?= e($booking['destination']) ?></h1>
    <dl class="facts">
      <div><dt>Departs</dt><dd><?= day($booking['departs_at']) ?>, <?= clock($booking['departs_at']) ?></dd></div>
      <div><dt>Bus</dt><dd><?= e($booking['bus_name']) ?>, <?= e($booking['plate']) ?></dd></div>
    </dl>
    <table>
      <thead><tr><th>Seat</th><th>Passenger</th></tr></thead>
      <tbody><?php foreach ($seats as $seat): ?><tr><td><?= $seat['seat_no'] ?></td><td><?= e($seat['passenger_name']) ?><?= $seat['checked_in_at'] ? ' (checked in)' : '' ?></td></tr><?php endforeach ?></tbody>
    </table>
  </div>
  <div class="ticket-stub">
    <span>Booking reference</span>
    <strong class="ref"><?= e($reference) ?></strong>
    <?php if ($booking['status'] === 'paid'): ?>
      <a class="btn wide" href="ticket.php?ref=<?= e($reference) ?>">Open ticket PDF</a>
    <?php else: ?><p>Keep this reference. You need it to find your booking.</p><?php endif ?>
  </div>
</div>

<?php if ($booking['status'] === 'pending'): ?>
<section class="pay">
  <h2>Pay to confirm your seats</h2>
  <p>Your seats are held until <strong><?= clock($booking['expires_at']) ?></strong><span data-countdown="<?= max(0, strtotime($booking['expires_at']) - time()) ?>"></span>.</p>
  <form method="post" class="actions"><?= csrf_field() ?>
    <button class="btn" name="action" value="pay"><?= config('payment_mode') === 'demo' ? 'Make test payment of ' : 'Pay ' ?><?= money($booking['amount']) ?></button>
    <?php if (is_staff()): ?><button class="btn quiet" name="action" value="cash">Cash received</button><?php endif ?>
  </form>
</section>
<?php elseif ($booking['status'] === 'expired'): ?>
<p>The payment time ran out, so these seats were released. If you have already paid, wait a moment and reload this page.</p>
<p><a class="btn" href="trip.php?id=<?= $booking['trip_id'] ?>">Choose seats again</a></p>
<?php endif ?>

<?php foreach ($refunds as $refund): ?>
<p class="notice"><?= $refund['status'] === 'done' ? 'Refunded' : 'Refund due' ?>: <?= money($refund['amount']) ?>. <?= e($refund['reason']) ?>.</p>
<?php endforeach ?>

<?php if ($upcoming && in_array($booking['status'], ['pending', 'paid'], true)): ?>
<details class="cancel">
  <summary>Cancel this booking</summary>
  <p><?php if ($booking['status'] === 'pending'): ?>Your seats will be released. You have not paid, so nothing is owed.
     <?php elseif ($percent): ?>If you cancel now you get back <?= $percent ?>% of your fare: <strong><?= money(intdiv($booking['amount'] * $percent, 100)) ?></strong>.
     <?php else: ?>It is too close to departure for a refund.<?php endif ?>
     This cancels every seat in the booking and cannot be undone.</p>
  <form method="post"><?= csrf_field() ?><button class="btn danger" name="action" value="cancel">Cancel booking</button></form>
</details>
<?php endif;
page_end();
