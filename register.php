<?php
require_once __DIR__ . '/bootstrap.php';
if (is_logged()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Rejestracja';
$error = '';
$success = '';
$loginValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $loginValue = trim((string)($_POST['login'] ?? ''));
    $haslo = (string)($_POST['haslo'] ?? '');
    $haslo2 = (string)($_POST['haslo2'] ?? '');

    if (!($db instanceof mysqli)) {
        $error = 'Brak polaczenia z baza danych.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $loginValue)) {
        $error = 'Login musi miec od 3 do 50 znakow (litery, cyfry, . _ -).';
    } elseif (strlen($haslo) < 4) {
        $error = 'Haslo musi miec co najmniej 4 znaki.';
    } elseif ($haslo !== $haslo2) {
        $error = 'Hasla nie sa identyczne.';
    } else {
        $avatar = 'default.png';
        if (!empty($_FILES['foto']['tmp_name']) && is_uploaded_file($_FILES['foto']['tmp_name'])) {
            $ext = strtolower(pathinfo((string)($_FILES['foto']['name'] ?? ''), PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $error = 'Dozwolone formaty awatara to: JPG, PNG, GIF lub WEBP.';
            } else {
                $avatarsDir = __DIR__ . '/avatars';
                if (!is_dir($avatarsDir)) {
                    @mkdir($avatarsDir, 0755, true);
                }
                $avatar = 'user-' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $avatarsDir . '/' . $avatar)) {
                    @chmod($avatarsDir . '/' . $avatar, 0644);
                } else {
                    $avatar = 'default.png';
                }
            }
        }

        if ($error === '') {
            $hash = password_hash($haslo, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO uzytkownicy (login, haslo, rola, avatar) VALUES (?, ?, 'pracownik', ?)");
            $stmt->bind_param('sss', $loginValue, $hash, $avatar);
            try {
                $stmt->execute();
                $success = 'Konto zostalo utworzone. Mozesz sie teraz zalogowac.';
                $loginValue = '';
            } catch (mysqli_sql_exception $e) {
                $error = 'Taki login juz istnieje w bazie.';
            }
        }
    }
}

require __DIR__ . '/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-7 col-lg-5">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h3 mb-3">Rejestracja uzytkownika</h1>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
          <div class="alert alert-success"><?= e($success) ?> <a href="login.php" class="alert-link">Przejdz do logowania</a>.</div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label" for="login">Login</label>
            <input class="form-control" id="login" name="login" value="<?= e($loginValue) ?>" minlength="3" maxlength="50" required>
          </div>

          <div class="mb-3">
            <label class="form-label" for="pass">Haslo</label>
            <input class="form-control" type="password" id="pass" name="haslo" minlength="4" required>
          </div>

          <div class="mb-3">
            <label class="form-label" for="pass2">Powtorz haslo</label>
            <input class="form-control" type="password" id="pass2" name="haslo2" minlength="4" required>
            <div id="passwordMatchMsg" class="form-text mt-1"></div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="foto">Awatar uzytkownika (opcjonalnie)</label>
            <input class="form-control" type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/gif,image/webp">
            <div class="mt-2 d-none" id="avatarPreviewWrap">
              <img id="avatarPreview" src="" alt="Podglad awatara" class="rounded-circle border" style="width:64px;height:64px;object-fit:cover;">
            </div>
          </div>

          <button class="btn btn-primary w-100" id="submitBtn">Zarejestruj</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function checkPasswords() {
  const pass = document.getElementById('pass').value;
  const pass2 = document.getElementById('pass2').value;
  const msg = document.getElementById('passwordMatchMsg');
  const btn = document.getElementById('submitBtn');
  if (pass === '' && pass2 === '') { msg.textContent = ''; btn.disabled = false; return; }
  if (pass !== '' && pass2 === '') { msg.textContent = 'Wpisz haslo ponownie.'; msg.className = 'form-text text-muted'; btn.disabled = true; return; }
  if (pass === pass2) { msg.textContent = 'Hasla sa identyczne'; msg.className = 'form-text text-success fw-bold'; btn.disabled = false; }
  else { msg.textContent = 'Hasla sie nie zgadzaja'; msg.className = 'form-text text-danger fw-bold'; btn.disabled = true; }
}
document.getElementById('pass').addEventListener('input', checkPasswords);
document.getElementById('pass2').addEventListener('input', checkPasswords);

document.getElementById('foto').addEventListener('change', function () {
  const file = this.files && this.files[0];
  const wrap = document.getElementById('avatarPreviewWrap');
  const img = document.getElementById('avatarPreview');
  if (!file) { wrap.classList.add('d-none'); return; }
  img.src = URL.createObjectURL(file);
  wrap.classList.remove('d-none');
});
</script>
<?php require __DIR__ . '/footer.php'; ?>