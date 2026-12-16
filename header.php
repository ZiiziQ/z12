<?php
require_once __DIR__ . '/bootstrap.php';
$pageTitle = $pageTitle ?? 'SCADA · z12';

$loggedUser = function_exists('user') ? user() : ($_SESSION['user'] ?? []);
$userLogin = (string)($loggedUser['login'] ?? ($_SESSION['login'] ?? ''));
$userId = (int)($loggedUser['id'] ?? ($_SESSION['user_id'] ?? 0));
$userAvatar = (string)($loggedUser['avatar'] ?? ($_SESSION['avatar'] ?? ''));
$userIsAdmin = function_exists('is_admin')
    ? is_admin()
    : (($loggedUser['rola'] ?? ($_SESSION['rola'] ?? '')) === 'admin');

if (is_logged() && $userAvatar === '' && $db instanceof mysqli) {
    if ($userId > 0) {
        $stmtAv = $db->prepare('SELECT avatar FROM uzytkownicy WHERE id = ? LIMIT 1');
        $stmtAv->bind_param('i', $userId);
    } else {
        $stmtAv = $db->prepare('SELECT avatar FROM uzytkownicy WHERE login = ? LIMIT 1');
        $stmtAv->bind_param('s', $userLogin);
    }
    if (isset($stmtAv) && $stmtAv->execute()) {
        $avRow = $stmtAv->get_result()->fetch_assoc();
        $userAvatar = (string)($avRow['avatar'] ?? 'default.png');
        $_SESSION['avatar'] = $userAvatar;
        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['avatar'] = $userAvatar;
        }
    }
}

$avatarDiskPath = __DIR__ . '/avatars/' . basename($userAvatar);
$hasAvatarFile = ($userAvatar !== '' && is_file($avatarDiskPath));
$avatarWebUrl = $hasAvatarFile ? 'avatars/' . rawurlencode(basename($userAvatar)) : '';
$userInitial = strtoupper(mb_substr($userLogin !== '' ? $userLogin : 'U', 0, 1));
?>
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?> · SCADA z12</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css?v=<?= is_file(__DIR__ . '/style.css') ? filemtime(__DIR__ . '/style.css') : '1' ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
  <div class="container-fluid px-lg-5">
    <a class="navbar-brand fw-bold" href="index.php">SCADA · z12</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Przelacz nawigacje">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <?php if (is_logged()): ?>
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="index.php">Pulpit</a></li>
          <li class="nav-item"><a class="nav-link" href="scada.php">Wizualizacja SCADA</a></li>
          <li class="nav-item"><a class="nav-link" href="pomiary.php">Pomiary i wykres</a></li>
          <li class="nav-item"><a class="nav-link" href="dodaj_pomiar.php">Dodaj pomiar</a></li>
          <?php if ($userIsAdmin): ?>
            <li class="nav-item"><a class="nav-link" href="goscie.php">Dane gosci</a></li>
          <?php endif; ?>
        </ul>
        <div class="d-flex align-items-center gap-2">
          <?php if ($hasAvatarFile): ?>
            <img src="<?= e($avatarWebUrl) ?>" alt="Awatar <?= e($userLogin) ?>" class="nav-avatar">
          <?php else: ?>
            <span class="nav-avatar-fallback" title="<?= e($userLogin) ?>"><?= e($userInitial) ?></span>
          <?php endif; ?>
          <span class="text-white-50 small me-1"><?= e($userLogin) ?></span>
          <a class="btn btn-outline-light btn-sm" href="logout.php">Wyloguj</a>
        </div>
      <?php else: ?>
        <div class="ms-auto d-flex gap-2">
          <a class="btn btn-light btn-sm" href="login.php">Zaloguj</a>
          <a class="btn btn-outline-light btn-sm" href="register.php">Rejestracja</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container py-4">