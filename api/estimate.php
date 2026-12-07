<?php
declare(strict_types=1);

// GET /api/estimate?from=ID&to=ID&type=place|course&period=day|night
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/lib/estimate_service.php';
require_method('GET');

$from = filter_input(INPUT_GET, 'from', FILTER_VALIDATE_INT);
$to = filter_input(INPUT_GET, 'to', FILTER_VALIDATE_INT);
if (!$from || !$to) {
    throw new ApiException(400, "Parameters 'from' and 'to' must be place ids.");
}
$type = parse_ride_type($_GET['type'] ?? null);
$period = parse_period($_GET['period'] ?? null);

json_response(200, compute_estimate(db(), $from, $to, $type, $period));
