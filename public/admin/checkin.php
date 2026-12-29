<?php
// Scanning a ticket's code with a phone camera opens this page for that passenger.
require __DIR__ . '/../../src/bootstrap.php';
require_staff();
$code = strtoupper(preg_replace('/\s/', '', get('code')));
$ticket = null;
$problem = '';
if (preg_match('/^([A-Z2-9]{8})-(\d{1,3})$/', $code, $part)) {
    $ticket = row('SELECT s.*, b.reference, b.status, t.departs_at, t.status AS trip_status, r.origin, r.destination, bus.name AS bus_name, bus.plate
        FROM booking_seats s JOIN bookings b ON b.id = s.booking_id JOIN trips t ON t.id = s.trip_id
        JOIN routes r ON r.id = t.route_id JOIN buses bus ON bus.id = t.bus_id
        WHERE b.reference = ? AND s.seat_no = ?', [$part[1], $part[2]]);
}
if ($code !== '' && !$ticket) {
    $problem = 'No ticket matches that code. Do not board this passenger.';
} elseif ($ticket) {
    if ($ticket['status'] !== 'paid' || $ticket['trip_status'] !== 'scheduled') {
        $problem = 'This ticket is not valid: the booking is ' . ($ticket['status'] === 'pending' ? 'not paid' : $ticket['status']) . '.';
    } elseif ($ticket['checked_in_at']) {
        $problem = 'Already checked in at ' . clock($ticket['checked_in_at']) . ' on ' . day($ticket['checked_in_at']) . '.';
    } elseif (date('Y-m-d', strtotime($ticket['departs_at'])) !== date('Y-m-d')) {
        $problem = 'This ticket is for ' . day($ticket['departs_at']) . ', not today.';
    }
}
if (is_post()) {
    if ($ticket && !$problem) {
        $done = q("UPDATE booking_seats s JOIN bookings b ON b.id = s.booking_id SET s.checked_in_at = NOW()
                   WHERE s.id = ? AND s.checked_in_at IS NULL AND b.status = 'paid'", [$ticket['id']])->rowCount();
        flash($done ? "{$ticket['passenger_name']} is checked in, seat {$ticket['seat_no']}." : 'This ticket was already used.', $done ? 'good' : 'bad');
    } else {
        flash($problem ?: 'Enter a ticket code.', 'bad');
    }
    redirect('admin/checkin.php');
}
page_start('Check-in');
?>
<section class="narrow">
  <h1>Check in a passenger</h1>
  <?php if ($problem) { notice($problem, 'bad'); } ?>
  <?php if ($ticket): ?>
  <div class="panel boarding">
    <strong><?= e($ticket['passenger_name']) ?></strong>, seat <strong><?= $ticket['seat_no'] ?></strong><br>
    <?= e($ticket['origin']) ?> to <?= e($ticket['destination']) ?><br>
    <?= day($ticket['departs_at']) ?>, <?= clock($ticket['departs_at']) ?><br>
    <?= e($ticket['bus_name']) ?>, <?= e($ticket['plate']) ?>
  </div>
  <?php if (!$problem): ?><form method="post"><?= csrf_field() ?><button class="btn wide">Check in</button></form><br><?php endif ?>
  <?php endif ?>
  <p>Scan the ticket's code with your phone camera, or type the reference and seat number.</p>
  <form method="get">
    <?= field('code', 'Reference and seat, for example ABCD2345-7', '', 'text', 'required class="ref-input" autocomplete="off"') ?>
    <button class="btn quiet wide">Check ticket</button>
  </form>
</section>
<?php page_end();
