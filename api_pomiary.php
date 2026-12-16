<?php
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!is_logged()) {
    http_response_code(401);
    echo json_encode(['blad' => 'Wymagane logowanie.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!$db instanceof mysqli) { http_response_code(503); echo json_encode(['blad' => 'Baza danych jest niedostepna.']); exit; }$result = $db->query('SELECT x1, x2, x3, x4, x5, wentylacja, klimatyzacja, pozar, zalanie, alarm, kociol, datetime FROM pomiary ORDER BY id DESC LIMIT 200');$readings = [];
while ($row =$result->fetch_assoc()) {
    $readings[] =$row;
}
echo json_encode(['pomiary' => array_reverse($readings)], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);