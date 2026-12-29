<?php
declare(strict_types=1);

function page_start(string $title): void
{
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $in_admin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
    $link = function (string $path, string $label) use ($current, $in_admin): string {
        $here = !$in_admin && $current === $path;
        return '<a href="' . url($path) . '"' . ($here ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    };
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(config('app_name')) ?></title>
<link rel="stylesheet" href="<?= url('assets/style.css') ?>">
<link rel="icon" href="<?= url('assets/icon.svg') ?>" type="image/svg+xml">
<script src="<?= url('assets/app.js') ?>" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
  <div class="wrap top-row">
    <a class="brand" href="<?= url() ?>"><img src="<?= url('assets/icon.svg') ?>" alt="" width="34" height="34"><?= e(config('app_name')) ?></a>
    <button class="menu-button" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav id="menu" aria-label="Main">
      <?= $link('index.php', 'Book a trip') ?>
      <?= $link('find.php', 'Find my booking') ?>
      <?= $link('about.php', 'How it works') ?>
      <?= $link('contact.php', 'Contact') ?>
      <?php if (user()): ?>
        <?php if (is_staff()): ?><a href="<?= url('admin/index.php') ?>"<?= $in_admin ? ' aria-current="page"' : '' ?>>Staff area</a><?php endif ?>
        <?= $link('account.php', 'My account') ?>
        <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="linklike">Log out</button></form>
      <?php else: ?>
        <?= $link('login.php', 'Log in') ?>
      <?php endif ?>
    </nav>
  </div>
</header>
<?php if (config('payment_mode') === 'demo'): ?>
<p class="demo-note">Test mode: no real money is charged and tickets are not valid for travel.</p>
<?php endif ?>
<?php if ($in_admin && is_staff()) { admin_nav($current); } ?>
<main id="main" class="wrap">
<?php
    foreach ($_SESSION['flash'] ?? [] as [$type, $message]) {
        notice($message, $type);
    }
    unset($_SESSION['flash']);
}

function admin_nav(string $current): void
{
    $links = ['index.php' => 'Overview', 'trips.php' => 'Trips', 'checkin.php' => 'Check-in',
              'bookings.php' => 'Bookings', 'refunds.php' => 'Refunds', 'messages.php' => 'Messages'];
    if (is_admin()) {
        $links += ['routes.php' => 'Routes', 'buses.php' => 'Buses', 'users.php' => 'Users'];
    }
    echo '<nav class="admin-nav" aria-label="Staff area"><div class="wrap">';
    foreach ($links as $path => $label) {
        $here = $current === $path || ($current === 'trip.php' && $path === 'trips.php');
        echo '<a href="' . url("admin/$path") . '"' . ($here ? ' aria-current="page"' : '') . ">$label</a>";
    }
    echo '</div></nav>';
}

function page_end(): void
{
    ?>
</main>
<footer class="foot">
  <div class="wrap">
    <p><strong><?= e(config('app_long')) ?></strong></p>
    <p><a href="<?= url('about.php') ?>#refunds">Refund rules</a> <a href="<?= url('contact.php') ?>">Contact us</a></p>
    <p>Developed by Sallau</p>
  </div>
</footer>
</body>
</html>
<?php
}

function notice(string $message, string $type = 'good'): void
{
    echo '<p class="notice ' . e($type) . '" role="' . ($type === 'bad' ? 'alert' : 'status') . '">' . e($message) . '</p>';
}

function field(string $name, string $label, string $value = '', string $type = 'text', string $attributes = 'required'): string
{
    return '<div class="field"><label for="' . $name . '">' . e($label) . '</label>'
         . '<input id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . e($value) . '" ' . $attributes . '></div>';
}

/** $options is [value => label]. */
function select(string $name, string $label, array $options, string $selected = '', string $prompt = 'Choose'): string
{
    $html = '<div class="field"><label for="' . $name . '">' . e($label) . '</label><select id="' . $name . '" name="' . $name . '" required>'
          . '<option value="">' . e($prompt) . '</option>';
    foreach ($options as $value => $text) {
        $html .= '<option value="' . e($value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $html . '</select></div>';
}

function status_tag(string $status): string
{
    $labels = ['pending' => 'Awaiting payment', 'paid' => 'Paid', 'expired' => 'Expired', 'cancelled' => 'Cancelled',
               'scheduled' => 'Scheduled', 'departed' => 'Departed', 'due' => 'Refund due', 'done' => 'Refunded'];
    return '<span class="tag ' . e($status) . '">' . e($labels[$status] ?? $status) . '</span>';
}

function trip_status(array $trip): string
{
    return $trip['status'] === 'scheduled' && strtotime($trip['departs_at']) <= time() ? 'departed' : $trip['status'];
}

function search_form(string $from = '', string $to = '', string $date = ''): void
{
    $origins = array_column(rows('SELECT DISTINCT origin FROM routes WHERE active = 1 ORDER BY origin'), 'origin');
    $destinations = array_column(rows('SELECT DISTINCT destination FROM routes WHERE active = 1 ORDER BY destination'), 'destination');
    ?>
<form class="search" action="<?= url('search.php') ?>" method="get">
  <?= select('from', 'From', array_combine($origins, $origins), $from, 'Choose town') ?>
  <button class="swap" type="button" data-swap aria-label="Swap towns">⇄</button>
  <?= select('to', 'To', array_combine($destinations, $destinations), $to, 'Choose town') ?>
  <?= field('date', 'Travel date', $date ?: date('Y-m-d'), 'date', 'required min="' . date('Y-m-d') . '"') ?>
  <button class="btn yellow">Find buses</button>
</form>
<?php
}

function trip_rows(array $trips, bool $show_day = false): void
{
    echo '<ul class="board">';
    foreach ($trips as $trip) {
        $left = $trip['capacity'] - $trip['taken'];
        ?>
  <li>
    <div class="when"><strong><?= clock($trip['departs_at']) ?></strong><span><?= $show_day ? day($trip['departs_at']) : 'arrives ' . clock($trip['arrives_at']) ?></span></div>
    <div class="where"><strong><?= e($trip['origin']) ?> <span class="arrow" aria-label="to">→</span> <?= e($trip['destination']) ?></strong>
      <span><?= e($trip['bus_name']) ?>, about <?= duration($trip['duration_minutes']) ?><?= $trip['amenities'] ? '. ' . e($trip['amenities']) : '' ?></span></div>
    <div class="left<?= $left <= 4 ? ' few' : '' ?>"><?= $left > 0 ? $left . ' ' . ($left === 1 ? 'seat' : 'seats') . ' left' : 'Full' ?></div>
    <div class="fare"><?= money($trip['fare']) ?></div>
    <?php if ($left > 0): ?><a class="btn" href="<?= url('trip.php?id=' . $trip['id']) ?>" aria-label="Choose seats, <?= e($trip['origin'] . ' to ' . $trip['destination'] . ', ' . clock($trip['departs_at'])) ?>">Choose seats</a>
    <?php else: ?><span class="btn off">Full</span><?php endif ?>
  </li>
<?php
    }
    echo '</ul>';
}

function qr_image(string $text): string
{
    $options = new chillerlan\QRCode\QROptions([
        'outputType'   => chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG,
        'outputBase64' => true,
        'connectPaths' => true,
        'drawLightModules' => false,
        'svgUseFillAttributes' => true,
    ]);
    return (new chillerlan\QRCode\QRCode($options))->render($text);
}
