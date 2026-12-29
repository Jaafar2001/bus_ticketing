<?php
declare(strict_types=1);

/** Records that a payment was started and returns its reference. */
function start_payment(array $booking, string $provider): string
{
    $reference = 'BUS-' . $booking['reference'] . '-' . bin2hex(random_bytes(5));
    q('INSERT INTO payments (booking_id, reference, provider, amount) VALUES (?, ?, ?, ?)',
        [$booking['id'], $reference, $provider, $booking['amount']]);
    return $reference;
}

/**
 * Applies money that has really arrived. Safe to call twice for the same payment,
 * because Paystack may report it through both the customer's return and the webhook.
 */
function complete_payment(string $payment_reference, int $amount_paid): void
{
    transaction(function () use ($payment_reference, $amount_paid): void {
        $booking_id = value('SELECT booking_id FROM payments WHERE reference = ?', [$payment_reference]);
        if (!$booking_id) {
            throw new RuntimeException("Unknown payment $payment_reference");
        }
        $booking = lock_booking((int) $booking_id);
        $payment = row('SELECT * FROM payments WHERE reference = ? FOR UPDATE', [$payment_reference]);
        if ($payment['status'] === 'success') {
            return;
        }
        if ($amount_paid !== (int) $payment['amount']) {
            throw new RuntimeException("Payment $payment_reference was for the wrong amount");
        }
        q("UPDATE payments SET status = 'success', paid_at = NOW() WHERE id = ?", [$payment['id']]);

        if ($booking['status'] === 'paid') {
            add_refund((int) $booking['id'], $amount_paid, 'Paid twice');
            return;
        }
        $can_travel = $booking['trip_status'] === 'scheduled' && strtotime($booking['departs_at']) > time();
        if ($booking['status'] === 'cancelled' || !$can_travel || !reclaim_seats((int) $booking['id'])) {
            q("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$booking['id']]);
            q('UPDATE booking_seats SET active = NULL WHERE booking_id = ?', [$booking['id']]);
            add_refund((int) $booking['id'], $amount_paid, 'Paid after the seats were released');
            return;
        }
        q("UPDATE bookings SET status = 'paid' WHERE id = ?", [$booking['id']]);
    });
}

/** Takes the seats back when payment arrived late. False when somebody else has one of them. */
function reclaim_seats(int $booking_id): bool
{
    db()->exec('SAVEPOINT reclaim');
    try {
        q('UPDATE booking_seats SET active = 1 WHERE booking_id = ?', [$booking_id]);
        return true;
    } catch (PDOException $ex) {
        if (!is_duplicate($ex)) {
            throw $ex;
        }
        db()->exec('ROLLBACK TO SAVEPOINT reclaim');
        return false;
    }
}

function paystack(string $method, string $path, ?array $body = null): array
{
    $curl = curl_init(rtrim(config('paystack_base'), '/') . $path);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . config('paystack_secret'),
            'Content-Type: application/json',
        ],
    ]);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $response = curl_exec($curl);
    $error = curl_error($curl);
    $json = is_string($response) ? json_decode($response, true) : null;
    if (!is_array($json) || ($json['status'] ?? false) !== true) {
        throw new RuntimeException('Paystack: ' . ($json['message'] ?? $error ?: 'no reply'));
    }
    return $json['data'];
}

/** Starts a Paystack checkout and returns the page to send the customer to. */
function paystack_checkout(array $booking): string
{
    $reference = start_payment($booking, 'paystack');
    return paystack('POST', '/transaction/initialize', [
        'email'        => $booking['email'],
        'amount'       => $booking['amount'] * 100, // Paystack counts in kobo
        'currency'     => 'NGN',
        'reference'    => $reference,
        'callback_url' => absolute_url('pay-return.php'),
        'metadata'     => ['booking' => $booking['reference']],
    ])['authorization_url'];
}

/** Asks Paystack directly whether a payment succeeded. The browser is never trusted. */
function verify_paystack(string $reference): bool
{
    if (!value("SELECT 1 FROM payments WHERE reference = ? AND provider = 'paystack'", [$reference])) {
        return false;
    }
    $data = paystack('GET', '/transaction/verify/' . rawurlencode($reference));
    if (($data['status'] ?? '') !== 'success' || ($data['currency'] ?? '') !== 'NGN'
        || ($data['reference'] ?? '') !== $reference || $data['amount'] % 100 !== 0) {
        return false;
    }
    complete_payment($reference, intdiv($data['amount'], 100));
    return true;
}
