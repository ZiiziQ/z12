<?php
require_once __DIR__ . '/bootstrap.php';
require_login();
$pageTitle = 'Wizualizacja SCADA';
$latest = null;
$history = [];
if ($db instanceof mysqli) {
    $latest = $db->query('SELECT * FROM pomiary ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: null;
    $res = $db->query('SELECT x1, x2, x3, x4, x5, datetime FROM pomiary ORDER BY id DESC LIMIT 30');
    while ($r = $res->fetch_assoc()) {
        $history[] = $r;
    }
}
$hasCustomPlan = is_file(__DIR__ . '/plan.png');
require __DIR__ . '/header.php';
?>
<style>
  .scada-viewport {
    position: relative;
    width: 100%;
    background: #ffffff;
    border: 2px solid #cbd5e1;
    border-radius: .65rem;
    overflow: hidden;
  }
  .scada-bg-img {
    display: block;
    width: 100%;
    max-width: 100%;
    height: auto;
  }
  .scada-zones-overlay {
    position: absolute;
    top: 37.5%;
    left: 26%;
    width: 46%;
    height: 29%;
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 3px;
    z-index: 2;
  }
  .rack-zone {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    align-items: center;
    padding: 0;
    border-radius: .35rem;
    transition: background-color .35s ease;
  }
  .zone-blue   { background: rgba(59, 130, 246, 0.34); }
  .zone-green  { background: rgba(34, 197, 94, 0.34); }
  .zone-clear  { background: transparent; }
  .zone-orange { background: rgba(249, 115, 22, 0.36); }
  .zone-red    { background: rgba(239, 68, 68, 0.38); }

  .zone-temp-badge {
    width: 100%;
    padding: 2px 2px;
    background: #111827;
    color: #ffffff;
    font-size: clamp(9px, 0.68vw, 12px);
    font-weight: 700;
    line-height: 1.25;
    text-align: center;
    border-radius: .3rem;
    white-space: nowrap;
    box-shadow: 0 2px 5px rgba(0, 0, 0, .28);
  }
  .zone-icon-box {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: clamp(24px, 2.5vw, 38px);
    height: clamp(20px, 2vw, 28px);
    margin-bottom: 3px;
    background: #1e293b;
    color: #cbd5e1;
    border-radius: .35rem;
    box-shadow: 0 2px 5px rgba(0, 0, 0, .3);
  }
  .zone-icon-box.state-on-cool { background: #1e293b; color: #38bdf8; }
  .zone-icon-box.state-alarm { background: #dc2626; color: #fde047; }
  .zone-icon-box.state-alarm-water { background: #dc2626; color: #7dd3fc; }
  .zone-icon-box.state-alarm-bell { background: #dc2626; color: #facc15; }

  .scada-svg-icon {
    width: 16px;
    height: 16px;
    flex-shrink: 0;
  }

  .dc-legend-pill {
    padding: .25rem .65rem;
    border-radius: .35rem;
    font-size: .8rem;
    font-weight: 600;
  }
  .dc-blue    { background: #60a5fa; color: #0f172a; }
  .dc-green   { background: #4ade80; color: #0f172a; }
  .dc-neutral { background: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1; }
  .dc-orange  { background: #fdba74; color: #0f172a; }
  .dc-red     { background: #fca5a5; color: #0f172a; }

  .sys-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: .3rem;
    height: 100%;
    padding: .85rem .5rem;
    background: #1e293b;
    color: #f8fafc;
    border: 1px solid #334155;
    border-radius: .65rem;
    text-align: center;
    transition: background-color .3s ease, border-color .3s ease;
  }
  .sys-card.is-active-cool {
    background: #1e293b;
    border-color: #38bdf8;
  }
  .sys-card.is-active-cool .sys-card-icon { color: #38bdf8; }
  .sys-card.is-alarm {
    background: #581c1c;
    border-color: #ef4444;
  }
  .sys-card.is-alarm .sys-card-icon { color: #facc15; }
  .sys-card-title { font-size: .85rem; font-weight: 700; }
  .sys-card-state { font-size: .75rem; color: #cbd5e1; }

  .boiler-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: .65rem 1rem;
    background: #1e293b;
    color: #f8fafc;
    border-radius: .5rem;
  }
  .boiler-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #64748b;
  }
  .boiler-bar.boiler-on .boiler-dot {
    background: #ef4444;
    box-shadow: 0 0 10px #ef4444;
  }

  .anim-spin-slow svg { animation: scadaSpin 3s linear infinite; }
  .anim-spin-fast svg { animation: scadaSpin 0.65s linear infinite; }
  .anim-pulse svg     { animation: scadaPulse 0.9s ease-in-out infinite; }
  .anim-ring svg      { animation: scadaRing 0.8s ease-in-out infinite; transform-origin: 50% 10%; }

  @keyframes scadaSpin { to { transform: rotate(360deg); } }
  @keyframes scadaPulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50%      { transform: scale(1.24); opacity: 0.78; }
  }
  @keyframes scadaRing {
    0%, 100% { transform: rotate(0deg); }
    20%      { transform: rotate(18deg); }
    40%      { transform: rotate(-16deg); }
    60%      { transform: rotate(12deg); }
    80%      { transform: rotate(-10deg); }
  }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <span class="eyebrow">DATA CENTER · MONITORING PROCESU</span>
    <h1 class="h2 mb-1">Wizualizacja SCADA</h1>
    <p class="text-muted mb-0">Rzut budynku z warstwami temperaturowymi szaf rackowych, animowanymi ikonami instalacji oraz wykresami Google Charts.</p>
  </div>
  <div class="d-flex align-items-center gap-3">
    <span class="small text-muted">Ostatni odczyt: <strong id="updated"><?= e($latest['datetime'] ?? 'brak danych') ?></strong></span>
    <a class="btn btn-primary btn-sm" href="dodaj_pomiar.php">Sterownik (Dodaj odczyt)</a>
  </div>
</div>

<div class="row g-4 align-items-start">

  <div class="col-xl-7">
    <div class="card shadow-sm">
      <div class="card-body p-2 p-md-3">
        <div class="scada-viewport" id="scadaViewport">
          <?php if ($hasCustomPlan): ?>
            <img src="plan.png?v=<?= filemtime(__DIR__ . '/plan.png') ?>" alt="Rzut Data Center" class="img-fluid scada-bg-img">
          <?php else: ?>
            <div class="p-5 text-center text-muted bg-light">
              Brak pliku <code>plan.png</code> w katalogu aplikacji. Wgraj swój rzut budynku pod nazwą <code>plan.png</code>.
            </div>
          <?php endif; ?>

          <div class="scada-zones-overlay">
            <?php
            $zoneIcons = [
                1 => ['id' => 'zoneIconVent', 'title' => 'Wentylacja'],
                2 => ['id' => 'zoneIconAc', 'title' => 'Klimatyzacja'],
                3 => ['id' => 'zoneIconFire', 'title' => 'Czujnik pożarowy'],
                4 => ['id' => 'zoneIconFlood', 'title' => 'Czujnik zalania'],
                5 => ['id' => 'zoneIconAlarm', 'title' => 'Alarm'],
            ];
            for ($i = 1; $i <= 5; $i++):
            ?>
              <div class="rack-zone" id="rackZone<?= $i ?>">
                <div class="zone-temp-badge">X<?= $i ?>: <span id="zoneTemp<?= $i ?>">--</span>°C</div>
                <div class="zone-icon-box" id="<?= $zoneIcons[$i]['id'] ?>" title="<?= e($zoneIcons[$i]['title']) ?>">
                  <?php if ($i === 1): ?>
                    <svg class="scada-svg-icon icon-fan" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                      <path d="M12 11a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm-1.5-2.6C9.1 5.9 10.5 3 13 3c2.2 0 3.5 2 2.4 4.1-.7 1.3-1.8 2.2-2.6 2.8.8.4 1.9 1.1 2.9 2.2 1.8 1.9.7 4.9-1.9 4.9-1.5 0-2.6-1-3.2-2.1-.6 1.2-1.7 2.4-3.3 2.4-2.5 0-3.7-2.9-1.9-4.8 1-1.1 2.2-1.8 3-2.2-.8-.7-1.9-1.6-2.4-2.9z"/>
                    </svg>
                  <?php elseif ($i === 2): ?>
                    <svg class="scada-svg-icon icon-snowflake" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                      <line x1="12" y1="2" x2="12" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/>
                      <line x1="4.9" y1="4.9" x2="19.1" y2="19.1"/><line x1="19.1" y1="4.9" x2="4.9" y2="19.1"/>
                      <polyline points="9 5 12 8 15 5"/><polyline points="9 19 12 16 15 19"/>
                      <polyline points="5 9 8 12 5 15"/><polyline points="19 9 16 12 19 15"/>
                    </svg>
                  <?php elseif ($i === 3): ?>
                    <svg class="scada-svg-icon icon-fire" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                      <path d="M13.5 2.5c.4 2.8-1.1 4.8-2.6 6.5-1.4 1.6-2.4 3-2.4 5a4.5 4.5 0 0 0 9 0c0-2.7-1.7-4.8-2.7-6.4-.4 1.3-1.3 2.1-2.1 2.4.6-2.1.9-4.7.8-7.5zM12 21a6.5 6.5 0 0 1-6.5-6.5c0-2.8 1.5-4.9 3.1-6.7C10.1 6.1 11.4 4.5 11.3 2c3.5 2.3 7.2 6.4 7.2 12.5A6.5 6.5 0 0 1 12 21z"/>
                    </svg>
                  <?php elseif ($i === 4): ?>
                    <svg class="scada-svg-icon icon-water" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                      <path d="M12 2.5C12 2.5 5.5 9.8 5.5 14.5a6.5 6.5 0 0 0 13 0C18.5 9.8 12 2.5 12 2.5zm-2.5 12a2.5 2.5 0 0 1 2.5-2.5v1.8a.7.7 0 0 0-.7.7H9.5z"/>
                    </svg>
                  <?php else: ?>
                    <svg class="scada-svg-icon icon-bell" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                      <path d="M12 2a2 2 0 0 0-2 2v.3A7 7 0 0 0 5 11v5l-2 2v1h18v-1l-2-2v-5a7 7 0 0 0-5-6.7V4a2 2 0 0 0-2-2zm-2.5 18a2.5 2.5 0 0 0 5 0h-5z"/>
                    </svg>
                  <?php endif; ?>
                </div>
              </div>
            <?php endfor; ?>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3">
          <span class="dc-legend-pill dc-blue">&lt; 30°C</span>
          <span class="dc-legend-pill dc-green">30–39,9°C</span>
          <span class="dc-legend-pill dc-neutral">40–49,9°C (brak warstwy)</span>
          <span class="dc-legend-pill dc-orange">50–59,9°C</span>
          <span class="dc-legend-pill dc-red">≥ 60°C</span>
        </div>

        <h2 class="h5 mt-4 mb-3">Instalacje i bezpieczeństwo</h2>
        <div class="row g-2 row-cols-2 row-cols-sm-3 row-cols-md-5">
          <div class="col">
            <div class="sys-card" id="cardVent">
              <div class="sys-card-icon" id="cardIconVent">
                <svg class="scada-svg-icon icon-fan" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 11a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm-1.5-2.6C9.1 5.9 10.5 3 13 3c2.2 0 3.5 2 2.4 4.1-.7 1.3-1.8 2.2-2.6 2.8.8.4 1.9 1.1 2.9 2.2 1.8 1.9.7 4.9-1.9 4.9-1.5 0-2.6-1-3.2-2.1-.6 1.2-1.7 2.4-3.3 2.4-2.5 0-3.7-2.9-1.9-4.8 1-1.1 2.2-1.8 3-2.2-.8-.7-1.9-1.6-2.4-2.9z"/></svg>
              </div>
              <div class="sys-card-title">Wentylacja</div>
              <div class="sys-card-state" id="cardStateVent">--</div>
            </div>
          </div>

          <div class="col">
            <div class="sys-card" id="cardAc">
              <div class="sys-card-icon" id="cardIconAc">
                <svg class="scada-svg-icon icon-snowflake" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="2" x2="12" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="4.9" y1="4.9" x2="19.1" y2="19.1"/><line x1="19.1" y1="4.9" x2="4.9" y2="19.1"/></svg>
              </div>
              <div class="sys-card-title">Klimatyzacja</div>
              <div class="sys-card-state" id="cardStateAc">--</div>
            </div>
          </div>

          <div class="col">
            <div class="sys-card" id="cardFire">
              <div class="sys-card-icon" id="cardIconFire">
                <svg class="scada-svg-icon icon-fire" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 2.5c.4 2.8-1.1 4.8-2.6 6.5-1.4 1.6-2.4 3-2.4 5a4.5 4.5 0 0 0 9 0c0-2.7-1.7-4.8-2.7-6.4-.4 1.3-1.3 2.1-2.1 2.4.6-2.1.9-4.7.8-7.5zM12 21a6.5 6.5 0 0 1-6.5-6.5c0-2.8 1.5-4.9 3.1-6.7C10.1 6.1 11.4 4.5 11.3 2c3.5 2.3 7.2 6.4 7.2 12.5A6.5 6.5 0 0 1 12 21z"/></svg>
              </div>
              <div class="sys-card-title">Pożar</div>
              <div class="sys-card-state" id="cardStateFire">--</div>
            </div>
          </div>

          <div class="col">
            <div class="sys-card" id="cardFlood">
              <div class="sys-card-icon" id="cardIconFlood">
                <svg class="scada-svg-icon icon-water" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.5C12 2.5 5.5 9.8 5.5 14.5a6.5 6.5 0 0 0 13 0C18.5 9.8 12 2.5 12 2.5z"/></svg>
              </div>
              <div class="sys-card-title">Zalanie</div>
              <div class="sys-card-state" id="cardStateFlood">--</div>
            </div>
          </div>

          <div class="col">
            <div class="sys-card" id="cardAlarm">
              <div class="sys-card-icon" id="cardIconAlarm">
                <svg class="scada-svg-icon icon-bell" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a2 2 0 0 0-2 2v.3A7 7 0 0 0 5 11v5l-2 2v1h18v-1l-2-2v-5a7 7 0 0 0-5-6.7V4a2 2 0 0 0-2-2zm-2.5 18a2.5 2.5 0 0 0 5 0h-5z"/></svg>
              </div>
              <div class="sys-card-title">Alarm</div>
              <div class="sys-card-state" id="cardStateAlarm">--</div>
            </div>
          </div>
        </div>

        <div class="boiler-bar mt-3" id="boilerBar">
          <div class="d-flex align-items-center gap-2">
            <span class="boiler-dot" id="boilerDot"></span>
            <strong>Kocioł ogrzewania</strong>
          </div>
          <span class="badge text-bg-secondary" id="boilerState">Brak danych</span>
        </div>
      </div>
    </div>
    <div id="apiError" class="alert alert-warning mt-3 d-none" role="status"></div>
  </div>

  <div class="col-xl-5">
    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h5 mb-1">Wskaźniki temperatur (Google Gauge)</h2>
        <p class="text-muted small mb-2">Bieżący odczyt pięciu stref serwerowni.</p>
        <div id="gaugeChart" class="d-flex justify-content-center" style="min-height:140px;"></div>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <h2 class="h5 mb-1">Wykres temperatur X1–X5 (Google Charts)</h2>
        <p class="text-muted small mb-2">Historia pomiarów wraz z ostatnim rekordem.</p>
        <div id="scadaLineChart" style="width:100%;min-height:310px;"></div>
      </div>
    </div>
  </div>
</div>

<script src="https://www.gstatic.com/charts/loader.js"></script>
<script>
let latestReading = <?= json_encode($latest, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
let historyReadings = <?= json_encode(array_reverse($history), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
let googleReady = false;

google.charts.load('current', {packages: ['gauge', 'corechart']});
google.charts.setOnLoadCallback(() => {
  googleReady = true;
  if (latestReading) applyReading(latestReading);
  drawLineHistory();
});

function zoneTempClass(temp) {
  if (temp < 30) return 'zone-blue';
  if (temp < 40) return 'zone-green';
  if (temp < 50) return 'zone-clear';
  if (temp < 60) return 'zone-orange';
  return 'zone-red';
}

function applyReading(r) {
  if (!r) return;
  latestReading = r;

  for (let i = 1; i <= 5; i++) {
    const t = Number(r['x' + i]);
    document.getElementById('zoneTemp' + i).textContent = t.toFixed(1);
    const zone = document.getElementById('rackZone' + i);
    zone.classList.remove('zone-blue', 'zone-green', 'zone-clear', 'zone-orange', 'zone-red');
    zone.classList.add(zoneTempClass(t));
  }

  const vent = Number(r.wentylacja || 0);
  const ventCard = document.getElementById('cardVent');
  const ventState = document.getElementById('cardStateVent');
  const ventIcons = [document.getElementById('zoneIconVent'), document.getElementById('cardIconVent')];
  ventCard.classList.toggle('is-active-cool', vent > 0);
  ventState.textContent = vent === 2 ? 'Szybka' : (vent === 1 ? 'Wolna (50%)' : 'Wyłączona');
  ventIcons.forEach(el => {
    el.classList.remove('anim-spin-slow', 'anim-spin-fast', 'state-on-cool');
    if (vent === 1) el.classList.add('anim-spin-slow', 'state-on-cool');
    if (vent === 2) el.classList.add('anim-spin-fast', 'state-on-cool');
  });

  const ac = Number(r.klimatyzacja || 0) === 1;
  document.getElementById('cardAc').classList.toggle('is-active-cool', ac);
  document.getElementById('cardStateAc').textContent = ac ? 'Włączona' : 'Wyłączona';
  [document.getElementById('zoneIconAc'), document.getElementById('cardIconAc')].forEach(el => {
    el.classList.toggle('state-on-cool', ac);
    el.classList.toggle('anim-spin-slow', ac);
  });

  const fire = Number(r.pozar || 0) === 1;
  document.getElementById('cardFire').classList.toggle('is-alarm', fire);
  document.getElementById('cardStateFire').textContent = fire ? 'Pożar' : 'Czuwanie';
  [document.getElementById('zoneIconFire'), document.getElementById('cardIconFire')].forEach(el => {
    el.classList.toggle('state-alarm', fire);
    el.classList.toggle('anim-pulse', fire);
  });

  const flood = Number(r.zalanie || 0) === 1;
  document.getElementById('cardFlood').classList.toggle('is-alarm', flood);
  document.getElementById('cardStateFlood').textContent = flood ? 'Zalanie' : 'Brak wycieku';
  [document.getElementById('zoneIconFlood'), document.getElementById('cardIconFlood')].forEach(el => {
    el.classList.toggle('state-alarm-water', flood);
    el.classList.toggle('anim-pulse', flood);
  });

  const alarm = Number(r.alarm || 0) === 1;
  document.getElementById('cardAlarm').classList.toggle('is-alarm', alarm);
  document.getElementById('cardStateAlarm').textContent = alarm ? 'Alarm' : 'Czuwanie';
  [document.getElementById('zoneIconAlarm'), document.getElementById('cardIconAlarm')].forEach(el => {
    el.classList.toggle('state-alarm-bell', alarm);
    el.classList.toggle('anim-ring', alarm);
  });

  const boiler = Number(r.kociol || 0) === 1;
  document.getElementById('boilerBar').classList.toggle('boiler-on', boiler);
  const boilerBadge = document.getElementById('boilerState');
  boilerBadge.textContent = boiler ? 'Włączony (grzanie)' : 'Czuwanie (wyłączony)';
  boilerBadge.className = 'badge ' + (boiler ? 'text-bg-danger' : 'text-bg-secondary');

  document.getElementById('updated').textContent = r.datetime;

  if (googleReady) {
    drawGauges(r);
  }
}

function drawGauges(r) {
  const data = google.visualization.arrayToDataTable([
    ['Label', 'Value'],
    ['X1', Number(r.x1)],
    ['X2', Number(r.x2)],
    ['X3', Number(r.x3)],
    ['X4', Number(r.x4)],
    ['X5', Number(r.x5)],
  ]);
  new google.visualization.Gauge(document.getElementById('gaugeChart')).draw(data, {
    width: '100%',
    height: 135,
    min: 0,
    max: 100,
    greenFrom: 20,
    greenTo: 40,
    yellowFrom: 40,
    yellowTo: 60,
    redFrom: 60,
    redTo: 100,
    minorTicks: 5
  });
}

function drawLineHistory() {
  if (!googleReady || !historyReadings.length) return;
  const data = new google.visualization.DataTable();
  data.addColumn('string', 'Czas');
  for (let i = 1; i <= 5; i++) data.addColumn('number', 'X' + i);
  historyReadings.forEach(row => {
    const label = String(row.datetime || '').slice(11, 19) || String(row.datetime);
    data.addRow([label, Number(row.x1), Number(row.x2), Number(row.x3), Number(row.x4), Number(row.x5)]);
  });
  new google.visualization.LineChart(document.getElementById('scadaLineChart')).draw(data, {
    height: 310,
    curveType: 'function',
    legend: {position: 'bottom'},
    vAxis: {title: 'Temperatura (°C)'},
    hAxis: {title: 'Godzina odczytu'},
    chartArea: {width: '82%', height: '68%'}
  });
}

async function refreshAll() {
  const errorBox = document.getElementById('apiError');
  try {
    const [latestRes, histRes] = await Promise.all([
      fetch('api_latest.php', {cache: 'no-store', headers: {'Accept': 'application/json'}}),
      fetch('api_pomiary.php', {cache: 'no-store', headers: {'Accept': 'application/json'}})
    ]);
    if (!latestRes.ok || !histRes.ok) throw new Error('Blad odpowiedzi serwera');
    const latestJson = await latestRes.json();
    const histJson = await histRes.json();
    if (latestJson.pomiar) applyReading(latestJson.pomiar);
    if (Array.isArray(histJson.pomiary)) {
      historyReadings = histJson.pomiary.slice(-30);
      drawLineHistory();
    }
    errorBox.classList.add('d-none');
  } catch (err) {
    errorBox.textContent = 'Nie udalo sie odswiezyc danych SCADA: ' + err.message;
    errorBox.classList.remove('d-none');
  }
}

if (latestReading) applyReading(latestReading);
window.setInterval(refreshAll, 5000);
window.addEventListener('resize', () => {
  if (googleReady) {
    if (latestReading) drawGauges(latestReading);
    drawLineHistory();
  }
});
</script>
<?php require __DIR__ . '/footer.php'; ?>