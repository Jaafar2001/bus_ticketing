<?php
require __DIR__ . '/../src/bootstrap.php';
$next = safe_next(get('next'), 'account.php');
$errors = [];
if (is_post()) {
    $phone = clean_phone(post('phone'));
    $email = strtolower(post('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!valid_name(post('name'))) {
        $errors[] = 'Enter your full name.';
    }
    if (!valid_email($email)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!$phone) {
        $errors[] = 'Enter a valid Nigerian phone number, for example 08012345678.';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Use a password of 8 to 72 characters.';
    }
    if (!$errors) {
        try {
            q('INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)',
                [post('name'), $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            sign_in(row('SELECT * FROM users WHERE email = ?', [$email]));
            flash('Your account is ready.');
            redirect($next);
        } catch (PDOException $ex) {
            if (!is_duplicate($ex)) {
                throw $ex;
            }
            $errors[] = 'An account with that email already exists. Log in instead.';
        }
    }
}
page_start('Create an account');
?>
<section class="narrow">
  <h1>Create an account</h1>
  <p>Keep all your bookings in one place and fill in forms faster.</p>
  <?php foreach ($errors as $error) { notice($error, 'bad'); } ?>
  <form method="post"><?= csrf_field() ?>
    <?= field('name', 'Full name', post('name'), 'text', 'required maxlength="100" autocomplete="name"') ?>
    <?= field('email', 'Email address', post('email'), 'email', 'required maxlength="150" autocomplete="email"') ?>
    <?= field('phone', 'Phone number', post('phone'), 'tel', 'required autocomplete="tel" placeholder="08012345678"') ?>
    <?= field('password', 'Password (at least 8 characters)', '', 'password', 'required minlength="8" maxlength="72" autocomplete="new-password"') ?>
    <button class="btn wide">Create account</button>
  </form>
  <p>Already have one? <a href="login.php">Log in</a></p>
</section>
<?php page_end();
