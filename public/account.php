<?php
require __DIR__ . '/../src/bootstrap.php';
$user = require_login();
if (is_post()) {
    if (post('action') === 'details') {
        $phone = clean_phone(post('phone'));
        if (valid_name(post('name')) && $phone) {
            q('UPDATE users SET name = ?, phone = ? WHERE id = ?', [post('name'), $phone, $user['id']]);
            flash('Your details are saved.');
        } else {
            flash('Enter your full name and a valid Nigerian phone number.', 'bad');
        }
    } elseif (post('action') === 'password') {
        $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $old = is_string($_POST['old_password'] ?? null) ? $_POST['old_password'] : '';
        if (too_many_attempts('password:' . $user['id'])) {
            flash('Too many tries. Please wait 15 minutes.', 'bad');
        } elseif (!password_verify($old, $user['password_hash'])) {
            record_attempt('password:' . $user['id']);
            flash('Your current password is not correct.', 'bad');
        } elseif (strlen($new) < 8 || strlen($new) > 72) {
            flash('Use a new password of 8 to 72 characters.', 'bad');
        } else {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            sign_in(row('SELECT * FROM users WHERE id = ?', [$user['id']]));
            flash('Your password is changed.');
        }
    }
    redirect('account.php');
}
release_expired();
$bookings = rows('SELECT b.reference, b.amount, b.status, t.departs_at, r.origin, r.destination, COUNT(s.id) AS seats
    FROM bookings b JOIN trips t ON t.id = b.trip_id JOIN routes r ON r.id = t.route_id
    JOIN booking_seats s ON s.booking_id = b.id WHERE b.user_id = ?
    GROUP BY b.id, t.departs_at, r.origin, r.destination ORDER BY t.departs_at DESC LIMIT 100', [$user['id']]);
page_start('My account');
?>
<h1>My bookings</h1>
<?php if ($bookings): ?>
<div class="scroll"><table>
  <thead><tr><th>Trip</th><th>Departs</th><th>Seats</th><th>Amount</th><th>Status</th><th>Reference</th></tr></thead>
  <tbody><?php foreach ($bookings as $b): ?>
    <tr><td><?= e($b['origin']) ?> to <?= e($b['destination']) ?></td><td><?= day($b['departs_at']) ?>, <?= clock($b['departs_at']) ?></td>
    <td><?= $b['seats'] ?></td><td><?= money($b['amount']) ?></td><td><?= status_tag($b['status']) ?></td>
    <td><a href="booking.php?ref=<?= $b['reference'] ?>"><?= $b['reference'] ?></a></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php else: ?>
<p>Trips you book while logged in appear here. <a href="index.php">Find a bus</a></p>
<?php endif ?>
<section class="pair">
  <form method="post"><h2>My details</h2><?= csrf_field() ?><input type="hidden" name="action" value="details">
    <?= field('name', 'Full name', $user['name'], 'text', 'required maxlength="100" autocomplete="name"') ?>
    <?= field('phone', 'Phone number', $user['phone'], 'tel', 'required autocomplete="tel"') ?>
    <button class="btn">Save details</button>
  </form>
  <form method="post"><h2>Change password</h2><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <?= field('old_password', 'Current password', '', 'password', 'required autocomplete="current-password"') ?>
    <?= field('new_password', 'New password (at least 8 characters)', '', 'password', 'required minlength="8" maxlength="72" autocomplete="new-password"') ?>
    <button class="btn">Change password</button>
  </form>
</section>
<?php page_end();
