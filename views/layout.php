<?php
/** @var string $title */
/** @var string $content */
/** @var array|null $user */
/** @var string $route */
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'phplink') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="<?= e(app_url('/assets/styles.css')) ?>?v=<?= (int) (@filemtime(__DIR__ . '/../assets/styles.css') ?: 1) ?>">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <a href="<?= e(app_url('/')) ?>" class="brand">
        <span class="brand-badge" aria-hidden="true">PL</span>
        <span>phplink</span>
      </a>

      <!-- Masaüstü Navigasyon -->
      <nav class="nav-desktop" aria-label="Ana navigasyon">
        <?php if ($user !== null): ?>
          <a href="<?= e(app_url('/dashboard')) ?>" class="nav-link <?= $route === 'dashboard' ? 'active' : '' ?>">
            Dashboard
          </a>

          <div class="profile-menu-wrap" id="profile-menu-wrap">
            <button
              type="button"
              id="profile-menu-btn"
              class="profile-trigger"
              aria-expanded="false"
              aria-haspopup="menu"
            >
              <span class="mono text-secondary"><?= e($user['email']) ?></span>
              <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <div id="profile-dropdown" class="profile-dropdown" role="menu">
              <div class="profile-dropdown-head">
                <p class="profile-dropdown-label">Oturum</p>
                <p class="profile-dropdown-email"><?= e($user['email']) ?></p>
              </div>
              <form method="post" action="<?= e(app_url('/logout')) ?>" style="margin:0;">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button type="submit" role="menuitem" class="profile-dropdown-item">
                  Oturumu Kapat
                </button>
              </form>
            </div>
          </div>
        <?php else: ?>
          <a href="<?= e(app_url('/login')) ?>" class="nav-link <?= $route === 'login' ? 'active' : '' ?>">
            Giriş Yap
          </a>
          <a href="<?= e(app_url('/register')) ?>" class="btn btn-sm btn-primary">
            Kayıt Ol
          </a>
        <?php endif; ?>
      </nav>

      <!-- Mobil Menü Butonu -->
      <button
        type="button"
        id="mobile-menu-btn"
        class="mobile-toggle"
        aria-label="Menüyü aç"
        aria-expanded="false"
      >
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
      </button>
    </div>

    <!-- Mobil Menü -->
    <div id="mobile-drawer" class="mobile-drawer">
      <nav aria-label="Mobil navigasyon" class="stack-md" style="gap:0.25rem;">
        <?php if ($user !== null): ?>
          <a href="<?= e(app_url('/dashboard')) ?>" class="mobile-nav-link">Dashboard</a>
          <div style="border-top:1px solid var(--border-subtle);margin-top:0.35rem;padding-top:0.5rem;">
            <p class="mono text-muted" style="margin:0 0 0.35rem;padding:0 0.75rem;font-size:0.75rem;overflow:hidden;text-overflow:ellipsis;">
              <?= e($user['email']) ?>
            </p>
            <form method="post" action="<?= e(app_url('/logout')) ?>" style="margin:0;">
              <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
              <button type="submit" class="profile-dropdown-item" style="font-size:0.875rem;border-radius:6px;">
                Oturumu Kapat
              </button>
            </form>
          </div>
        <?php else: ?>
          <a href="<?= e(app_url('/login')) ?>" class="mobile-nav-link">Giriş Yap</a>
          <a href="<?= e(app_url('/register')) ?>" class="btn btn-sm btn-primary" style="width:100%;margin-top:0.25rem;">
            Kayıt Ol
          </a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <?= $content ?>

  <script>
  (function () {
    var profileWrap = document.getElementById('profile-menu-wrap');
    var profileBtn = document.getElementById('profile-menu-btn');
    var profileDrop = document.getElementById('profile-dropdown');
    var mobileBtn = document.getElementById('mobile-menu-btn');
    var mobileDrawer = document.getElementById('mobile-drawer');

    if (profileBtn && profileDrop) {
      profileBtn.addEventListener('click', function () {
        var open = profileDrop.classList.toggle('open');
        profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    if (mobileBtn && mobileDrawer) {
      mobileBtn.addEventListener('click', function () {
        var open = mobileDrawer.classList.toggle('open');
        mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    document.addEventListener('mousedown', function (e) {
      if (profileWrap && profileDrop && !profileWrap.contains(e.target)) {
        profileDrop.classList.remove('open');
        if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        if (profileDrop) profileDrop.classList.remove('open');
        if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
        if (mobileDrawer) mobileDrawer.classList.remove('open');
        if (mobileBtn) mobileBtn.setAttribute('aria-expanded', 'false');
      }
    });
  })();
  </script>
</body>
</html>
