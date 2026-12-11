<?php
// Connects to the database and starts the session. Every page requires this file first.
// On your laptop it reads config/config.local.php. On Vercel it reads the Environment Variables.
$localConfig = __DIR__ . '/config.local.php';
$config = file_exists($localConfig) ? require $localConfig : [
    'host'     => getenv('DB_HOST'),
    'port'     => getenv('DB_PORT') ?: '5432',
    'name'     => getenv('DB_NAME') ?: 'postgres',
    'user'     => getenv('DB_USER'),
    'pass'     => getenv('DB_PASS'),
    'sslmode'  => 'require',
    'base_url' => getenv('BASE_URL') ?: '',
];

if (!defined('BASE_URL')) {
    define('BASE_URL', $config['base_url'] ?? '');
}

try {
    $dsn = "pgsql:host={$config['host']};port={$config['port']};"
         . "dbname={$config['name']};sslmode={$config['sslmode']}";
    $pdo = new PDO($dsn, $config['user'], $config['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => true, // works with Supabase's pooler
    ]);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Database connection failed. Please try again later.');
}

require_once __DIR__ . '/session.php';

// Turns a database error into a message we can show on the page.
// Messages we wrote with RAISE EXCEPTION (SQLSTATE P0001) are shown as they are.
// Anything else becomes a general message, and the details go to the error log.
function dbErrorMessage(PDOException $e): string
{
    $pattern = '/ERROR:\s+(.+?)(\n|\s+CONTEXT:|$)/s';
    if ($e->getCode() === 'P0001' && preg_match($pattern, $e->getMessage(), $m)) {
        return trim($m[1]);
    }
    error_log($e->getMessage());
    return 'Something went wrong. Please try again.';
}

// Shows a database time in Philippine time, e.g. "Dec 11, 2026 9:30 AM".
function formatManilaDate($value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    try {
        return (new DateTime((string) $value))->setTimezone(new DateTimeZone('Asia/Manila'))->format('M j, Y g:i A');
    } catch (Exception $e) {
        return (string) $value;
    }
}
