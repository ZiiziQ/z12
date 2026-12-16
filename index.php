<?php
require_once __DIR__ . '/bootstrap.php';
require_login();
$pageTitle = 'Pulpit';
$latest = null;
$count = 0;
if ($db instanceof mysqli) {
    $latest = $db->query('SELECT * FROM pomiary ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: null;
    $count = (int)$db->query('SELECT COUNT(*) AS liczba FROM pomiary')->fetch_assoc()['liczba'];
}
require __DIR__ . '/header.php';
?>
<section class="hero-panel p-4 p-lg-5 mb-4">
  <div class="row align-items-center g-4">
    <div class="col-lg-7">
      <span class="eyebrow">MONITORING PROCESU</span>
      <h1 class="display-5 fw-bold mt-2">Panel SCADA</h1>
      <p class="lead text-secondary">Rejestruj temperatury, obserwuj stany czujnikow i analizuj zmiany na wykresie w czasie.</p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary btn-lg" href="scada.php">Otworz wizualizacje</a>
        <a class="btn btn-outline-primary btn-lg" href="pomiary.php">Historia pomiarow</a>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h2 class="h5">Ostatni odczyt</h2>
          <?php if ($latest): ?>
            <p class="display-6 fw-semibold mb-1"><?= e($latest['datetime']) ?></p>
            <p class="text-muted mb-0"><?= e($count) ?> zarejestrowanych pomiarow</p>
          <?php else: ?>
            <p class="text-muted mb-0">Brak pomiarow. Zaloguj sie i dodaj pierwszy odczyt.</p>
          <?php endif; ?>
          <?php if (!is_logged()): ?><a class="btn btn-sm btn-primary mt-3" href="login.php">Zaloguj sie, aby dodac pomiar</a><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<div class="row g-3">
  <div class="col-md-4"><a class="feature-card" href="scada.php"><span class="feature-icon">◉</span><strong>Wizualizacja SCADA</strong><span>Podglad pomieszczen i stanow pieciu czujnikow.</span></a></div>
  <div class="col-md-4"><a class="feature-card" href="pomiary.php"><span class="feature-icon">⌁</span><strong>Historia i wykres</strong><span>Tabela odczytow oraz wykres pieciu temperatur.</span></a></div>
  <div class="col-md-4"><div class="feature-card"><span class="feature-icon">↻</span><strong>Aktualizacja na zywo</strong><span>Wizualizacja pobiera najnowszy stan z serwera przez AJAX.</span></div></div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
