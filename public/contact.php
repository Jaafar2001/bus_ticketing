<?php
require __DIR__ . '/../src/bootstrap.php';
$errors = [];
if (is_post()) {
    $phone = clean_phone(post('phone'));
    if (!valid_name(post('name')) || !valid_email(post('email')) || !$phone) {
        $errors[] = 'Enter your name, a valid email address and a valid Nigerian phone number.';
    }
    if (mb_strlen(post('message')) < 5 || mb_strlen(post('message')) > 2000) {
        $errors[] = 'Write a message of 5 to 2,000 characters.';
    }
    if (!$errors && too_many_attempts('contact')) {
        $errors[] = 'You have sent several messages already. Please wait 15 minutes.';
    }
    if (!$errors) {
        record_attempt('contact');
        q('INSERT INTO messages (name, email, phone, message) VALUES (?, ?, ?, ?)',
            [post('name'), post('email'), $phone, post('message')]);
        flash('Your message was sent. Our staff will contact you.');
        redirect('contact.php');
    }
}
page_start('Contact');
?>
<section class="narrow">
  <h1>Contact us</h1>
  <p>For a complaint or a question about a trip, include your booking reference if you have one.</p>
  <?php foreach ($errors as $error) { notice($error, 'bad'); } ?>
  <form method="post"><?= csrf_field() ?>
    <?= field('name', 'Full name', post('name') ?: (user()['name'] ?? ''), 'text', 'required maxlength="100" autocomplete="name"') ?>
    <?= field('email', 'Email address', post('email') ?: (user()['email'] ?? ''), 'email', 'required maxlength="150" autocomplete="email"') ?>
    <?= field('phone', 'Phone number', post('phone') ?: (user()['phone'] ?? ''), 'tel', 'required autocomplete="tel"') ?>
    <div class="field"><label for="message">Message</label><textarea id="message" name="message" rows="6" required maxlength="2000"><?= e(post('message')) ?></textarea></div>
    <button class="btn wide">Send message</button>
  </form>
</section>
<?php page_end();
