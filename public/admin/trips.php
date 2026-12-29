<?php
require __DIR__ . '/../../src/bootstrap.php';
require_staff();
release_expired();
$date = valid_date(get('date')) ? get('date') : date('Y-m-d');

if (is_post()) {
    require_staff(admin_only: true);
    $route = row('SELECT * FROM routes WHERE id = ? AND active = 1', [(int) post('route')]);
    $bus = row('SELECT * FROM buses WHERE id = ? AND active = 1', [(int) post('bus')]);
    $fare = (int) post('fare');
    $repeat = (int) post('repeat');
    $time = post('time');
    if (!$route || !$bus || !valid_date(post('on')) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)
        || $fare < 100 || $fare > 1000000 || $repeat < 1 || $repeat > 60) {
        flash('Fill in every field. The fare must be at least ₦100 and trips can repeat for up to 60 days.', 'bad');
        redirect("admin/trips.php?date=$date");
    }
    $added = 0;
    $skipped = [];
    for ($i = 0; $i < $repeat; $i++) {
        $departs = date('Y-m-d', strtotime(post('on') . " +$i days")) . " $time:00";
        if (strtotime($departs) > time() && add_trip((int) $route['id'], (int) $bus['id'], $departs, $fare)) {
            $added++;
        } else {
            $skipped[] = date('j M', strtotime($departs));
        }
    }
    if ($added) {
        flash($added === 1 ? 'Trip added.' : "$added trips added.");
    }
    if ($skipped) {
        flash('Not added, because the time has passed or the bus is already on a trip: ' . implode(', ', $skipped) . '.', 'bad');
    }
    redirect('admin/trips.php?date=' . post('on'));
}

$trips = rows(TRIP_SELECT . 'WHERE t.departs_at >= ? AND t.departs_at < ? + INTERVAL 1 DAY ORDER BY t.departs_at', [$date, $date]);
page_start('Trips');
?>
<h1>Trips</h1>
<form class="toolbar"><?= field('date', 'Day', $date, 'date') ?><button class="btn">Show</button></form>
<h2><?= day($date) ?></h2>
<?php require __DIR__ . '/../../src/trip-table.php';
if (is_admin()):
    $routes = $buses = [];
    foreach (rows('SELECT * FROM routes WHERE active = 1 ORDER BY origin, destination') as $r) {
        $routes[$r['id']] = "{$r['origin']} to {$r['destination']} (usual fare " . money($r['fare']) . ')';
    }
    foreach (rows('SELECT * FROM buses WHERE active = 1 ORDER BY name, plate') as $b) {
        $buses[$b['id']] = "{$b['name']}, {$b['plate']} ({$b['capacity']} seats)";
    } ?>
<details class="panel" <?= $trips ? '' : 'open' ?>><summary>Add trips</summary>
  <form method="post"><?= csrf_field() ?><div class="grid4">
    <?= select('route', 'Route', $routes) ?>
    <?= select('bus', 'Bus', $buses) ?>
    <?= field('on', 'First day', max($date, date('Y-m-d')), 'date', 'required min="' . date('Y-m-d') . '"') ?>
    <?= field('time', 'Departure time', '', 'time') ?>
    <?= field('fare', 'Fare (₦)', '', 'number', 'required min="100" max="1000000"') ?>
    <?= field('repeat', 'Days in a row', '1', 'number', 'required min="1" max="60"') ?>
    <button class="btn">Add trips</button>
  </div></form>
</details>
<?php endif;
page_end();
