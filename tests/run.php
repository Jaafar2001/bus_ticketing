<?php
// Checks the rules that protect seats and money, in a separate database that is erased each time.
// Usage: php tests/run.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
putenv('BUS_DB_NAME=bus_ticketing_test');
require __DIR__ . '/../src/bootstrap.php';

const CONTACT = ['name' => 'Test Person', 'email' => 'test@example.com', 'phone' => '08000000000'];

if (($argv[1] ?? '') === 'grab') { // a rival customer, started by the race test below
    try {
        create_booking((int) $argv[2], people([5, 6]), CONTACT, null);
        echo 'won';
    } catch (BookingError) {
        echo 'lost';
    }
    exit;
}

function people(array $seats): array
{
    return array_fill_keys($seats, ['name' => 'Test Person', 'kin_name' => 'Next Kin', 'kin_phone' => '08000000001']);
}
function check(string $what, bool $ok): void
{
    global $failed;
    echo($ok ? 'pass  ' : 'FAIL  ') . $what . "\n";
    $failed = $failed || !$ok;
}
function refuses(callable $work): bool
{
    try {
        $work();
        return false;
    } catch (BookingError) {
        return true;
    }
}
function trip(string $when): int
{
    static $bus = 0;
    q("INSERT INTO buses (name, plate, capacity) VALUES ('Bus', ?, 14)", ['T' . ++$bus]);
    add_trip(1, (int) db()->lastInsertId(), date('Y-m-d H:i:s', strtotime($when)), 2000);
    return (int) value('SELECT MAX(id) FROM trips');
}
function book(int $trip, array $seats): array
{
    return find_booking(create_booking($trip, people($seats), CONTACT, null));
}
function pay(array $booking): string
{
    $reference = start_payment($booking, 'demo');
    complete_payment($reference, (int) $booking['amount']);
    return $reference;
}
function status(array $booking): string
{
    return find_booking($booking['reference'])['status'];
}
function owed(array $booking): int
{
    return (int) value('SELECT COALESCE(SUM(amount), 0) FROM refunds WHERE booking_id = ?', [$booking['id']]);
}
function expire(array $booking): void
{
    q('UPDATE bookings SET expires_at = NOW() - INTERVAL 1 MINUTE WHERE id = ?', [$booking['id']]);
    release_expired();
}

$failed = false;
$server = new PDO(sprintf('mysql:host=%s;port=%d', config('db_host'), config('db_port')), config('db_user'), config('db_pass'));
$server->exec('DROP DATABASE IF EXISTS bus_ticketing_test');
$server->exec('CREATE DATABASE bus_ticketing_test CHARACTER SET utf8mb4');
db()->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
q("INSERT INTO routes (origin, destination, duration_minutes, fare) VALUES ('A Town', 'B Town', 120, 2000)");

$trip = trip('+3 days');
$a = book($trip, [1, 2]);
check('price comes from the trip', (int) $a['amount'] === 4000);
check('a held seat cannot be sold again', refuses(fn () => book($trip, [2, 3])));
check('a refused booking leaves nothing behind', taken_seats($trip) === [1, 2]);
check('seats outside the bus are refused', refuses(fn () => book($trip, [15])));
check('too many seats are refused', refuses(fn () => book($trip, range(3, 9))));

$ref = pay($a);
check('payment confirms the booking', status($a) === 'paid');
complete_payment($ref, 4000);
check('the same payment reported twice counts once', owed($a) === 0);
pay($a);
check('a second payment is owed back', owed($a) === 4000);

$b = book($trip, [3]);
$short = start_payment($b, 'demo');
try {
    complete_payment($short, 100);
    check('a wrong amount is refused', false);
} catch (RuntimeException) {
    check('a wrong amount is refused', status($b) === 'pending');
}
expire($b);
check('unpaid seats are released', status($b) === 'expired' && !in_array(3, taken_seats($trip), true));
pay($b);
check('late payment gets free seats back', status($b) === 'paid' && in_array(3, taken_seats($trip), true));

$c = book($trip, [4]);
expire($c);
$rival = book($trip, [4]);
pay($c);
check('late payment for a resold seat is refunded', status($c) === 'cancelled' && owed($c) === 2000 && status($rival) === 'pending');

check('early cancellation refunds 90%', cancel_booking((int) $b['id']) === 1800);
check('cancelling frees the seat', !in_array(3, taken_seats($trip), true));
check('a booking cannot be cancelled twice', refuses(fn () => cancel_booking((int) $b['id'])));

$soon = trip('+8 hours');
$d = book($soon, [1]);
pay($d);
check('cancelling 8 hours before refunds 50%', cancel_booking((int) $d['id']) === 1000);
$near = trip('+2 hours');
$f = book($near, [1]);
pay($f);
check('cancelling 2 hours before refunds nothing', cancel_booking((int) $f['id']) === 0);
$closing = trip('+10 minutes');
check('online sales close before departure', refuses(fn () => book($closing, [1])));

$gone = trip('+5 days');
$g = book($gone, [1, 2]);
pay($g);
$h = book($gone, [3]);
cancel_trip($gone);
check('cancelling a trip refunds in full', status($g) === 'cancelled' && owed($g) === 4000 && owed($h) === 0);
check('a cancelled trip cannot be sold', refuses(fn () => book($gone, [4])));

$bus = (int) value('SELECT bus_id FROM trips WHERE id = ?', [$trip]);
$leaves = value('SELECT departs_at FROM trips WHERE id = ?', [$trip]);
check('a bus cannot be on two trips at once', !add_trip(1, $bus, date('Y-m-d H:i:s', strtotime($leaves) + 3600), 2000));

$race = trip('+4 days');
$rivals = [];
for ($i = 0; $i < 12; $i++) {
    $rivals[] = popen(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . " grab $race", 'r');
}
$results = array_map(function ($pipe) {
    $text = stream_get_contents($pipe);
    pclose($pipe);
    return $text;
}, $rivals);
check('12 people grabbing the same seats: one wins', count(array_keys($results, 'won')) === 1 && count(array_keys($results, 'lost')) === 11);

$server->exec('DROP DATABASE bus_ticketing_test');
echo $failed ? "\nSome checks failed.\n" : "\nAll checks passed.\n";
exit($failed ? 1 : 0);
