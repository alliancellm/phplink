<?php
/** @var string|null $error */
/** @var string|null $notice */
/** @var string $emailValue */
?>
<main class="container container-auth">
  <nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(app_url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span class="text-secondary">Giriş Yap</span>
  </nav>

  <section class="panel panel-pad stack-md">
    <div>
      <h1 class="page-title" style="font-size:1.25rem;">Giriş Yap</h1>
      <p class="text-secondary" style="margin:0.25rem 0 0;font-size:0.875rem;">
        Bağlantılarınızı ve analitik verilerinizi yönetin.
      </p>
    </div>

    <?php if (!empty($notice)): ?>
      <div role="status" class="alert alert-success"><?= e($notice) ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <div role="alert" class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('/login')) ?>" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

      <div class="field">
        <label for="login-email" class="field-label">E-posta</label>
        <input
          id="login-email"
          type="email"
          name="email"
          required
          autocomplete="email"
          value="<?= e($emailValue) ?>"
          class="input"
        >
      </div>

      <div class="field">
        <label for="login-password" class="field-label">Şifre</label>
        <input
          id="login-password"
          type="password"
          name="password"
          required
          autocomplete="current-password"
          class="input"
        >
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Oturum Aç</button>
    </form>

    <p style="margin:0;padding-top:0.75rem;border-top:1px solid var(--border-subtle);text-align:center;font-size:0.75rem;" class="text-secondary">
      Hesabınız yok mu?
      <a href="<?= e(app_url('/register')) ?>" class="text-accent">Kayıt Olun</a>
    </p>
  </section>
</main>
