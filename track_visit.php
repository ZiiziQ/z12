<?php
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['blad' => 'Dozwolona jest tylko metoda POST.']);
    exit;
}
verify_csrf();
if (!$db instanceof mysqli) {
    http_response_code(503);
    echo json_encode(['blad' => 'Baza danych jest niedostepna.']);
    exit;
}
$text = static function (string $key, int $maxLength): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $maxLength, 'UTF-8') : '';
};
$consent = ($_POST['location_consent'] ?? '0') === '1' ? 1 : 0;
$latitude = $longitude = null;
if ($consent === 1) {
    $lat = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $lon = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($lat === false || $lon === false || $lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
        http_response_code(422);
        echo json_encode(['blad' => 'Nieprawidlowe wspolrzedne geograficzne.']);
        exit;
    }
    $latitude = $lat;
    $longitude = $lon;
}
$userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000);
$platform = $text('platform', 100);
$language = $text('language', 35);
$timezone = $text('timezone', 100);
$width = filter_var($_POST['screen_width'] ?? null, FILTER_VALIDATE_INT);
$height = filter_var($_POST['screen_height'] ?? null, FILTER_VALIDATE_INT);
$width = $width !== false ? max(0, min(20000, $width)) : null;
$height = $height !== false ? max(0, min(20000, $height)) : null;
$stmt = $db->prepare('INSERT INTO goscie (user_agent, platform, language, timezone, screen_width, screen_height, latitude, longitude, location_consent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->bind_param('ssssiiddi', $userAgent, $platform, $language, $timezone, $width, $height, $latitude, $longitude, $consent);
$stmt->execute();
http_response_code(201);
echo json_encode(['zapisano' => true]);
