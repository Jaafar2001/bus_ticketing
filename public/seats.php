<?php
// Seats already taken on a trip, so the seat map stays current while it is open.
require __DIR__ . '/../src/bootstrap.php';
release_expired();
header('Content-Type: application/json');
header('Cache-Control: no-store');
echo json_encode(taken_seats((int) get('id')));
