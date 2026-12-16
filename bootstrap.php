<?php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/db.php';

$db = null;
$dbError = '';
try {
    $db = db();
} catch (LogicException $exception) {
    $dbError = $exception->getMessage();
} catch (mysqli_sql_exception $exception) {
    error_log('Blad polaczenia z baza z12: ' . $exception->getMessage());
    $dbError = 'Nie mozna polaczyc sie z baza. Sprawdz dane w config.php oraz czy baza zostala utworzona.';
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function is_logged(): bool
{
    return user() !== null;
}

function require_login(): void
{
    if (!is_logged()) {
        header('Location: login.php', true, 303);
        exit;
    }
}

function require_admin(): void
{
    require_login();
    if ((user()['rola'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Brak uprawnien administratora.');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Nieprawidlowy token formularza. Odswiez strone i sprobuj ponownie.');
    }
}
