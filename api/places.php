<?php
declare(strict_types=1);

// GET /api/places : list of places for the origin / destination lists
require __DIR__ . '/bootstrap.php';
require_method('GET');

$rows = db()->query('SELECT id, name, neighbourhood, latitude, longitude FROM places ORDER BY name')->fetchAll();
$places = array_map(static fn(array $r): array => [
    'id' => (int)$r['id'],
    'name' => $r['name'],
    'neighbourhood' => $r['neighbourhood'],
    'latitude' => (float)$r['latitude'],
    'longitude' => (float)$r['longitude'],
], $rows);

json_response(200, ['places' => $places]);
