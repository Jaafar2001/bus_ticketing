<?php
require __DIR__ . '/../src/bootstrap.php';
release_expired();
$from = get('from');
$to = get('to');
$date = valid_date(get('date')) ? get('date') : date('Y-m-d');
$open = "WHERE r.origin = ? AND r.destination = ? AND t.status = 'scheduled' AND t.departs_at > NOW() + INTERVAL ? MINUTE ";
$trips = rows(TRIP_SELECT . $open . 'AND t.departs_at >= ? AND t.departs_at < ? + INTERVAL 1 DAY ORDER BY t.departs_at',
    [$from, $to, config('sales_close_minutes'), $date, $date]);
$others = $trips ? [] : rows(TRIP_SELECT . $open . 'ORDER BY t.departs_at LIMIT 5', [$from, $to, config('sales_close_minutes')]);

$day_link = fn (string $change) => 'search.php?' . http_build_query(
    ['from' => $from, 'to' => $to, 'date' => date('Y-m-d', strtotime("$date $change"))]);

page_start('Find buses');
?>
<section class="sign small"><div class="sign-face"><?php search_form($from, $to, $date) ?></div></section>
<section>
  <h1><?= e($from) ?: 'Choose a town' ?> <span class="arrow" aria-label="to">→</span> <?= e($to) ?></h1>
  <div class="day-nav">
    <?php if ($date > date('Y-m-d')): ?><a href="<?= e($day_link('-1 day')) ?>">← Earlier day</a><?php endif ?>
    <strong><?= day($date) ?></strong>
    <a href="<?= e($day_link('+1 day')) ?>">Later day →</a>
  </div>
  <?php if ($trips): trip_rows($trips); elseif ($others): ?>
    <p>No buses are open for booking on this day. These are the next ones on this route:</p>
    <?php trip_rows($others, true); else: ?>
    <p>There are no upcoming buses on this route. Try different towns, or <a href="contact.php">ask us about it</a>.</p>
  <?php endif ?>
</section>
<?php page_end();
