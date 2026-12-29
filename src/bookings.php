<?php
declare(strict_types=1);

/** A problem that should be explained to the customer. */
class BookingError extends RuntimeException
{
}

const TRIP_SELECT = "SELECT t.*, r.origin, r.destination, r.duration_minutes,
    b.name AS bus_name, b.plate, b.capacity, b.seats_left, b.seats_right, b.amenities,
    (SELECT COUNT(*) FROM booking_seats s WHERE s.trip_id = t.id AND s.active = 1) AS taken
    FROM trips t JOIN routes r ON r.id = t.route_id JOIN buses b ON b.id = t.bus_id ";

function find_trip(int $id): ?array
{
    return row(TRIP_SELECT . 'WHERE t.id = ?', [$id]);
}

function taken_seats(int $trip_id): array
{
    return array_map('intval', array_column(
        rows('SELECT seat_no FROM booking_seats WHERE trip_id = ? AND active = 1', [$trip_id]), 'seat_no'));
}

/** Online sales close before departure; staff can sell until the bus leaves. */
function sales_open(array $trip, bool $counter = false): bool
{
    $close = strtotime($trip['departs_at']) - ($counter ? 0 : config('sales_close_minutes') * 60);
    return $trip['status'] === 'scheduled' && time() < $close;
}

/** Frees seats whose payment time ran out. Called before seats are shown or sold. */
function release_expired(): void
{
    transaction(function (): void {
        q("UPDATE bookings b JOIN booking_seats s ON s.booking_id = b.id
           SET b.status = 'expired', s.active = NULL
           WHERE b.status = 'pending' AND b.expires_at <= NOW()");
    });
}

function new_reference(): string
{
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no I, O, 0 or 1
    do {
        $reference = '';
        for ($i = 0; $i < 8; $i++) {
            $reference .= $letters[random_int(0, 31)];
        }
    } while (value('SELECT 1 FROM bookings WHERE reference = ?', [$reference]));
    return $reference;
}

/**
 * Holds seats and returns the booking reference.
 * $passengers is [seat number => ['name' =>, 'kin_name' =>, 'kin_phone' =>]], already validated.
 */
function create_booking(int $trip_id, array $passengers, array $contact, ?int $user_id, ?int $sold_by = null): string
{
    release_expired();
    try {
        return transaction(function () use ($trip_id, $passengers, $contact, $user_id, $sold_by): string {
            // Locking the trip makes sales and cancellations on it happen one at a time.
            q('SELECT id FROM trips WHERE id = ? FOR UPDATE', [$trip_id]);
            $trip = find_trip($trip_id);
            if (!$trip || !sales_open($trip, $sold_by !== null)) {
                throw new BookingError('Booking has closed for this trip.');
            }
            if (!$passengers || count($passengers) > config('max_seats')) {
                throw new BookingError('Choose between 1 and ' . config('max_seats') . ' seats.');
            }
            $reference = new_reference();
            q('INSERT INTO bookings (reference, user_id, sold_by, trip_id, contact_name, email, phone, amount, expires_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW() + INTERVAL ? MINUTE)', [
                $reference, $user_id, $sold_by, $trip_id, $contact['name'], $contact['email'], $contact['phone'],
                $trip['fare'] * count($passengers), config('hold_minutes'),
            ]);
            $booking_id = (int) db()->lastInsertId();
            foreach ($passengers as $seat => $person) {
                if ($seat < 1 || $seat > $trip['capacity']) {
                    throw new BookingError('That seat does not exist on this bus.');
                }
                q('INSERT INTO booking_seats (booking_id, trip_id, seat_no, passenger_name, kin_name, kin_phone)
                   VALUES (?, ?, ?, ?, ?, ?)',
                    [$booking_id, $trip_id, $seat, $person['name'], $person['kin_name'], $person['kin_phone']]);
            }
            return $reference;
        });
    } catch (PDOException $ex) {
        if (is_duplicate($ex)) {
            throw new BookingError('Someone just took one of those seats. Please choose again.');
        }
        throw $ex;
    }
}

function find_booking(string $reference): ?array
{
    return row('SELECT b.*, t.departs_at, t.arrives_at, t.status AS trip_status, r.origin, r.destination,
                       bus.name AS bus_name, bus.plate
                FROM bookings b JOIN trips t ON t.id = b.trip_id JOIN routes r ON r.id = t.route_id
                JOIN buses bus ON bus.id = t.bus_id WHERE b.reference = ?', [strtoupper($reference)]);
}

function booking_seats(int $booking_id): array
{
    return rows('SELECT * FROM booking_seats WHERE booking_id = ? ORDER BY seat_no', [$booking_id]);
}

/** Staff, the account that booked, or a visitor who made or looked up the booking. */
function can_view_booking(array $booking): bool
{
    return is_staff()
        || (user() && (int) $booking['user_id'] === (int) user()['id'])
        || isset($_SESSION['bookings'][$booking['reference']]);
}

function require_booking(string $reference): array
{
    release_expired();
    $booking = find_booking($reference);
    if (!$booking || !can_view_booking($booking)) {
        flash('Enter your booking reference and phone number to open that booking.', 'bad');
        redirect('find.php');
    }
    return $booking;
}

/** Locks a booking and its trip, always in the same order, so changes cannot overlap. */
function lock_booking(int $booking_id): array
{
    q('SELECT t.id FROM trips t WHERE t.id = (SELECT trip_id FROM bookings WHERE id = ?) FOR UPDATE', [$booking_id]);
    return row('SELECT b.*, t.departs_at, t.status AS trip_status
                FROM bookings b JOIN trips t ON t.id = b.trip_id WHERE b.id = ? FOR UPDATE', [$booking_id]);
}

function refund_percent(string $departs_at): int
{
    $hours = (strtotime($departs_at) - time()) / 3600;
    foreach (config('refund_rules') as [$minimum, $percent]) {
        if ($hours >= $minimum) {
            return $percent;
        }
    }
    return 0;
}

function add_refund(int $booking_id, int $amount, string $reason): void
{
    if ($amount > 0) {
        q('INSERT INTO refunds (booking_id, amount, reason) VALUES (?, ?, ?)', [$booking_id, $amount, $reason]);
    }
}

/** Cancels a booking and returns the refund due in naira. */
function cancel_booking(int $booking_id): int
{
    return transaction(function () use ($booking_id): int {
        $booking = lock_booking($booking_id);
        if (!in_array($booking['status'], ['pending', 'paid'], true)) {
            throw new BookingError('This booking is already closed.');
        }
        if (strtotime($booking['departs_at']) <= time()) {
            throw new BookingError('This trip has already left, so it cannot be cancelled.');
        }
        if (value('SELECT COUNT(*) FROM booking_seats WHERE booking_id = ? AND checked_in_at IS NOT NULL', [$booking_id])) {
            throw new BookingError('A passenger has already checked in, so this booking cannot be cancelled.');
        }
        $refund = $booking['status'] === 'paid'
            ? intdiv($booking['amount'] * refund_percent($booking['departs_at']), 100) : 0;
        q("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$booking_id]);
        q('UPDATE booking_seats SET active = NULL WHERE booking_id = ?', [$booking_id]);
        add_refund($booking_id, $refund, 'Cancelled by customer');
        return $refund;
    });
}

/** Cancels a trip; everyone who paid is owed a full refund. Returns how many bookings were paid. */
function cancel_trip(int $trip_id): int
{
    return transaction(function () use ($trip_id): int {
        $trip = row('SELECT * FROM trips WHERE id = ? FOR UPDATE', [$trip_id]);
        if (!$trip || $trip['status'] !== 'scheduled' || strtotime($trip['departs_at']) <= time()) {
            throw new BookingError('Only upcoming trips can be cancelled.');
        }
        $paid = rows("SELECT id, amount FROM bookings WHERE trip_id = ? AND status = 'paid' FOR UPDATE", [$trip_id]);
        foreach ($paid as $booking) {
            add_refund((int) $booking['id'], (int) $booking['amount'], 'Trip cancelled');
        }
        q("UPDATE trips SET status = 'cancelled' WHERE id = ?", [$trip_id]);
        q("UPDATE bookings SET status = 'cancelled' WHERE trip_id = ? AND status IN ('pending', 'paid')", [$trip_id]);
        q('UPDATE booking_seats SET active = NULL WHERE trip_id = ?', [$trip_id]);
        return count($paid);
    });
}

/** Adds a trip unless the bus is already on the road at that time. */
function add_trip(int $route_id, int $bus_id, string $departs_at, int $fare): bool
{
    return transaction(function () use ($route_id, $bus_id, $departs_at, $fare): bool {
        q('SELECT id FROM buses WHERE id = ? FOR UPDATE', [$bus_id]);
        $minutes = (int) value('SELECT duration_minutes FROM routes WHERE id = ?', [$route_id]);
        $arrives_at = date('Y-m-d H:i:s', strtotime($departs_at) + $minutes * 60);
        if (value("SELECT 1 FROM trips WHERE bus_id = ? AND status = 'scheduled' AND departs_at < ? AND arrives_at > ? LIMIT 1",
            [$bus_id, $arrives_at, $departs_at])) {
            return false;
        }
        q('INSERT INTO trips (route_id, bus_id, departs_at, arrives_at, fare) VALUES (?, ?, ?, ?, ?)',
            [$route_id, $bus_id, $departs_at, $arrives_at, $fare]);
        return true;
    });
}
