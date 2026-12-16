<?php
require_once __DIR__ . '/bootstrap.php';
require_login();
$pageTitle = 'Pomiary';
$rows = [];
if ($db instanceof mysqli) {
    $result = $db->query('SELECT * FROM pomiary ORDER BY id DESC LIMIT 200');
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
}
require __DIR__ . '/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div><h1 class="h2 mb-1">Historia pomiarow</h1><p class="text-muted mb-0">Ostatnie 200 odczytow. Wykresy odswiezaja sie automatycznie co 10 sekund.</p></div>
  <a class="btn btn-primary" href="dodaj_pomiar.php">Dodaj pomiar</a>
</div>
<div class="row g-3 mb-4">
  <div class="col-xl-8"><div class="card shadow-sm h-100"><div class="card-body"><div id="chart" class="chart-area" aria-label="Wykres liniowy temperatur"></div></div></div></div>
  <div class="col-xl-4"><div class="card shadow-sm h-100"><div class="card-body"><div id="stateChart" class="chart-area" aria-label="Wykres kolumnowy stanow instalacji"></div></div></div></div>
</div>
<div id="chartError" class="alert alert-warning d-none" role="status"></div>
<div class="card shadow-sm"><div class="table-responsive">
  <table class="table table-hover align-middle mb-0">
    <thead>
      <tr>
        <th>Data i czas</th>
        <?php for ($i = 1; $i <= 5; $i++): ?><th>X<?= $i ?> °C</th><?php endfor; ?>
        <th>Instalacje i bezpieczenstwo</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Brak zapisanych pomiarow.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row):
        $vent = (int)($row['wentylacja'] ?? 0);
        $ventLabel = $vent === 2 ? 'Went. Szybka' : ($vent === 1 ? 'Went. Wolna' : 'Went. OFF');
    ?>
      <tr>
        <td><?= e($row['datetime']) ?></td>
        <?php for ($i = 1; $i <= 5; $i++): ?><td><?= e(number_format((float)$row['x' . $i], 1, ',', ' ')) ?></td><?php endfor; ?>
        <td class="d-flex flex-wrap gap-1">
          <span class="badge <?= $vent > 0 ? 'text-bg-primary' : 'text-bg-secondary' ?>"><?= e($ventLabel) ?></span>
          <span class="badge <?= (int)($row['klimatyzacja'] ?? 0) === 1 ? 'text-bg-info' : 'text-bg-secondary' ?>">Klima <?= (int)($row['klimatyzacja'] ?? 0) === 1 ? 'ON' : 'OFF' ?></span>
          <span class="badge <?= (int)($row['pozar'] ?? 0) === 1 ? 'text-bg-danger' : 'text-bg-success' ?>">Pożar <?= (int)($row['pozar'] ?? 0) === 1 ? 'ALARM' : 'OK' ?></span>
          <span class="badge <?= (int)($row['zalanie'] ?? 0) === 1 ? 'text-bg-danger' : 'text-bg-success' ?>">Zalanie <?= (int)($row['zalanie'] ?? 0) === 1 ? 'ALARM' : 'OK' ?></span>
          <span class="badge <?= (int)($row['alarm'] ?? 0) === 1 ? 'text-bg-danger' : 'text-bg-success' ?>">SSWIN <?= (int)($row['alarm'] ?? 0) === 1 ? 'ALARM' : 'OK' ?></span>
          <span class="badge <?= (int)($row['kociol'] ?? 0) === 1 ? 'text-bg-warning' : 'text-bg-secondary' ?>">Kocioł <?= (int)($row['kociol'] ?? 0) === 1 ? 'ON' : 'OFF' ?></span>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div>
<script src="https://www.gstatic.com/charts/loader.js"></script>
<script>
let chartData = <?= json_encode(array_reverse($rows), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
google.charts.load('current', {packages: ['corechart']});
google.charts.setOnLoadCallback(() => {
  drawChart();
  refreshChart();
  window.setInterval(refreshChart, 10000);
});
let chartsReady = false;
function drawChart() {
  chartsReady = true;
  const data = new google.visualization.DataTable();
  data.addColumn('string', 'Czas');
  for (let i = 1; i <= 5; i++) data.addColumn('number', 'X' + i);
  chartData.forEach(row => data.addRow([row.datetime, ...[1,2,3,4,5].map(i => Number(row['x' + i]))]));
  new google.visualization.LineChart(document.getElementById('chart')).draw(data, {
    title: 'Przebieg temperatur X1–X5 w czasie',
    height: 360,
    curveType: 'function',
    legend: {position: 'bottom'},
    vAxis: {title: 'Temperatura (°C)'},
    hAxis: {title: 'Data i godzina', slantedText: true},
    chartArea: {width: '85%', height: '66%'}
  });

  const states = new google.visualization.DataTable();
  states.addColumn('string', 'System');
  states.addColumn('number', 'Poziom');
  const latest = chartData[chartData.length - 1];
  states.addRow(['Wentylacja', latest ? Number(latest.wentylacja) : 0]);
  states.addRow(['Klima', latest ? Number(latest.klimatyzacja) : 0]);
  states.addRow(['Pożar', latest ? Number(latest.pozar) : 0]);
  states.addRow(['Zalanie', latest ? Number(latest.zalanie) : 0]);
  states.addRow(['Alarm', latest ? Number(latest.alarm) : 0]);
  states.addRow(['Kocioł', latest ? Number(latest.kociol) : 0]);
  new google.visualization.ColumnChart(document.getElementById('stateChart')).draw(states, {
    title: 'Aktualne stany instalacji',
    height: 360,
    legend: {position: 'none'},
    vAxis: {title: 'Stan (0–2)', ticks: [0, 1, 2], viewWindow: {min: 0, max: 2}},
    colors: ['#1457a6'],
    chartArea: {width: '78%', height: '66%'}
  });
}
async function refreshChart() {
  const errorBox = document.getElementById('chartError');
  try {
    const response = await fetch('api_pomiary.php', {cache: 'no-store', headers: {'Accept': 'application/json'}});
    if (!response.ok) throw new Error('Serwer zwrocil blad ' + response.status);
    const result = await response.json();
    chartData = result.pomiary;
    drawChart();
    errorBox.classList.add('d-none');
  } catch (error) {
    errorBox.textContent = 'Nie udalo sie odswiezyc wykresu: ' + error.message;
    errorBox.classList.remove('d-none');
  }
}
window.addEventListener('resize', () => { if (chartsReady) drawChart(); });
</script>
<?php require __DIR__ . '/footer.php'; ?>