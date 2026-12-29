<?php
require __DIR__ . '/../src/bootstrap.php';
release_expired();
$trip = find_trip((int) get('id'));
if (!$trip) {
    not_found('That trip does not exist.');
}
$counter = is_staff();
$open = sales_open($trip, $counter);
$errors = [];
$chosen = [];
$contact = ['name' => user()['name'] ?? '', 'email' => user()['email'] ?? '', 'phone' => user()['phone'] ?? ''];
if ($counter) {
    $contact = ['name' => '', 'email' => '', 'phone' => ''];
}

if (is_post()) {
    $contact = ['name' => post('contact_name'), 'email' => strtolower(post('email')), 'phone' => post('phone')];
    $phone = clean_phone($contact['phone']);
    $people = is_array($_POST['people'] ?? null) ? $_POST['people'] : [];
    $seats = is_array($_POST['seats'] ?? null) ? $_POST['seats'] : [];
    foreach ($seats as $seat) {
        $seat = is_string($seat) ? (int) $seat : 0;
        $person = is_array($people[$seat] ?? null) ? $people[$seat] : [];
        $chosen[$seat] = [];
        foreach (['name', 'kin_name', 'kin_phone'] as $key) {
            $chosen[$seat][$key] = is_string($person[$key] ?? null) ? trim($person[$key]) : '';
        }
    }
    if (!$chosen) {
        $errors[] = 'Choose at least one seat.';
    }
    if (!valid_name($contact['name'])) {
        $errors[] = 'Enter the name of the person booking.';
    }
    if (!valid_email($contact['email'])) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!$phone) {
        $errors[] = 'Enter a valid Nigerian phone number, for example 08012345678.';
    }
    $passengers = [];
    foreach ($chosen as $seat => $person) {
        $kin_phone = clean_phone($person['kin_phone']);
        if (!valid_name($person['name']) || !valid_name($person['kin_name']) || !$kin_phone) {
            $errors[] = "Seat $seat: enter the passenger's name, and a next of kin with a valid phone number.";
        }
        $passengers[$seat] = ['kin_phone' => (string) $kin_phone] + $person;
    }
    if (!$errors) {
        try {
            $reference = create_booking((int) $trip['id'], $passengers, ['phone' => $phone] + $contact,
                $counter ? null : (user()['id'] ?? null), $counter ? (int) user()['id'] : null);
            $_SESSION['bookings'][$reference] = true;
            redirect('booking.php?ref=' . $reference);
        } catch (BookingError $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}

$taken = taken_seats((int) $trip['id']);
$per_row = $trip['seats_left'] + $trip['seats_right'];
page_start($trip['origin'] . ' to ' . $trip['destination']);
?>
<div class="trip-head">
  <h1><?= e($trip['origin']) ?> <span class="arrow" aria-label="to">→</span> <?= e($trip['destination']) ?></h1>
  <p><?= day($trip['departs_at']) ?>, <?= clock($trip['departs_at']) ?>. <?= e($trip['bus_name']) ?>. <?= money($trip['fare']) ?> per seat.</p>
</div>
<?php foreach ($errors as $error) { notice($error, 'bad'); } ?>
<?php if (!$open): ?>
  <p>Booking has closed for this trip.</p>
  <p><a class="btn" href="<?= e('search.php?' . http_build_query(['from' => $trip['origin'], 'to' => $trip['destination']])) ?>">See other buses on this route</a></p>
<?php else: ?>
<form method="post" class="booking-form" data-booking data-trip="<?= $trip['id'] ?>" data-fare="<?= $trip['fare'] ?>"
      data-max="<?= config('max_seats') ?>" data-people="<?= e(json_encode($chosen ?: new stdClass)) ?>">
  <?= csrf_field() ?>
  <fieldset class="bus">
    <legend>Choose seats</legend>
    <div class="shell">
      <div class="driver">Front <span>Driver</span></div>
      <?php for ($first = 1; $first <= $trip['capacity']; $first += $per_row): ?>
      <div class="seat-row">
        <?php for ($seat = $first; $seat < $first + $per_row && $seat <= $trip['capacity']; $seat++): $is_taken = in_array($seat, $taken, true); ?>
        <label class="seat<?= $seat - $first === (int) $trip['seats_left'] ? ' after-aisle' : '' ?>">
          <input type="checkbox" name="seats[]" value="<?= $seat ?>" <?= $is_taken ? 'disabled' : (isset($chosen[$seat]) ? 'checked' : '') ?>>
          <span><span class="sr">Seat </span><?= $seat ?></span>
        </label>
        <?php endfor ?>
      </div>
      <?php endfor ?>
    </div>
    <ul class="key"><li class="free">Free</li><li class="mine">Yours</li><li class="gone">Taken</li></ul>
  </fieldset>
  <div class="details">
    <p class="notice bad" data-lost role="alert" hidden></p>
    <h2>Passengers</h2>
    <p data-empty>Choose a seat to add its passenger. You can book up to <?= config('max_seats') ?>.</p>
    <noscript><p class="notice bad">Please turn on JavaScript to enter passenger details.</p></noscript>
    <div data-passengers></div>
    <h2>Who is booking?</h2>
    <?php if ($counter): ?><p>Counter sale: enter the customer's details.</p>
    <?php elseif (!user()): ?><p>No account needed. <a href="login.php?next=<?= urlencode('trip.php?id=' . $trip['id']) ?>">Log in</a> to keep your bookings in one place.</p><?php endif ?>
    <div class="grid2">
      <?= field('contact_name', 'Full name', $contact['name'], 'text', 'required maxlength="100" autocomplete="name"') ?>
      <?= field('phone', 'Phone number', $contact['phone'], 'tel', 'required autocomplete="tel" placeholder="08012345678"') ?>
      <?= field('email', 'Email address', $contact['email'], 'email', 'required maxlength="150" autocomplete="email"') ?>
    </div>
    <div class="total"><span data-count>No seats chosen</span><strong data-total>₦0</strong></div>
    <button class="btn wide">Hold my seats</button>
    <p class="hint">You pay on the next page. Seats are held for <?= config('hold_minutes') ?> minutes.</p>
  </div>
</form>
<template id="passenger">
  <fieldset class="passenger"><legend></legend>
    <div class="grid2">
      <div class="field full"><label>Passenger's full name</label><input data-key="name" required maxlength="100"></div>
      <div class="field"><label>Next of kin</label><input data-key="kin_name" required maxlength="100"></div>
      <div class="field"><label>Next of kin's phone</label><input data-key="kin_phone" type="tel" required></div>
    </div>
  </fieldset>
</template>
<?php endif;
page_end();
