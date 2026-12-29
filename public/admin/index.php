<?php
require __DIR__ . '/../../src/bootstrap.php';
require_staff();
release_expired();
$today = date('Y-m-d');
$sales = array_column(rows("SELECT DATE(paid_at) AS d, SUM(amount) AS total FROM payments
    WHERE status = 'success' AND paid_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(paid_at)"), 'total', 'd');
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $days[$date] = (int) ($sales[$date] ?? 0);
}
$passengers = value("SELECT COUNT(*) FROM booking_seats s JOIN bookings b ON b.id = s.booking_id JOIN trips t ON t.id = s.trip_id
    WHERE b.status = 'paid' AND t.departs_at >= ? AND t.departs_at < ? + INTERVAL 1 DAY", [$today, $today]);
$refunds = row("SELECT COUNT(*) AS n, COALESCE(SUM(amount), 0) AS total FROM refunds WHERE status = 'due'");
$messages = value('SELECT COUNT(*) FROM messages WHERE handled = 0');
$trips = rows(TRIP_SELECT . "WHERE t.departs_at >= ? AND t.departs_at < ? + INTERVAL 1 DAY ORDER BY t.departs_at", [$today, $today]);

// Round the top of the scale up to 1, 2 or 5 times a power of ten.
$peak = max(1000, max($days));
$power = 10 ** floor(log10($peak));
foreach ([1, 2, 5, 10] as $step) {
    if ($step * $power >= $peak) {
        $scale = $step * $power;
        break;
    }
}
page_start('Overview');
?>
<h1>Overview</h1>
<div class="stats">
  <div><span>Sales today</span><strong><?= money($days[$today]) ?></strong></div>
  <div><span>Passengers travelling today</span><strong><?= $passengers ?></strong></div>
  <a href="refunds.php"><span>Refunds due</span><strong><?= money($refunds['total']) ?></strong></a>
  <a href="messages.php"><span>New messages</span><strong><?= $messages ?></strong></a>
</div>

<section>
  <h2>Today's trips</h2>
  <?php require __DIR__ . '/../../src/trip-table.php' ?>
</section>

<section>
  <h2>Sales in the last 14 days</h2>
  <p>Money received each day, before refunds.</p>
  <div class="chart" data-chart>
    <svg viewBox="0 0 980 250" role="group" aria-label="Daily sales, last 14 days">
      <?php foreach ([0, .5, 1] as $part): $y = 210 - 190 * $part; ?>
      <line class="axis" x1="80" x2="980" y1="<?= $y ?>" y2="<?= $y ?>"/><text x="70" y="<?= $y + 4 ?>" text-anchor="end"><?= money((int) ($scale * $part)) ?></text>
      <?php endforeach ?>
      <?php $i = 0; foreach ($days as $date => $total): $x = 80 + $i * 64.2; $h = 190 * $total / $scale; $top = 210 - $h; $r = min(4, $h); ?>
      <rect class="hit" x="<?= $x ?>" y="10" width="64" height="200" tabindex="0" role="img" aria-label="<?= date('D j M', strtotime($date)) ?>: <?= money($total) ?>"/>
      <path class="bar" pointer-events="none" d="M<?= $x + 20 ?> 210V<?= $top + $r ?>q0 -<?= $r ?> <?= $r ?> -<?= $r ?>h<?= 24 - 2 * $r ?>q<?= $r ?> 0 <?= $r ?> <?= $r ?>V210z"/>
      <?php if ($i % 2 === 1): ?><text x="<?= $x + 32 ?>" y="234" text-anchor="middle"><?= date('j M', strtotime($date)) ?></text><?php endif ?>
      <?php $i++; endforeach ?>
    </svg>
    <span class="tip" hidden></span>
  </div>
  <details><summary>Show as a table</summary>
    <table><thead><tr><th>Day</th><th>Sales</th></tr></thead><tbody>
    <?php foreach (array_reverse($days) as $date => $total): ?><tr><td><?= day($date) ?></td><td><?= money($total) ?></td></tr><?php endforeach ?>
    </tbody></table>
  </details>
</section>
<?php page_end();
