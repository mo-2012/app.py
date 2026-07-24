<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Signing in… — <?= e(SITE_NAME) ?></title>
</head>
<body>
  <p>Signing you in…</p>
  <script>
    (function () {
      // Supabase redirects back here with the token in the URL *fragment*
      // (#access_token=...), which never reaches the server on its own —
      // so this page's only job is to read it and hand it to session_login.php.
      var params = new URLSearchParams(window.location.hash.substring(1));
      var accessToken = params.get('access_token');

      if (!accessToken) {
        document.body.textContent = 'Login failed: no token received. Please try again.';
        return;
      }

      fetch('<?= SITE_URL ?>/session_login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ access_token: accessToken })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          window.location.href = data.redirect || '<?= SITE_URL ?>/index.php';
        })
        .catch(function () {
          document.body.textContent = 'Login failed. Please try again.';
        });
    })();
  </script>
</body>
</html>
