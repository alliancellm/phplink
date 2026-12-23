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
  <link rel="stylesheet" href="<?= e(app_url('/assets/styles.css')) ?>">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <a href="<?= e(app_url('/')) ?>" class="brand">
        <span class="brand-badge" aria-hidden="true">PL</span>
        <span>phplink</span>
      </a>

      <nav class="nav" aria-label="Ana navigasyon">
        <?php if ($user !== null): ?>
          <a href="<?= e(app_url('/dashboard')) ?>" class="nav-link <?= $route === 'dashboard' ? 'active' : '' ?>">
            Dashboard
          </a>
          <span class="nav-user"><?= e($user['email']) ?></span>
          <form method="post" action="<?= e(app_url('/logout')) ?>" style="margin:0;">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="btn btn-sm btn-danger-outline">Çıkış</button>
          </form>
        <?php else: ?>
          <a href="<?= e(app_url('/login')) ?>" class="nav-link <?= $route === 'login' ? 'active' : '' ?>">
            Giriş Yap
          </a>
          <a href="<?= e(app_url('/register')) ?>" class="btn btn-sm btn-primary">
            Kayıt Ol
          </a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <?= $content ?>
</body>
</html>
