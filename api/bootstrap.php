<?php
declare(strict_types=1);

/**
 * Shared bootstrap: .env loading, PDO connection, JSON helpers, error handling.
 * No secret is stored in the code: everything comes from environment variables / .env.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

class ApiException extends RuntimeException
{
    public int $status;

    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function load_env(string $file): void
{
    if (!is_readable($file)) {
        return;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

load_env(__DIR__ . '/../.env');
load_env(__DIR__ . '/../.env.local');

function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $url = env('DATABASE_URL');
    if ($url !== null) {
        $p = parse_url($url);
        if ($p === false || !isset($p['host'])) {
            throw new RuntimeException('Invalid DATABASE_URL');
        }
        $host = $p['host'];
        $port = (int)($p['port'] ?? 3306);
        $name = ltrim($p['path'] ?? '', '/');
        $user = urldecode($p['user'] ?? '');
        $pass = urldecode($p['pass'] ?? '');
    } else {
        $host = env('DB_HOST', 'localhost');
        $port = (int)env('DB_PORT', '3306');
        $name = env('DB_NAME', '');
        $user = env('DB_USER', '');
        $pass = env('DB_PASS', '');
    }

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    return $pdo;
}

function json_response(int $status, array $data): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(int $status, string $message): void
{
    json_response($status, ['error' => $message]);
}

function require_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        json_error(405, "Method not allowed. Use $method.");
    }
}

set_exception_handler(function (Throwable $e): void {
    if ($e instanceof ApiException) {
        json_error($e->status, $e->getMessage());
    }
    error_log('[taxip] ' . $e->getMessage());
    json_error(500, 'Internal server error. Please try again later.');
});
