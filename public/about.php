<?php
require __DIR__ . '/../src/bootstrap.php';
page_start('How it works');
?>
<article class="prose">
  <h1>How it works</h1>
  <ol>
    <li><strong>Find your bus.</strong> Choose your towns and travel date.</li>
    <li><strong>Pick your seats.</strong> Tap free seats on the bus plan and add each passenger with a next of kin.</li>
    <li><strong>Pay.</strong> Your seats are held for <?= config('hold_minutes') ?> minutes while you pay.</li>
    <li><strong>Board.</strong> Show the ticket on your phone or on paper. Staff scan its code.</li>
  </ol>
  <h2>Booking rules</h2>
  <p>You can book up to <?= config('max_seats') ?> seats at a time. Online booking closes <?= config('sales_close_minutes') ?> minutes before departure. You do not need an account.</p>
  <h2 id="refunds">Refund rules</h2>
  <table>
    <thead><tr><th>When you cancel</th><th>You get back</th></tr></thead>
    <tbody>
    <?php foreach (config('refund_rules') as [$hours, $percent]): ?>
      <tr><td><?= $hours ?> hours or more before departure</td><td><?= $percent ?>%</td></tr>
    <?php endforeach ?>
      <tr><td>Later than that</td><td>No refund</td></tr>
      <tr><td>We cancel the trip</td><td>100%</td></tr>
    </tbody>
  </table>
</article>
<?php page_end();
