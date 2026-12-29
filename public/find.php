<?php
require __DIR__ . '/../src/bootstrap.php';
$error = '';
if (is_post()) {
    $booking = null;
    if (too_many_attempts('find')) {
        $error = 'Too many tries. Please wait 15 minutes.';
    } else {
        release_expired();
        $booking = find_booking(post('ref'));
        if ($booking && $booking['phone'] === clean_phone(post('phone'))) {
            $_SESSION['bookings'][$booking['reference']] = true;
            redirect('booking.php?ref=' . $booking['reference']);
        }
        record_attempt('find');
        $error = 'No booking matches that reference and phone number.';
    }
}
page_start('Find my booking');
?>
<section class="narrow">
  <h1>Find my booking</h1>
  <p>Use the phone number of the person who made the booking.</p>
  <?php if ($error) { notice($error, 'bad'); } ?>
  <form method="post"><?= csrf_field() ?>
    <?= field('ref', 'Booking reference', post('ref'), 'text', 'required maxlength="8" class="ref-input" autocomplete="off"') ?>
    <?= field('phone', 'Phone number', post('phone'), 'tel', 'required autocomplete="tel"') ?>
    <button class="btn wide">Find booking</button>
  </form>
</section>
<?php page_end();
