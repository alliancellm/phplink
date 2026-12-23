<?php
/** @var array|null $user */
/** @var string|null $error */
/** @var string|null $result */
?>
<main class="container container-narrow stack-lg">
  <section>
    <h1 class="page-title page-title-lg">
      Kısa bağlantılar oluşturun ve yönlendirmeleri izleyin
    </h1>
    <p class="page-subtitle">
      Harici API anahtarı veya framework gerektirmeden çalışan, SQLite ve MySQL destekli hafif PHP URL kısaltma ve tıklama analizi platformu.
    </p>
  </section>

  <section class="panel panel-pad stack-md" aria-labelledby="shorten-label">
    <form method="post" action="<?= e(app_url('/')) ?>" class="stack-md">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <div class="field">
        <label id="shorten-label" for="home-url-input" class="panel-label">Hedef URL</label>
        <div class="form-inline">
          <input
            id="home-url-input"
            type="url"
            name="url"
            required
            autocomplete="off"
            placeholder="https://example.com/uzun-baglanti"
            class="input mono"
          >
          <button type="submit" class="btn btn-primary">Bağlantıyı Kısalt</button>
        </div>
      </div>
    </form>

    <?php if ($error !== null): ?>
      <div role="alert" class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($result !== null): ?>
      <div role="status" class="result-box">
        <span class="text-success" style="font-size:0.75rem;font-weight:500;">Kısa bağlantı oluşturuldu</span>
        <div class="form-inline" style="align-items:center;">
          <a href="<?= e($result) ?>" target="_blank" rel="noopener noreferrer" class="result-url mono" id="short-result">
            <?= e($result) ?>
          </a>
          <button type="button" class="btn btn-sm btn-secondary" data-copy-target="short-result">
            Kopyala
          </button>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <section class="grid-2 divider-top" aria-label="Sistem özellikleri">
    <div>
      <h2 style="margin:0 0 0.35rem;font-size:0.875rem;font-weight:600;">Çift Veritabanı (SQLite &amp; MySQL)</h2>
      <p style="margin:0;font-size:0.875rem;" class="text-secondary">
        Yerelde sıfır kurulumla SQLite, paylaşımlı hostinglerde (InfinityFree vb.) PDO MySQL ile doğrudan çalışır.
      </p>
    </div>
    <div>
      <h2 style="margin:0 0 0.35rem;font-size:0.875rem;font-weight:600;">Yönlendirme Analitiği</h2>
      <p style="margin:0;font-size:0.875rem;" class="text-secondary">
        Her tıklamada işletim sistemi, tarayıcı, cihaz tipi ve ağ bilgisi kaydedilir;
        <?php if ($user !== null): ?>
          <a href="<?= e(app_url('/dashboard')) ?>" class="text-accent">Dashboard</a>
        <?php else: ?>
          <a href="<?= e(app_url('/register')) ?>" class="text-accent">hesap oluşturarak</a>
        <?php endif; ?>
        tüm metrikleri takip edebilirsiniz.
      </p>
    </div>
  </section>
</main>

<script>
document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var target = document.getElementById(btn.getAttribute('data-copy-target'));
    if (!target || !navigator.clipboard) return;
    navigator.clipboard.writeText(target.textContent.trim()).then(function () {
      var prev = btn.textContent;
      btn.textContent = 'Kopyalandı';
      setTimeout(function () { btn.textContent = prev; }, 2000);
    });
  });
});
</script>
