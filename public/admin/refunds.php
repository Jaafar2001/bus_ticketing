<?php
require __DIR__ . '/../../src/bootstrap.php';
$user = require_staff();
if (is_post()) {
    require_staff(admin_only: true);
    $done = q("UPDATE refunds SET status = 'done', done_at = NOW(), done_by = ? WHERE id = ? AND status = 'due'",
        [$user['id'], (int) post('id')])->rowCount();
    flash($done ? 'Marked as refunded.' : 'That refund was already handled.', $done ? 'good' : 'bad');
    redirect('admin/refunds.php');
}
$refunds = rows("SELECT f.*, b.reference, b.contact_name, b.phone, u.name AS staff,
    (SELECT GROUP_CONCAT(CONCAT(p.provider, ' ', p.reference) SEPARATOR ', ') FROM payments p WHERE p.booking_id = b.id AND p.status = 'success') AS paid_with
    FROM refunds f JOIN bookings b ON b.id = f.booking_id LEFT JOIN users u ON u.id = f.done_by
    ORDER BY f.status = 'done', f.id DESC LIMIT 200");
page_start('Refunds');
?>
<h1>Refunds</h1>
<p>Send the money first, from your Paystack dashboard or in cash, then mark it here. This page does not move money.</p>
<?php if ($refunds): ?>
<div class="scroll"><table>
  <thead><tr><th>Status</th><th>Amount</th><th>Customer</th><th>Booking</th><th>Reason</th><th>Payment</th><th><span class="sr">Action</span></th></tr></thead>
  <tbody><?php foreach ($refunds as $f): ?>
  <tr><td><?= status_tag($f['status']) ?></td><td><?= money($f['amount']) ?></td><td><?= e($f['contact_name']) ?>, <?= e($f['phone']) ?></td>
    <td><a href="<?= url('booking.php?ref=' . $f['reference']) ?>"><?= $f['reference'] ?></a></td><td><?= e($f['reason']) ?></td><td><?= e($f['paid_with']) ?></td>
    <td><?php if ($f['status'] === 'done'): ?><?= day($f['done_at']) ?>, <?= e($f['staff']) ?>
      <?php elseif (is_admin()): ?><form method="post" data-confirm="Have you already sent <?= money($f['amount']) ?> to this customer?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $f['id'] ?>"><button class="btn small">Mark refunded</button></form><?php endif ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php else: ?><p>No refunds yet.</p><?php endif;
page_end();
