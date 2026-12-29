<?php
// Creates the database, sample routes and the first administrator.
// Usage: php setup.php admin@example.com
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/src/bootstrap.php';

$email = strtolower($argv[1] ?? '');
if (!valid_email($email)) {
    exit("Usage: php setup.php your-email@example.com\n");
}

$name = config('db_name');
if (!preg_match('/^\w+$/', $name)) {
    exit("db_name may only contain letters, numbers and underscores.\n");
}
$server = new PDO(sprintf('mysql:host=%s;port=%d', config('db_host'), config('db_port')),
    config('db_user'), config('db_pass'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
if (rows('SHOW TABLES')) {
    exit("The database '$name' already has tables, so nothing was changed.\n");
}
db()->exec(file_get_contents(__DIR__ . '/database/schema.sql'));

$password = bin2hex(random_bytes(6));
q("INSERT INTO users (name, email, phone, password_hash, role) VALUES ('Administrator', ?, '', ?, 'admin')",
    [$email, password_hash($password, PASSWORD_DEFAULT)]);

// Sample data. Durations and fares are placeholders: correct them in the staff area.
$routes = [['Damaturu', 'Nguru', 240, 2000], ['Damaturu', 'Potiskum', 90, 1500],
           ['Damaturu', 'Maiduguri', 120, 2500], ['Damaturu', 'Kano', 360, 6000]];
$buses = [['Toyota Hiace', 'SAMPLE-01', 14, 2, 1, 'Air conditioning'],
          ['Toyota Hiace', 'SAMPLE-02', 14, 2, 1, 'Air conditioning'],
          ['Toyota Coaster', 'SAMPLE-03', 28, 2, 2, 'Air conditioning, Phone charging'],
          ['Toyota Coaster', 'SAMPLE-04', 28, 2, 2, 'Air conditioning, Phone charging']];
foreach ($buses as $bus) {
    q('INSERT INTO buses (name, plate, capacity, seats_left, seats_right, amenities) VALUES (?, ?, ?, ?, ?, ?)', $bus);
}
foreach ($routes as $i => [$from, $to, $minutes, $fare]) {
    q('INSERT INTO routes (origin, destination, duration_minutes, fare) VALUES (?, ?, ?, ?), (?, ?, ?, ?)',
        [$from, $to, $minutes, $fare, $to, $from, $minutes, $fare]);
    $out = $i * 2 + 1;
    for ($d = 0; $d < 14; $d++) {
        $date = date('Y-m-d', strtotime("+$d days"));
        add_trip($out, $i + 1, "$date 07:30:00", $fare);
        add_trip($out + 1, $i + 1, "$date 15:00:00", $fare);
    }
}

echo "Ready.\n\nAdministrator: $email\nPassword:      $password\n\nSign in and change this password on the account page.\n";
