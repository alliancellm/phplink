<?php
/** @var string|null $error */
/** @var string $emailValue */
?>
<main class="container container-auth">
  <nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(app_url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span class="text-secondary">Kayıt Ol</span>
  </nav>

  <section class="panel panel-pad stack-md">
    <div>
      <h1 class="page-title" style="font-size:1.25rem;">Kayıt Ol</h1>
      <p class="text-secondary" style="margin:0.25rem 0 0;font-size:0.875rem;">
        phplink analitik paneli için yeni hesap oluşturun.
      </p>
    </div>

    <?php if (!empty($error)): ?>
      <div role="alert" class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('/register')) ?>" class="form-stack">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

      <div class="field">
        <label for="register-email" class="field-label">E-posta</label>
        <input
          id="register-email"
          type="email"
          name="email"
          required
          autocomplete="email"
          value="<?= e($emailValue) ?>"
          class="input"
        >
      </div>

      <div class="field">
        <label for="register-password" class="field-label">Şifre (en az 6 karakter)</label>
        <input
          id="register-password"
          type="password"
          name="password"
          required
          minlength="6"
          autocomplete="new-password"
          class="input"
        >
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Hesap Oluştur</button>
    </form>

    <p style="margin:0;padding-top:0.75rem;border-top:1px solid var(--border-subtle);text-align:center;font-size:0.75rem;" class="text-secondary">
      Zaten hesabınız var mı?
      <a href="<?= e(app_url('/login')) ?>" class="text-accent">Giriş Yapın</a>
    </p>
  </section>
</main>
