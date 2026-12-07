<?php
declare(strict_types=1);

// Night-fare feature tests. Run with: php tests/night_fare_test.php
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

check('fallback course 10 km night = 5400', fallback_price(10, 'course', 'night') === 5400);
check('fallback place 5 km night = 500 (480 rounded)', fallback_price(5, 'place', 'night') === 500);
check('fallback place 2 km night = 350 (360 rounded)', fallback_price(2, 'place', 'night') === 350);

exit($failures === 0 ? 0 : 1);
