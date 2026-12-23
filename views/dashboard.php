<?php
/** @var array $user */
/** @var string $origin */
/** @var array $links */
/** @var array $analytics */
/** @var array $clicksByLink */
/** @var array $metrics */
/** @var string $topDevice */
/** @var string $topBrowser */
/** @var string|null $error */
/** @var string|null $success */

$totalClicks = count($analytics);
$divisor = $totalClicks > 0 ? $totalClicks : 1;
$linksById = [];
foreach ($links as $l) {
    $linksById[(string) $l['id']] = $l;
}

$countrySeriesData = [];
foreach ($metrics['country'] as $code => $count) {
    $countrySeriesData[] = ['hc-key' => (string) $code, 'value' => (int) $count];
}
$maxCountryClicks = count($metrics['country']) > 0 ? max(1, (int) max($metrics['country'])) : 1;
?>
<main class="container stack-lg">
  <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:0.75rem;">
    <div>
      <nav class="breadcrumbs" aria-label="Sayfa yolu">
        <a href="<?= e(app_url('/')) ?>">Ana Sayfa</a>
        <span aria-hidden="true">/</span>
        <span class="text-secondary">Dashboard</span>
      </nav>
      <h1 class="page-title">Bağlantı ve Analitik Paneli</h1>
    </div>
    <a href="<?= e(app_url('/dashboard')) ?>" class="btn btn-sm btn-secondary">Verileri Yenile</a>
  </div>

  <!-- Özet Metrik Şeridi -->
  <section class="grid-4" aria-label="Özet metrikler">
    <div class="panel panel-pad-sm">
      <p class="kpi-label">Toplam Bağlantı</p>
      <p class="kpi-value mono tabular-nums"><?= count($links) ?></p>
    </div>
    <div class="panel panel-pad-sm">
      <p class="kpi-label">Toplam Tıklama</p>
      <p class="kpi-value mono tabular-nums"><?= $totalClicks ?></p>
    </div>
    <div class="panel panel-pad-sm">
      <p class="kpi-label">Baskın Cihaz</p>
      <p class="kpi-value kpi-value-text"><?= e($topDevice) ?></p>
    </div>
    <div class="panel panel-pad-sm">
      <p class="kpi-label">Baskın Tarayıcı</p>
      <p class="kpi-value kpi-value-text"><?= e($topBrowser) ?></p>
    </div>
  </section>

  <!-- Yeni Link Oluşturma Çubuğu -->
  <section class="panel panel-pad-sm stack-md" aria-labelledby="dash-create-label">
    <form method="post" action="<?= e(app_url('/dashboard')) ?>" class="field">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <label id="dash-create-label" for="dash-url-input" class="panel-label">Yeni Kısa Bağlantı</label>
      <div class="form-inline">
        <input
          id="dash-url-input"
          type="url"
          name="url"
          required
          autocomplete="off"
          placeholder="https://example.com/uzun-baglanti"
          class="input mono"
        >
        <button type="submit" class="btn btn-primary">Kısalt ve İzle</button>
      </div>
    </form>

    <?php if (!empty($error)): ?>
      <div role="alert" class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div role="status" class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>
  </section>

  <!-- Link Listesi -->
  <section class="panel" style="overflow:hidden;">
    <div class="panel-header">
      <h2 class="panel-label">Oluşturulan Bağlantılar</h2>
      <span class="mono tabular-nums text-muted" style="font-size:0.75rem;"><?= count($links) ?> kayıt</span>
    </div>

    <div class="link-list custom-scrollbar">
      <?php if (count($links) === 0): ?>
        <div class="empty-state">
          Henüz bağlantı oluşturmadınız. Yukarıdaki alandan ilk kısa bağlantınızı oluşturabilirsiniz.
        </div>
      <?php else: ?>
        <?php foreach ($links as $link): ?>
          <?php
            $linkId = (string) $link['id'];
            $shortCode = (string) $link['short_code'];
            $shortUrl = $origin . '/' . $shortCode;
            $clickCount = max((int) ($clicksByLink[$linkId] ?? 0), (int) ($link['clicks'] ?? 0));
          ?>
          <div class="link-row">
            <div class="link-main">
              <div style="display:flex;align-items:center;gap:0.625rem;">
                <a href="<?= e($shortUrl) ?>" target="_blank" rel="noopener noreferrer" class="link-code mono">
                  /<?= e($shortCode) ?>
                </a>
                <span class="mono tabular-nums text-muted" style="font-size:0.75rem;">
                  <?= $clickCount ?> tıklama
                </span>
              </div>
              <p class="link-url mono"><?= e((string) $link['original_url']) ?></p>
            </div>
            <div class="link-actions">
              <button type="button" class="btn btn-sm btn-secondary" data-copy-text="<?= e($shortUrl) ?>">
                Kopyala
              </button>
              <button
                type="button"
                class="btn btn-sm btn-danger-outline"
                data-delete-id="<?= e($linkId) ?>"
                data-delete-code="/<?= e($shortCode) ?>"
                data-delete-url="<?= e((string) $link['original_url']) ?>"
                aria-label="/<?= e($shortCode) ?> bağlantısını sil"
              >
                Sil
              </button>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>

  <!-- Coğrafi Trafik Yoğunluğu (Dünya Haritası) -->
  <section class="panel" style="overflow:hidden;">
    <div class="panel-header">
      <h2 class="panel-label">Coğrafi Trafik Yoğunluğu</h2>
      <span class="mono tabular-nums text-muted" style="font-size:0.75rem;">
        <?= count($metrics['country']) ?> ülke
      </span>
    </div>
    <div class="panel-pad-sm">
      <div id="geo-world-map" class="map-container">
        <div class="map-fallback">Harita yükleniyor...</div>
      </div>
    </div>
  </section>

  <!-- Cihaz, Tarayıcı ve İşletim Sistemi Dağılımları -->
  <section class="grid-3" aria-label="Analitik dağılımlar">
    <div class="panel panel-pad-sm stack-md">
      <h3 class="panel-label">Cihaz Tipleri</h3>
      <?php if (count($metrics['device']) === 0): ?>
        <p class="mono text-muted" style="margin:0;font-size:0.75rem;">Veri yok</p>
      <?php else: ?>
        <div class="stack-md" style="gap:0.625rem;">
          <?php foreach ($metrics['device'] as $label => $count): ?>
            <?php $pct = (int) round(($count / $divisor) * 100); ?>
            <div class="metric-item">
              <div class="metric-head mono tabular-nums">
                <span><?= e((string) $label) ?></span>
                <span class="text-muted"><?= $count ?> (<?= $pct ?>%)</span>
              </div>
              <div class="metric-bar"><div class="metric-fill" style="width:<?= $pct ?>%;"></div></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel panel-pad-sm stack-md">
      <h3 class="panel-label">Tarayıcılar</h3>
      <?php if (count($metrics['browser']) === 0): ?>
        <p class="mono text-muted" style="margin:0;font-size:0.75rem;">Veri yok</p>
      <?php else: ?>
        <div class="stack-md custom-scrollbar" style="gap:0.625rem;max-height:12.5rem;overflow-y:auto;padding-right:0.25rem;">
          <?php foreach ($metrics['browser'] as $label => $count): ?>
            <?php $pct = (int) round(($count / $divisor) * 100); ?>
            <div class="metric-item">
              <div class="metric-head mono tabular-nums">
                <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e((string) $label) ?></span>
                <span class="text-muted"><?= $count ?></span>
              </div>
              <div class="metric-bar"><div class="metric-fill" style="width:<?= $pct ?>%;"></div></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="panel panel-pad-sm stack-md">
      <h3 class="panel-label">İşletim Sistemleri</h3>
      <?php if (count($metrics['os']) === 0): ?>
        <p class="mono text-muted" style="margin:0;font-size:0.75rem;">Veri yok</p>
      <?php else: ?>
        <div class="stack-md custom-scrollbar" style="gap:0.625rem;max-height:12.5rem;overflow-y:auto;padding-right:0.25rem;">
          <?php foreach ($metrics['os'] as $label => $count): ?>
            <?php $pct = (int) round(($count / $divisor) * 100); ?>
            <div class="metric-item">
              <div class="metric-head mono tabular-nums">
                <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e((string) $label) ?></span>
                <span class="text-muted"><?= $count ?></span>
              </div>
              <div class="metric-bar"><div class="metric-fill" style="width:<?= $pct ?>%;"></div></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Son Bağlantı Kayıtları -->
  <section class="panel" style="overflow:hidden;">
    <div class="panel-header">
      <h2 class="panel-label">Son Bağlantı Kayıtları</h2>
      <span class="mono tabular-nums text-muted" style="font-size:0.75rem;">
        Son <?= min(count($analytics), 15) ?> kayıt
      </span>
    </div>
    <div class="table-wrap">
      <table class="mono tabular-nums">
        <thead>
          <tr>
            <th>Kısa Kod</th>
            <th>İstemci IP</th>
            <th>Konum</th>
            <th>Ağ Sağlayıcı</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($analytics) === 0): ?>
            <tr>
              <td colspan="4" class="empty-state" style="font-family:var(--font-sans);">
                Henüz gelen trafik kaydı bulunmuyor.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach (array_slice($analytics, 0, 15) as $log): ?>
              <?php $parent = $linksById[(string) $log['link_id']] ?? null; ?>
              <tr>
                <td class="text-accent">/<?= e((string) ($parent['short_code'] ?? '---')) ?></td>
                <td class="text-secondary"><?= e((string) ($log['ip'] ?? '—')) ?></td>
                <td>
                  <span><?= e((string) ($log['country'] ?? '—')) ?></span>
                  <span class="text-muted" style="margin-left:0.5rem;"><?= e((string) ($log['city'] ?? '')) ?></span>
                </td>
                <td class="text-secondary"><?= e((string) ($log['isp'] ?? '—')) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<!-- Silme Onay Diyaloğu -->
<div id="delete-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title">
  <div class="modal-card">
    <div>
      <h3 id="delete-modal-title" style="margin:0;font-size:1rem;font-weight:600;">Bağlantıyı Sil</h3>
      <p class="text-secondary" style="margin:0.25rem 0 0;font-size:0.75rem;">
        Bu işlem geri alınamaz ve bağlantıya ait analitik kayıtları da siler.
      </p>
    </div>

    <div style="border:1px solid var(--border-subtle);background:var(--bg-elevated);border-radius:6px;padding:0.75rem;">
      <p id="delete-modal-code" class="mono text-accent" style="margin:0;font-size:0.75rem;"></p>
      <p id="delete-modal-url" class="mono text-secondary" style="margin:0.25rem 0 0;font-size:0.75rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></p>
    </div>

    <form method="post" action="<?= e(app_url('/dashboard')) ?>" class="modal-actions">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="link_id" id="delete-modal-id" value="">
      <button type="button" id="delete-modal-cancel" class="btn btn-sm btn-secondary">İptal</button>
      <button type="submit" class="btn btn-sm btn-danger">Sil</button>
    </form>
  </div>
</div>

<script src="https://code.highcharts.com/maps/highmaps.js"></script>
<script>
(function () {
  var mapEl = document.getElementById('geo-world-map');
  var countryData = <?= json_encode($countrySeriesData, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var maxVal = <?= (int) $maxCountryClicks ?>;
  var topoUrl = <?= json_encode(app_url('/assets/world.topo.json'), JSON_HEX_TAG | JSON_HEX_AMP) ?>;

  if (!mapEl || typeof Highcharts === 'undefined') {
    if (mapEl) mapEl.innerHTML = '<div class="map-fallback">Harita kütüphanesi yüklenemedi.</div>';
    return;
  }

  fetch(topoUrl)
    .then(function (res) { return res.json(); })
    .then(function (topology) {
      Highcharts.setOptions({ accessibility: { enabled: false } });
      Highcharts.mapChart('geo-world-map', {
        chart: {
          map: topology,
          backgroundColor: 'transparent',
          height: 320
        },
        title: { text: null },
        mapNavigation: { enabled: false },
        colorAxis: {
          min: 0,
          max: maxVal,
          stops: [
            [0, '#161a20'],
            [0.35, '#1e3a8a'],
            [0.7, '#2563eb'],
            [1, '#60a5fa']
          ],
          labels: {
            style: { color: '#9ba3ae', fontSize: '11px' }
          }
        },
        tooltip: {
          backgroundColor: '#111418',
          borderColor: '#303742',
          borderRadius: 6,
          style: {
            color: '#f0f3f6',
            fontSize: '12px',
            fontWeight: '500'
          },
          formatter: function () {
            var count = this.point.value ?? 0;
            return this.point.name + ': ' + count + ' tıklama';
          }
        },
        series: [{
          type: 'map',
          joinBy: ['hc-key', 'hc-key'],
          data: countryData,
          name: 'Tıklama',
          states: {
            hover: {
              color: '#60a5fa',
              borderColor: '#93c5fd'
            }
          },
          borderColor: '#22272f',
          borderWidth: 0.5,
          nullColor: '#161a20'
        }],
        credits: { enabled: false }
      });
    })
    .catch(function () {
      mapEl.innerHTML = '<div class="map-fallback">Harita verisi yüklenemedi.</div>';
    });
})();

document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var text = btn.getAttribute('data-copy-text');
    if (!text || !navigator.clipboard) return;
    navigator.clipboard.writeText(text).then(function () {
      var prev = btn.textContent;
      btn.textContent = 'Kopyalandı';
      btn.classList.add('btn-copied');
      setTimeout(function () {
        btn.textContent = prev;
        btn.classList.remove('btn-copied');
      }, 2000);
    });
  });
});

(function () {
  var modal = document.getElementById('delete-modal');
  var idInput = document.getElementById('delete-modal-id');
  var codeEl = document.getElementById('delete-modal-code');
  var urlEl = document.getElementById('delete-modal-url');
  var cancelBtn = document.getElementById('delete-modal-cancel');

  function closeModal() {
    modal.classList.remove('open');
    idInput.value = '';
  }

  document.querySelectorAll('[data-delete-id]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      idInput.value = btn.getAttribute('data-delete-id');
      codeEl.textContent = btn.getAttribute('data-delete-code');
      urlEl.textContent = btn.getAttribute('data-delete-url');
      modal.classList.add('open');
    });
  });

  cancelBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', function (e) {
    if (e.target === modal) closeModal();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
  });
})();
</script>
