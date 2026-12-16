<?php
require_once __DIR__ . '/bootstrap.php';
if (is_logged()) {
    header('Location: index.php', true, 303);
    exit;
}
$pageTitle = 'Logowanie';
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $db instanceof mysqli) {
    verify_csrf();
    $login = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['haslo'] ?? '');
    $stmt = $db->prepare('SELECT id, login, haslo, rola FROM uzytkownicy WHERE login = ? LIMIT 1');
    $stmt->bind_param('s', $login);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row && password_verify($password, $row['haslo'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$row['id'], 'login' => $row['login'], 'rola' => $row['rola']];
        header('Location: index.php', true, 303);
        exit;
    }
    $error = 'Nieprawidlowy login lub haslo.';
}
require __DIR__ . '/header.php';
?>
<div class="auth-card card shadow-sm mx-auto"><div class="card-body p-4 p-md-5">
  <h1 class="h3 mb-4">Logowanie</h1>
  <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <div class="mb-3"><label class="form-label" for="login">Login</label><input class="form-control" id="login" name="login" autocomplete="username" required></div>
    <div class="mb-3"><label class="form-label" for="haslo">Haslo</label><input class="form-control" id="haslo" name="haslo" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-primary w-100" <?= $db instanceof mysqli ? '' : 'disabled' ?>>Zaloguj</button>
  </form>
  <p class="mt-3 mb-0 text-muted">Nie masz konta? <a href="register.php">Zarejestruj sie</a>.</p>
</div></div>
<?php require __DIR__ . '/footer.php'; ?>
