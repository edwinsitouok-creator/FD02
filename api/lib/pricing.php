<?php
declare(strict_types=1);

/**
 * Pure pricing functions (no database, no HTTP) so they can be unit-tested.
 * Business rules come from the exam paper.
 */

const MIN_REPORTS = 3;          // below this, use the fallback formula
const WINDOW_DAYS = 90;         // only reports of the last 90 days count
const PRICE_MIN = 100;          // FCFA
const PRICE_MAX = 10000;        // FCFA
const OUTLIER_LOW = 0.4;        // reject a report below 40% of the reference price
const OUTLIER_HIGH = 3.0;       // reject a report above 300% of the reference price
const RATE_LIMIT_MAX = 5;       // max reports per client per window
const RATE_LIMIT_WINDOW_HOURS = 1;

// NIGHT-FARE:START
const NIGHT_MULTIPLIER = 1.2;
// NIGHT-FARE:END

/** Straight-line (great-circle) distance in km between two GPS points. */
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $r = 6371.0088;
    $p1 = deg2rad($lat1);
    $p2 = deg2rad($lat2);
    $dp = deg2rad($lat2 - $lat1);
    $dl = deg2rad($lon2 - $lon1);
    $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
    return 2 * $r * asin(min(1.0, sqrt($a)));
}

/** Round to the nearest 50 FCFA. */
function round_to_50(float $value): int
{
    return (int)(round($value / 50) * 50);
}

/** Median of a list of numbers. */
function median(array $values): float
{
    $n = count($values);
    if ($n === 0) {
        throw new InvalidArgumentException('median() needs at least one value');
    }
    sort($values);
    $mid = intdiv($n, 2);
    return $n % 2 === 1 ? (float)$values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
}

/** Percentile (0..1) with linear interpolation. */
function percentile(array $values, float $p): float
{
    $n = count($values);
    if ($n === 0) {
        throw new InvalidArgumentException('percentile() needs at least one value');
    }
    sort($values);
    $pos = $p * ($n - 1);
    $lo = (int)floor($pos);
    $hi = (int)ceil($pos);
    return $values[$lo] + ($values[$hi] - $values[$lo]) * ($pos - $lo);
}

/**
 * Fallback formula (used when fewer than 3 reports exist):
 *  - shared seat ("place"): 300 FCFA + 50 FCFA per km beyond 3 km
 *  - private ride ("course"): 2000 FCFA + 250 FCFA per km
 *  - night: x 1.2
 */
function fallback_price(float $km, string $type, string $period): int
{
    $base = $type === 'place'
        ? 300 + 50 * max(0.0, $km - 3.0)
        : 2000 + 250 * $km;

    // NIGHT-FARE:START
    if ($period === 'night') {
        $base *= NIGHT_MULTIPLIER;
    }
    // NIGHT-FARE:END

    return round_to_50($base);
}
