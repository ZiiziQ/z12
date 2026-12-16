<?php
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!is_logged()) {
    http_response_code(401);
    echo json_encode(['blad' => 'Wymagane logowanie.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!$db instanceof mysqli) {
    http_response_code(503);
    echo json_encode(['blad' => 'Baza danych jest niedostepna.']);
    exit;
}
$row =$db->query('SELECT id, x1, x2, x3, x4, x5, wentylacja, klimatyzacja, pozar, zalanie, alarm, kociol, datetime FROM pomiary ORDER BY id DESC LIMIT 1')->fetch_assoc();
echo json_encode(['pomiar' => $row ?: null], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);