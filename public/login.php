<?php
require __DIR__ . '/../src/bootstrap.php';
$next = safe_next(get('next'), '');
if (user()) {
    redirect($next ?: 'account.php');
}
$error = '';
if (is_post()) {
    $email = strtolower(post('email'));
    if (too_many_attempts('login') || too_many_attempts("login:$email")) {
        $error = 'Too many tries. Please wait 15 minutes.';
    } else {
        $found = row('SELECT * FROM users WHERE email = ?', [$email]);
        // Always check a hash, so the reply takes as long whether or not the account exists.
        $hash = $found['password_hash'] ?? '$2y$10$p5AK9mN6uqarTCoaB4Z5Re8ZkPc33VgFWnTNwPiATnSP.NkL1CLX2';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if (password_verify($password, $hash) && $found) {
            sign_in($found);
            redirect($next ?: ($found['role'] === 'customer' ? 'account.php' : 'admin/index.php'));
        }
        record_attempt('login');
        record_attempt("login:$email");
        $error = 'That email and password do not match.';
    }
}
page_start('Log in');
?>
<section class="narrow">
  <h1>Log in</h1>
  <?php if ($error) { notice($error, 'bad'); } ?>
  <form method="post"><?= csrf_field() ?>
    <?= field('email', 'Email address', post('email'), 'email', 'required autocomplete="email"') ?>
    <?= field('password', 'Password', '', 'password', 'required autocomplete="current-password"') ?>
    <button class="btn wide">Log in</button>
  </form>
  <p>New here? <a href="signup.php<?= $next ? '?next=' . e(urlencode($next)) : '' ?>">Create an account</a></p>
  <p class="hint">Forgot your password? <a href="contact.php">Contact us</a> and our staff will reset it. You can still <a href="find.php">open a booking</a> without logging in.</p>
</section>
<?php page_end();
