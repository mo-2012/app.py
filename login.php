<?php
require_once __DIR__ . '/config.php';
if (current_user()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
  <div class="auth-card">
    <div class="auth-badge-row">
      <span class="rank-insignia rank-elite" aria-hidden="true">&#9813;</span>
    </div>
    <h1 class="auth-title"><?= e(t('login_title')) ?></h1>
    <p class="auth-subtitle"><?= e(t('login_subtitle')) ?></p>

    <?php $redirectTo = urlencode(SITE_URL . '/auth_callback.php'); ?>
    <a class="oauth-btn oauth-discord" href="<?= SUPABASE_URL ?>/auth/v1/authorize?provider=discord&redirect_to=<?= $redirectTo ?>">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.3 4.7A19.8 19.8 0 0 0 15.6 3c-.2.4-.5.9-.7 1.3a18 18 0 0 0-5.8 0A9 9 0 0 0 8.4 3a19.7 19.7 0 0 0-4.7 1.7C1 9.4.3 14 .6 18.5A20 20 0 0 0 6.6 21c.5-.7.9-1.4 1.3-2.2-.7-.3-1.4-.6-2-1l.5-.4c3.9 1.8 8.1 1.8 12 0l.4.4c-.6.4-1.3.7-2 1 .4.8.8 1.5 1.3 2.2a20 20 0 0 0 6-2.5c.4-5.2-.8-9.8-3.4-13.8ZM8.5 15.6c-1.2 0-2.1-1.1-2.1-2.4 0-1.3 1-2.4 2.1-2.4 1.2 0 2.2 1.1 2.1 2.4 0 1.3-1 2.4-2.1 2.4Zm7 0c-1.2 0-2.1-1.1-2.1-2.4 0-1.3.9-2.4 2.1-2.4 1.2 0 2.1 1.1 2.1 2.4 0 1.3-.9 2.4-2.1 2.4Z"/></svg>
      <?= e(t('login_discord')) ?>
    </a>
    <a class="oauth-btn oauth-google" href="<?= SUPABASE_URL ?>/auth/v1/authorize?provider=google&redirect_to=<?= $redirectTo ?>">
      <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.7 3.9-5.5 3.9-3.3 0-6-2.7-6-6.1s2.7-6.1 6-6.1c1.9 0 3.1.8 3.9 1.5l2.6-2.5C17 3.4 14.7 2.4 12 2.4 6.9 2.4 2.7 6.6 2.7 11.9S6.9 21.4 12 21.4c6.9 0 9.6-4.8 9.6-7.3 0-.5 0-.9-.1-1.3H12Z"/></svg>
      <?= e(t('login_google')) ?>
    </a>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
