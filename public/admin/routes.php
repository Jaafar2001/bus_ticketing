<?php
require __DIR__ . '/../../src/bootstrap.php';
require_staff(admin_only: true);
if (is_post()) {
    $minutes = (int) post('duration');
    $fare = (int) post('fare');
    if (post('action') === 'toggle') {
        q('UPDATE routes SET active = 1 - active WHERE id = ?', [(int) post('id')]);
        flash('Route updated.');
    } elseif ($minutes < 10 || $minutes > 2880 || $fare < 100 || $fare > 1000000) {
        flash('Enter a duration of 10 to 2,880 minutes and a fare of at least ₦100.', 'bad');
    } elseif (post('action') === 'save') {
        q('UPDATE routes SET duration_minutes = ?, fare = ? WHERE id = ?', [$minutes, $fare, (int) post('id')]);
        flash('Route saved. Trips already added keep their own fare and time.');
    } else {
        $from = mb_convert_case(post('origin'), MB_CASE_TITLE);
        $to = mb_convert_case(post('destination'), MB_CASE_TITLE);
        if (!valid_name($from) || !valid_name($to) || mb_strlen($from) > 60 || mb_strlen($to) > 60 || $from === $to) {
            flash('Enter two different towns.', 'bad');
        } else {
            $added = 0;
            foreach (post('return') ? [[$from, $to], [$to, $from]] : [[$from, $to]] as [$a, $b]) {
                $added += q('INSERT IGNORE INTO routes (origin, destination, duration_minutes, fare) VALUES (?, ?, ?, ?)', [$a, $b, $minutes, $fare])->rowCount();
            }
            flash($added ? 'Route added. Now add trips for it.' : 'That route already exists.', $added ? 'good' : 'bad');
        }
    }
    redirect('admin/routes.php');
}
$routes = rows('SELECT * FROM routes ORDER BY active DESC, origin, destination');
page_start('Routes');
?>
<h1>Routes</h1>
<div class="scroll"><table>
  <thead><tr><th>Route</th><th>Duration (minutes) and usual fare (₦)</th><th>Status</th><th><span class="sr">Action</span></th></tr></thead>
  <tbody><?php foreach ($routes as $r): ?>
  <tr><td><?= e($r['origin']) ?> to <?= e($r['destination']) ?></td>
    <td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <input class="short" type="number" name="duration" aria-label="Duration in minutes" value="<?= $r['duration_minutes'] ?>" min="10" max="2880" required>
      <input class="short" type="number" name="fare" aria-label="Fare in naira" value="<?= $r['fare'] ?>" min="100" max="1000000" required>
      <button class="btn small quiet" name="action" value="save">Save</button></form></td>
    <td><?= $r['active'] ? 'In use' : 'Hidden' ?></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn small quiet" name="action" value="toggle"><?= $r['active'] ? 'Hide' : 'Use again' ?></button></form></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<p class="hint">Hiding a route removes it from the search form and stops new trips. Trips already added stay on sale.</p>
<div class="panel"><h2>Add a route</h2>
  <form method="post"><?= csrf_field() ?><div class="grid4">
    <?= field('origin', 'From', '', 'text', 'required maxlength="60"') ?><?= field('destination', 'To', '', 'text', 'required maxlength="60"') ?>
    <?= field('duration', 'Duration (minutes)', '', 'number', 'required min="10" max="2880"') ?><?= field('fare', 'Usual fare (₦)', '', 'number', 'required min="100" max="1000000"') ?>
    </div><label><input type="checkbox" name="return" value="1" checked> Also add the return route</label>
    <button class="btn" name="action" value="add">Add route</button>
  </form></div>
<?php page_end();
