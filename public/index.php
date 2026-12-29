<?php
require __DIR__ . '/../src/bootstrap.php';
release_expired();
$trips = rows(TRIP_SELECT . "WHERE t.status = 'scheduled' AND t.departs_at > NOW() + INTERVAL ? MINUTE
    ORDER BY t.departs_at LIMIT 6", [config('sales_close_minutes')]);
page_start('Book a bus seat');
?>
<section class="sign">
  <div class="sign-face">
    <h1>Where are you going?</h1>
    <p>Pick your own seat, pay online and travel with a ticket on your phone.</p>
    <?php search_form() ?>
  </div>
</section>

<section>
  <h2>Next departures</h2>
  <?php if ($trips) { trip_rows($trips, true); } else { ?>
  <p>No trips are open for booking right now. Please check again later.</p>
  <?php } ?>
</section>

<section class="pair">
  <div>
    <h2>Already booked?</h2>
    <p>Open your ticket, pay for held seats or cancel with your booking reference and phone number.</p>
    <p><a class="btn quiet" href="find.php">Find my booking</a></p>
  </div>
  <div>
    <h2>Before you travel</h2>
    <p>Unpaid seats are held for <?= config('hold_minutes') ?> minutes. Online booking closes <?= config('sales_close_minutes') ?> minutes before departure.</p>
    <p><a class="btn quiet" href="about.php">See how it works</a></p>
  </div>
</section>
<?php page_end();
