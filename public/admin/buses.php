<?php
require __DIR__ . '/../../src/bootstrap.php';
require_staff(admin_only: true);
if (is_post()) {
    if (post('action') === 'toggle') {
        q('UPDATE buses SET active = 1 - active WHERE id = ?', [(int) post('id')]);
        flash('Bus updated.');
    } else {
        $capacity = (int) post('capacity');
        $layout = ['2-1' => [2, 1], '2-2' => [2, 2], '3-2' => [3, 2]][post('layout')] ?? null;
        $plate = strtoupper(post('plate'));
        if (!valid_name(post('name')) || mb_strlen(post('name')) > 60 || $plate === '' || mb_strlen($plate) > 20
            || $capacity < 4 || $capacity > 80 || !$layout || mb_strlen(post('amenities')) > 150) {
            flash('Enter the bus name, plate number, layout and 4 to 80 seats.', 'bad');
        } else {
            $added = q('INSERT IGNORE INTO buses (name, plate, capacity, seats_left, seats_right, amenities) VALUES (?, ?, ?, ?, ?, ?)',
                [post('name'), $plate, $capacity, ...$layout, post('amenities')])->rowCount();
            flash($added ? 'Bus added.' : 'A bus with that plate number already exists.', $added ? 'good' : 'bad');
        }
    }
    redirect('admin/buses.php');
}
$buses = rows('SELECT * FROM buses ORDER BY active DESC, name, plate');
page_start('Buses');
?>
<h1>Buses</h1>
<div class="scroll"><table>
  <thead><tr><th>Bus</th><th>Plate number</th><th>Seats</th><th>Layout</th><th>On board</th><th>Status</th><th><span class="sr">Action</span></th></tr></thead>
  <tbody><?php foreach ($buses as $b): ?>
  <tr><td><?= e($b['name']) ?></td><td><?= e($b['plate']) ?></td><td><?= $b['capacity'] ?></td><td><?= $b['seats_left'] ?> and <?= $b['seats_right'] ?></td>
    <td><?= e($b['amenities']) ?></td><td><?= $b['active'] ? 'In use' : 'Retired' ?></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn small quiet" name="action" value="toggle"><?= $b['active'] ? 'Retire' : 'Use again' ?></button></form></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<p class="hint">A retired bus cannot be given new trips. Trips it already has stay on sale. Seats cannot be changed later, because sold tickets depend on them.</p>
<div class="panel"><h2>Add a bus</h2>
  <form method="post"><?= csrf_field() ?><div class="grid4">
    <?= field('name', 'Name or model', '', 'text', 'required maxlength="60"') ?><?= field('plate', 'Plate number', '', 'text', 'required maxlength="20"') ?>
    <?= field('capacity', 'Passenger seats', '', 'number', 'required min="4" max="80"') ?>
    <?= select('layout', 'Seats each side of the aisle', ['2-1' => '2 and 1', '2-2' => '2 and 2', '3-2' => '3 and 2']) ?>
    <?= field('amenities', 'On board (optional)', '', 'text', 'maxlength="150" placeholder="Air conditioning"') ?>
    <button class="btn">Add bus</button>
  </div></form></div>
<?php page_end();
