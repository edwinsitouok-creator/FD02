<?php
declare(strict_types=1);

require_once __DIR__ . '/pricing.php';

function parse_ride_type(?string $value): string
{
    if ($value === null || !in_array($value, ['place', 'course'], true)) {
        throw new ApiException(400, "Invalid ride type. Use 'place' (shared seat) or 'course' (private ride).");
    }
    return $value;
}

function parse_period(?string $value): string
{
    if ($value === null || !in_array($value, ['day', 'night'], true)) {
        throw new ApiException(400, "Invalid period. Use 'day' or 'night'.");
    }
    return $value;
}

/**
 * Applies the business rules and returns the recommendation:
 * median of the last 90 days if >= 3 reports, otherwise the distance-based estimation.
 */
function compute_estimate(PDO $pdo, int $fromId, int $toId, string $type, string $period): array
{
    if ($fromId === $toId) {
        throw new ApiException(400, 'Origin and destination must be different.');
    }

    $st = $pdo->prepare('SELECT id, name, neighbourhood, latitude, longitude FROM places WHERE id IN (?, ?)');
    $st->execute([$fromId, $toId]);
    $found = [];
    foreach ($st->fetchAll() as $row) {
        $found[(int)$row['id']] = $row;
    }
    if (!isset($found[$fromId], $found[$toId])) {
        throw new ApiException(404, 'Unknown origin or destination place.');
    }
    $o = $found[$fromId];
    $d = $found[$toId];

    $km = haversine_km((float)$o['latitude'], (float)$o['longitude'], (float)$d['latitude'], (float)$d['longitude']);

    $st = $pdo->prepare(
        'SELECT price FROM fare_reports
         WHERE origin_id = ? AND destination_id = ? AND ride_type = ? AND period = ?
           AND reported_at >= (NOW() - INTERVAL ' . WINDOW_DAYS . ' DAY)
         ORDER BY price'
    );
    $st->execute([$fromId, $toId, $type, $period]);
    $prices = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    $count = count($prices);

    if ($count >= MIN_REPORTS) {
        $source = 'community';
        $recommended = round_to_50(median($prices));
        $min = round_to_50(percentile($prices, 0.25));
        $max = round_to_50(percentile($prices, 0.75));
        $message = "Median of $count prices reported by users for this trip in the last " . WINDOW_DAYS . ' days.';
    } else {
        $source = 'estimate';
        $recommended = fallback_price($km, $type, $period);
        $min = round_to_50($recommended * 0.85);
        $max = round_to_50($recommended * 1.15);
        $message = 'This is an estimation: there are not enough reports yet, so the price comes from a '
            . 'distance-based formula. Report what you pay to help the community.';
    }

    return [
        'origin' => ['id' => (int)$o['id'], 'name' => $o['name']],
        'destination' => ['id' => (int)$d['id'], 'name' => $d['name']],
        'ride_type' => $type,
        'period' => $period,
        'recommended_price' => $recommended,
        'range' => ['min' => $min, 'max' => $max],
        'currency' => 'FCFA',
        'report_count' => $count,
        'source' => $source,
        'distance_km' => round($km, 1),
        'message' => $message,
    ];
}
