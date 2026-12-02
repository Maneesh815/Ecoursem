<?php
declare(strict_types=1);

/* ---------- Database settings ----------
   Defaults match XAMPP (user root, empty password).
   GitHub Actions / Codespaces override them with environment variables. */
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'ecms_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

ini_set('display_errors', '0');
error_reporting(E_ALL);

session_name('ECMSSESSID');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function out(array $data, int $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $message, int $status = 400)
{
    out(['error' => $message], $status);
}

set_exception_handler(function (Throwable $e) {
    error_log('[ECMS] ' . $e->getMessage());
    fail('Server error. Please try again.', 500);
});

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME),
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('[ECMS] DB connect failed: ' . $e->getMessage());
            fail('Database connection failed. Start MySQL in XAMPP and import database.sql.', 500);
        }
    }
    return $pdo;
}

/* Only allow the given HTTP method; POSTs must carry the AJAX header (basic CSRF defence). */
function require_method(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        fail('Method not allowed.', 405);
    }
    if ($method === 'POST' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
        fail('Invalid request.', 400);
    }
}

function input(): array
{
    static $data = null;
    if ($data === null) {
        $raw  = file_get_contents('php://input');
        $json = json_decode($raw ?: '', true);
        $data = is_array($json) ? $json : $_POST;
    }
    return $data;
}

function str_field(string $key, int $max = 255): string
{
    $v = input()[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function int_field(string $key): int
{
    $v = input()[$key] ?? 0;
    return filter_var($v, FILTER_VALIDATE_INT) !== false ? (int)$v : 0;
}

function current_user(): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $st = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    if (!$u) {
        unset($_SESSION['uid']);
        return null;
    }
    $u['id'] = (int)$u['id'];
    return $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        fail('Please sign in first.', 401);
    }
    return $u;
}

function require_role(array $user, array $roles): void
{
    if (!in_array($user['role'], $roles, true)) {
        fail('You do not have permission to do that.', 403);
    }
}
