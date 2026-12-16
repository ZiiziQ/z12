<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function db(): mysqli
{
    static $connection = null;
    if ($connection instanceof mysqli) {
        return $connection;
    }

    $configFile = __DIR__ . '/config.php';
    if (!is_file($configFile)) {
        throw new LogicException('Brak pliku config.php. Skopiuj config.example.php i uzupelnij dane bazy.');
    }
    require $configFile;

    $host = getenv('PAS_DB_HOST') ?: ($DB_HOST ?? '');
    $name = getenv('PAS_DB_NAME') ?: ($DB_NAME ?? '');
    $username = getenv('PAS_DB_USER') ?: ($DB_USER ?? '');
    $password = getenv('PAS_DB_PASS') ?: ($DB_PASS ?? '');
    $port = (int)(getenv('PAS_DB_PORT') ?: ($DB_PORT ?? 3306));

    if ($host === '' || $name === '' || $username === '' || $port < 1 || $port > 65535) {
        throw new LogicException('Uzupelnij host, nazwe bazy, uzytkownika i port w pliku config.php.');
    }

    $connection = new mysqli($host, $username, $password, $name, $port);
    $connection->set_charset('utf8mb4');
    return $connection;
}
