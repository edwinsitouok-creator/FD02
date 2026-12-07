<?php
declare(strict_types=1);

// Run with: php tests/pricing_test.php
require __DIR__ . '/../api/lib/pricing.php';

$failures = 0;
function check(string $label, bool $ok): void
{
    global $failures;
    echo ($ok ? '[ok]   ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$ok) {
        $failures++;
    }
}

check('round_to_50(324) = 300', round_to_50(324) === 300);
check('round_to_50(325) = 350', round_to_50(325) === 350);
check('median odd list', median([300, 300, 300, 350, 5000]) === 300.0);
check('median even list', median([300, 400]) === 350.0);
check('mean is distorted by an outlier (1250)', array_sum([300, 300, 300, 350, 5000]) / 5 === 1250.0);
check('percentile 25% of [100..500]', abs(percentile([100, 200, 300, 400, 500], 0.25) - 200.0) < 1e-9);
check('haversine 1 degree of longitude at equator ~ 111.19 km', abs(haversine_km(0, 0, 0, 1) - 111.195) < 0.05);
check('fallback place 2 km day = 300', fallback_price(2, 'place', 'day') === 300);
check('fallback place 5 km day = 400', fallback_price(5, 'place', 'day') === 400);
check('fallback course 10 km day = 4500', fallback_price(10, 'course', 'day') === 4500);

exit($failures === 0 ? 0 : 1);
