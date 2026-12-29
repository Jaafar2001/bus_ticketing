<?php
require __DIR__ . '/../../src/bootstrap.php';
require_staff();
release_expired();
$trip = find_trip((int) get('id'));
if (!$trip) {
    not_found('That trip does not exist.');
}
if (is_post()) {
    require_staff(admin_only: true);
    try {
        $paid = cancel_trip((int) $trip['id']);
        flash('Trip cancelled.' . ($paid ? " Call the customers: $paid paid " . ($paid === 1 ? 'booking is' : 'bookings are') . ' owed a full refund.' : ''));
    } catch (BookingError $ex) {
        flash($ex->getMessage(), 'bad');
    }
    redirect('admin/trip.php?id=' . $trip['id']);
}
// A cancelled trip still lists who had paid, so staff can call them.
$people = rows("SELECT s.*, b.reference, b.phone, b.contact_name, b.status FROM booking_seats s JOIN bookings b ON b.id = s.booking_id
    WHERE s.trip_id = ? AND (s.active = 1 OR (? = 'cancelled' AND b.status = 'cancelled'
        AND EXISTS (SELECT 1 FROM refunds f WHERE f.booking_id = b.id AND f.reason = 'Trip cancelled')))
    ORDER BY s.seat_no", [$trip['id'], $trip['status']]);
$boarded = count(array_filter($people, fn ($p) => $p['checked_in_at'] !== null));
$state = trip_status($trip);
page_start('Passenger list');
?>
<h1><?= e($trip['origin']) ?> to <?= e($trip['destination']) ?></h1>
<p><?= day($trip['departs_at']) ?>, <?= clock($trip['departs_at']) ?>. <?= e($trip['bus_name']) ?>, <?= e($trip['plate']) ?>. <?= status_tag($state) ?></p>
<p><strong><?= $boarded ?></strong> checked in, <strong><?= count($people) ?></strong> of <?= $trip['capacity'] ?> seats listed.</p>
<div class="actions no-print">
  <button class="btn" type="button" data-print>Print passenger list</button>
  <?php if ($state === 'scheduled'): ?><a class="btn quiet" href="<?= url('trip.php?id=' . $trip['id']) ?>">Sell seats</a>
  <?php if (is_admin()): ?><form method="post" data-confirm="Cancel this trip? Everyone who paid will be owed a full refund. This cannot be undone."><?= csrf_field() ?><button class="btn danger">Cancel trip</button></form><?php endif; endif ?>
</div>
<br>
<?php if ($people): ?>
<div class="scroll"><table>
  <thead><tr><th>Seat</th><th>Passenger</th><th>Booked by</th><th>Next of kin</th><th>Reference</th><th>Payment</th><th>Checked in</th></tr></thead>
  <tbody><?php foreach ($people as $p): ?>
  <tr><td><?= $p['seat_no'] ?></td><td><?= e($p['passenger_name']) ?></td><td><?= e($p['contact_name']) ?>, <?= e($p['phone']) ?></td>
    <td><?= e($p['kin_name']) ?>, <?= e($p['kin_phone']) ?></td><td><a href="<?= url('booking.php?ref=' . $p['reference']) ?>"><?= $p['reference'] ?></a></td>
    <td><?= status_tag($p['status']) ?></td><td><?= $p['checked_in_at'] ? clock($p['checked_in_at']) : 'No' ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php else: ?><p>Nobody has booked this trip.</p><?php endif;
page_end();
