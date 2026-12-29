<?php
require __DIR__ . '/../../src/bootstrap.php';
require_staff();
release_expired();
$search = get('q');
$status = in_array(get('status'), ['pending', 'paid', 'expired', 'cancelled'], true) ? get('status') : '';
$where = 'WHERE 1 = 1';
$params = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where .= ' AND (b.reference LIKE ? OR b.contact_name LIKE ? OR b.phone LIKE ? OR b.email LIKE ?)';
    $params = [$like, $like, $like, $like];
}
if ($status) {
    $where .= ' AND b.status = ?';
    $params[] = $status;
}
$sql = "SELECT b.*, t.departs_at, r.origin, r.destination, u.name AS seller,
    (SELECT COUNT(*) FROM booking_seats s WHERE s.booking_id = b.id) AS seats
    FROM bookings b JOIN trips t ON t.id = b.trip_id JOIN routes r ON r.id = t.route_id
    LEFT JOIN users u ON u.id = b.sold_by $where ORDER BY b.id DESC";

if (get('export') === 'csv') {
    require_staff(admin_only: true);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bookings-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Reference', 'Booked', 'Name', 'Phone', 'Email', 'From', 'To', 'Departs', 'Seats', 'Amount', 'Status', 'Sold by'], ',', '"', '');
    foreach (q($sql, $params) as $b) {
        $line = [$b['reference'], $b['created_at'], $b['contact_name'], $b['phone'], $b['email'], $b['origin'], $b['destination'],
                 $b['departs_at'], $b['seats'], $b['amount'], $b['status'], $b['seller'] ?? 'Online'];
        // A leading quote stops spreadsheets from running text as a formula.
        fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'$v" : $v, $line), ',', '"', '');
    }
    exit;
}
$page = max(1, (int) get('page'));
$bookings = rows("$sql LIMIT 51 OFFSET " . ($page - 1) * 50, $params);
$more = count($bookings) > 50;
$bookings = array_slice($bookings, 0, 50);
$link = fn (array $extra) => 'bookings.php?' . http_build_query($extra + ['q' => $search, 'status' => $status]);
page_start('Bookings');
?>
<h1>Bookings</h1>
<form class="toolbar">
  <?= field('q', 'Reference, name, phone or email', $search, 'search', '') ?>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>
    <?php foreach (['pending' => 'Awaiting payment', 'paid' => 'Paid', 'expired' => 'Expired', 'cancelled' => 'Cancelled'] as $value => $label): ?>
    <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select></div>
  <button class="btn">Search</button>
  <?php if (is_admin()): ?><a class="btn quiet" href="<?= e($link(['export' => 'csv'])) ?>">Download for Excel</a><?php endif ?>
</form>
<?php if ($bookings): ?>
<div class="scroll"><table>
  <thead><tr><th>Reference</th><th>Booked by</th><th>Trip</th><th>Departs</th><th>Seats</th><th>Amount</th><th>Status</th><th>Sold by</th></tr></thead>
  <tbody><?php foreach ($bookings as $b): ?>
  <tr><td><a href="<?= url('booking.php?ref=' . $b['reference']) ?>"><?= $b['reference'] ?></a></td><td><?= e($b['contact_name']) ?>, <?= e($b['phone']) ?></td>
    <td><?= e($b['origin']) ?> to <?= e($b['destination']) ?></td><td><?= day($b['departs_at']) ?>, <?= clock($b['departs_at']) ?></td>
    <td><?= $b['seats'] ?></td><td><?= money($b['amount']) ?></td><td><?= status_tag($b['status']) ?></td><td><?= e($b['seller'] ?? 'Online') ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<p class="day-nav"><?php if ($page > 1): ?><a href="<?= e($link(['page' => $page - 1])) ?>">← Newer</a><?php endif ?>
  <?php if ($more): ?><a href="<?= e($link(['page' => $page + 1])) ?>">Older →</a><?php endif ?></p>
<?php else: ?><p>No bookings match.</p><?php endif;
page_end();
