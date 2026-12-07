<?php
declare(strict_types=1);

// POST /api/reports  {origin_id, destination_id, price, ride_type, period}  ->  201 or 400
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/lib/estimate_service.php';
require_method('POST');

function to_int(mixed $v): ?int
{
    if (is_int($v)) {
        return $v;
    }
    if (is_float($v) && floor($v) === $v) {
        return (int)$v;
    }
    if (is_string($v) && preg_match('/^\d+$/', $v) === 1) {
        return (int)$v;
    }
    return null;
}

$data = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($data)) {
    throw new ApiException(400, 'Request body must be valid JSON.');
}

// 1) Validation of the business rules
$originId = to_int($data['origin_id'] ?? null);
$destinationId = to_int($data['destination_id'] ?? null);
$price = to_int($data['price'] ?? null);
if ($originId === null || $destinationId === null) {
    throw new ApiException(400, 'origin_id and destination_id are required.');
}
if ($originId === $destinationId) {
    throw new ApiException(400, 'Origin and destination must be different.');
}
if ($price === null) {
    throw new ApiException(400, 'Price must be a whole number of FCFA.');
}
if ($price < PRICE_MIN || $price > PRICE_MAX) {
    throw new ApiException(400, 'Price must be between 100 and 10,000 FCFA.');
}
$type = parse_ride_type(isset($data['ride_type']) ? (string)$data['ride_type'] : null);
$period = parse_period(isset($data['period']) ? (string)$data['period'] : null);

$pdo = db();

// 2) Anti-abuse measure 1: reject prices far from the current recommendation
$reference = compute_estimate($pdo, $originId, $destinationId, $type, $period)['recommended_price'];
if ($price < $reference * OUTLIER_LOW || $price > $reference * OUTLIER_HIGH) {
    throw new ApiException(400, 'This price looks abnormal for this trip (recommended: about '
        . $reference . ' FCFA). Please check the amount.');
}

// 3) Anti-abuse measure 2: rate limit per client (hashed IP)
$clientHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . env('APP_SALT', 'taxip'));
$st = $pdo->prepare(
    'SELECT COUNT(*) FROM fare_reports WHERE client_hash = ? AND reported_at >= (NOW() - INTERVAL '
    . RATE_LIMIT_WINDOW_HOURS . ' HOUR)'
);
$st->execute([$clientHash]);
if ((int)$st->fetchColumn() >= RATE_LIMIT_MAX) {
    throw new ApiException(429, 'Too many reports from your device. Please try again later.');
}

// 4) Store
$st = $pdo->prepare(
    'INSERT INTO fare_reports (origin_id, destination_id, price, ride_type, period, client_hash)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$st->execute([$originId, $destinationId, $price, $type, $period, $clientHash]);

json_response(201, [
    'id' => (int)$pdo->lastInsertId(),
    'message' => 'Thank you! Your price has been recorded.',
]);
