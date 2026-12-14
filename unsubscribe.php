<?php
// Unsubscribe link from email footers. Also accepts the one-click POST that Gmail/Yahoo send (RFC 8058).
// Login links and email confirmations still arrive after unsubscribing, because the person asks for them.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$email = normalize_email((string)base64_decode((string)($_GET['e'] ?? ''), true));
$ok = filter_var($email, FILTER_VALIDATE_EMAIL) && hash_equals(unsubscribe_sig($email), (string)($_GET['s'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // One-click from the mail app (no CSRF token: the signed link is the proof), or the button below.
    if (!$ok) { http_response_code(400); exit; }
    if (($_POST['action'] ?? '') === 'resubscribe') {
        check_csrf();
        db()->prepare("DELETE FROM email_suppressions WHERE email = ? AND reason = 'unsubscribed'")->execute([$email]);
        $done = 'resub';
    } else {
        if (!suppression_reason($email)) suppress_email($email, 'unsubscribed', 'unsubscribe link');
        if (isset($_POST['List-Unsubscribe'])) { http_response_code(200); exit('OK'); }
        $done = 'unsub';
    }
} else $done = '';

html_open(t('unsub.title'), 'auth-page'); ?>
<main class="auth-wrap single">
  <section class="glass auth-card">
    <h2 class="center"><?= brand_html() ?></h2>
    <?php if (!$ok): ?>
      <div class="alert err" role="alert"><?= e(t('unsub.bad')) ?></div>
    <?php elseif ($done === 'unsub'): ?>
      <div class="alert ok" role="status"><?= e(t('unsub.done', ['email' => $email])) ?></div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="resubscribe">
        <button class="btn ghost"><?= e(t('unsub.undo')) ?></button></form>
    <?php elseif ($done === 'resub'): ?>
      <div class="alert ok" role="status"><?= e(t('unsub.resubscribed')) ?></div>
    <?php else: ?>
      <p><?= e(t('unsub.confirm', ['email' => $email])) ?></p>
      <p class="muted small"><?= e(t('unsub.note')) ?></p>
      <form method="post"><button class="btn primary"><?= e(t('unsub.button')) ?></button></form>
    <?php endif; ?>
  </section>
</main>
<?php html_close();
