<?php
/** @var int $code */
/** @var string $message */
?>
<main class="container container-auth">
  <section class="panel panel-pad stack-md" style="text-align:center;">
    <p class="mono text-accent" style="margin:0;font-size:2rem;font-weight:700;"><?= (int) $code ?></p>
    <p class="text-secondary" style="margin:0;font-size:0.875rem;"><?= e($message) ?></p>
    <div>
      <a href="<?= e(app_url('/')) ?>" class="btn btn-sm btn-secondary">Ana Sayfaya Dön</a>
    </div>
  </section>
</main>
