<?php
require_once __DIR__ . '/bootstrap.php';
require_admin();
$pageTitle = 'Dane gosci';
$visits = [];
if ($db instanceof mysqli) {
    $result = $db->query('SELECT id, user_agent, platform, language, timezone, screen_width, screen_height, latitude, longitude, location_consent, created_at FROM goscie ORDER BY id DESC LIMIT 500');
    while ($row = $result->fetch_assoc()) {
        $visits[] = $row;
    }
}
require __DIR__ . '/header.php';
?>
<h1 class="h2">Dane gosci</h1>
<p class="text-muted">Zapisywane sa podstawowe informacje techniczne. Wspolrzedne sa zbierane wylacznie po dobrowolnej zgodzie i zgodzie przegladarki.</p>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
  <thead><tr><th>Data</th><th>Przegladarka / urzadzenie</th><th>System</th><th>Jezyk / strefa</th><th>Ekran</th><th>Lokalizacja</th></tr></thead><tbody>
  <?php if (!$visits): ?><tr><td colspan="6" class="text-center text-muted py-4">Brak zapisanych wizyt.</td></tr><?php endif; ?>
  <?php foreach ($visits as $visit): ?><tr>
    <td><?= e($visit['created_at']) ?></td><td class="ua-cell"><?= e($visit['user_agent']) ?></td><td><?= e($visit['platform']) ?></td>
    <td><?= e($visit['language']) ?><br><small><?= e($visit['timezone']) ?></small></td>
    <td><?= e($visit['screen_width']) ?> × <?= e($visit['screen_height']) ?></td>
    <td><?php if ((int)$visit['location_consent'] === 1 && $visit['latitude'] !== null): ?><?= e($visit['latitude']) ?>, <?= e($visit['longitude']) ?><?php else: ?>Nie udostepniono<?php endif; ?></td>
  </tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php require __DIR__ . '/footer.php'; ?>
