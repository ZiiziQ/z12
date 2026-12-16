<?php
require_once __DIR__ . '/bootstrap.php';
require_login();
$pageTitle = 'Dodaj pomiar';
$error = '';
$success = '';

$temperatures = ['22.0', '33.0', '44.0', '55.0', '66.0'];
$systems = [
    'wentylacja' => '2',
    'klimatyzacja' => '1',
    'pozar' => '0',
    'zalanie' => '0',
    'alarm' => '0',
    'kociol' => '1',
];

if ($db instanceof mysqli) {
    $latest = $db->query('SELECT * FROM pomiary ORDER BY id DESC LIMIT 1')->fetch_assoc();
    if ($latest) {
        for ($i = 1; $i <= 5; $i++) {
            $temperatures[$i - 1] = (string)$latest['x' . $i];
        }
        foreach (array_keys($systems) as $key) {
            if (isset($latest[$key])) {
                $systems[$key] = (string)$latest[$key];
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db instanceof mysqli) {
    verify_csrf();
    $temperatureValues = [];
    $temperatures = [];
    $valid = true;

    for ($i = 1; $i <= 5; $i++) {
        $submitted = $_POST['x' . $i] ?? '';
        $raw = is_string($submitted) ? str_replace(',', '.', trim($submitted)) : '';
        $temperatures[] = $raw;
        if ($raw === '' || !is_numeric($raw) || (float)$raw < -50 || (float)$raw > 100) {
            $valid = false;
            $temperatureValues[] = 0.0;
        } else {
            $temperatureValues[] = (float)$raw;
        }
    }

    $allowed = [
        'wentylacja' => ['0', '1', '2'],
        'klimatyzacja' => ['0', '1'],
        'pozar' => ['0', '1'],
        'zalanie' => ['0', '1'],
        'alarm' => ['0', '1'],
        'kociol' => ['0', '1'],
    ];
    $systemValues = [];
    foreach ($allowed as $key => $options) {
        $val = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        $systems[$key] = $val;
        if (!in_array($val, $options, true)) {
            $valid = false;
            $systemValues[$key] = 0;
        } else {
            $systemValues[$key] = (int)$val;
        }
    }

    if (!$valid) {
        $error = 'Wprowadz piec temperatur z zakresu od -50 do 100°C oraz poprawne stany instalacji.';
    } else {
        $stmt = $db->prepare('INSERT INTO pomiary (x1, x2, x3, x4, x5, wentylacja, klimatyzacja, pozar, zalanie, alarm, kociol) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param(
            'dddddiiiiii',
            $temperatureValues[0],
            $temperatureValues[1],
            $temperatureValues[2],
            $temperatureValues[3],
            $temperatureValues[4],
            $systemValues['wentylacja'],
            $systemValues['klimatyzacja'],
            $systemValues['pozar'],
            $systemValues['zalanie'],
            $systemValues['alarm'],
            $systemValues['kociol']
        );
        $stmt->execute();
        $success = 'Pomiar zostal zapisany i zaktualizowany na wizualizacji SCADA.';
    }
}
require __DIR__ . '/header.php';
?>
<div class="row justify-content-center"><div class="col-xl-9">
  <div class="card shadow-sm"><div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
      <h1 class="h3 mb-0">Symulator sterownika · Dodaj odczyt</h1>
      <a class="btn btn-outline-primary btn-sm" href="scada.php">Podglad SCADA</a>
    </div>
    <p class="text-muted">Temperatury szaf serwerowych X1–X5 (-50°C do 100°C) oraz stany instalacji Data Center.</p>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?= e($success) ?> <a href="scada.php" class="alert-link">Zobacz na wizualizacji</a>.</div><?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <h2 class="h6 text-uppercase text-primary fw-bold mt-3 mb-3">1. Czujniki temperatury szaf rackowych (X1–X5)</h2>
      <div class="row g-3">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <div class="col-sm-6 col-md-4">
            <label class="form-label" for="x<?= $i ?>">Strefa X<?= $i ?> (°C)</label>
            <input class="form-control" type="number" step="0.1" min="-50" max="100" id="x<?= $i ?>" name="x<?= $i ?>" value="<?= e($temperatures[$i - 1]) ?>" required>
          </div>
        <?php endfor; ?>
      </div>

      <h2 class="h6 text-uppercase text-primary fw-bold mt-4 mb-3">2. Instalacje i systemy bezpieczenstwa</h2>
      <div class="row g-3">
        <div class="col-sm-6 col-md-4">
          <label class="form-label" for="wentylacja">Wentylacja</label>
          <select class="form-select" id="wentylacja" name="wentylacja">
            <option value="0" <?= $systems['wentylacja'] === '0' ? 'selected' : '' ?>>Wyłączona (0)</option>
            <option value="1" <?= $systems['wentylacja'] === '1' ? 'selected' : '' ?>>Włączona – stopień 1 / Wolna (1)</option>
            <option value="2" <?= $systems['wentylacja'] === '2' ? 'selected' : '' ?>>Włączona – stopień 2 / Szybka (2)</option>
          </select>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label" for="klimatyzacja">Klimatyzacja</label>
          <select class="form-select" id="klimatyzacja" name="klimatyzacja">
            <option value="0" <?= $systems['klimatyzacja'] === '0' ? 'selected' : '' ?>>Wyłączona (0)</option>
            <option value="1" <?= $systems['klimatyzacja'] === '1' ? 'selected' : '' ?>>Włączona (1)</option>
          </select>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label" for="pozar">Czujnik pożarowy (p.poż.)</label>
          <select class="form-select" id="pozar" name="pozar">
            <option value="0" <?= $systems['pozar'] === '0' ? 'selected' : '' ?>>Nie – czuwanie (0)</option>
            <option value="1" <?= $systems['pozar'] === '1' ? 'selected' : '' ?>>Tak – wykryty pożar (1)</option>
          </select>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label" for="zalanie">Czujnik zalania</label>
          <select class="form-select" id="zalanie" name="zalanie">
            <option value="0" <?= $systems['zalanie'] === '0' ? 'selected' : '' ?>>Nie – brak wycieku (0)</option>
            <option value="1" <?= $systems['zalanie'] === '1' ? 'selected' : '' ?>>Tak – wykryte zalanie (1)</option>
          </select>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label" for="alarm">Alarm włamaniowy (SSWIN)</label>
          <select class="form-select" id="alarm" name="alarm">
            <option value="0" <?= $systems['alarm'] === '0' ? 'selected' : '' ?>>Nie – czuwanie (0)</option>
            <option value="1" <?= $systems['alarm'] === '1' ? 'selected' : '' ?>>Tak – naruszenie / alarm (1)</option>
          </select>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label" for="kociol">Kocioł ogrzewania</label>
          <select class="form-select" id="kociol" name="kociol">
            <option value="0" <?= $systems['kociol'] === '0' ? 'selected' : '' ?>>Wyłączony / czuwanie (0)</option>
            <option value="1" <?= $systems['kociol'] === '1' ? 'selected' : '' ?>>Włączony – grzanie (1)</option>
          </select>
        </div>
      </div>

      <button class="btn btn-primary mt-4 px-4" <?= $db instanceof mysqli ? '' : 'disabled' ?>>Zapisz pomiar</button>
    </form>
  </div></div>
</div></div>
<?php require __DIR__ . '/footer.php'; ?>