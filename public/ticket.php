<?php
require __DIR__ . '/../src/bootstrap.php';
$booking = require_booking(get('ref'));
if ($booking['status'] !== 'paid') {
    flash('Your ticket is ready once the booking is paid.', 'bad');
    redirect('booking.php?ref=' . $booking['reference']);
}
$demo = (bool) value("SELECT 1 FROM payments WHERE booking_id = ? AND status = 'success' AND provider = 'demo'", [$booking['id']]);

ob_start(); ?>
<html><head><meta charset="utf-8"><style>
@page { margin: 32px; }
body { font-family: "DejaVu Sans", sans-serif; color: #16211c; font-size: 12px; }
.card { border: 2px solid #00573a; margin-bottom: 26px; page-break-inside: avoid; }
.head { background: #00573a; color: #fff; padding: 10px 16px; font-size: 13px; }
.route { font-size: 22px; font-weight: bold; }
table { width: 100%; border-collapse: collapse; }
td { vertical-align: top; padding: 12px 16px; }
.stub { width: 170px; text-align: center; border-left: 2px dashed #00573a; }
.label { color: #5a6a62; font-size: 10px; margin-top: 9px; }
.val { font-size: 14px; font-weight: bold; }
.demo { background: #ffc629; padding: 5px 16px; font-weight: bold; }
</style></head><body>
<?php foreach (booking_seats((int) $booking['id']) as $seat): ?>
<div class="card">
  <div class="head"><?= e(config('app_long')) ?></div>
  <?php if ($demo): ?><div class="demo">TEST TICKET: NOT VALID FOR TRAVEL</div><?php endif ?>
  <table><tr><td>
    <div class="route"><?= e($booking['origin']) ?> → <?= e($booking['destination']) ?></div>
    <div class="label">Passenger</div><div class="val"><?= e($seat['passenger_name']) ?></div>
    <div class="label">Departs</div><div class="val"><?= day($booking['departs_at']) ?>, <?= clock($booking['departs_at']) ?></div>
    <div class="label">Bus</div><div class="val"><?= e($booking['bus_name']) ?>, <?= e($booking['plate']) ?></div>
  </td><td class="stub">
    <div class="label">Seat</div><div class="route"><?= $seat['seat_no'] ?></div>
    <img src="<?= qr_image(absolute_url('admin/checkin.php?code=' . $booking['reference'] . '-' . $seat['seat_no'])) ?>" width="130" height="130">
    <div class="val"><?= e($booking['reference']) ?></div>
  </td></tr></table>
</div>
<?php endforeach ?>
<p>Show this ticket when boarding, on paper or on your phone.</p>
</body></html>
<?php
$pdf = new Dompdf\Dompdf();
$pdf->loadHtml(ob_get_clean());
$pdf->setPaper('A4');
$pdf->render();
$pdf->stream('ticket-' . $booking['reference'] . '.pdf', ['Attachment' => false]);
