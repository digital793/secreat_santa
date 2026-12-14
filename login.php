<?php
// Landing page for emailed links (login link, confirm email).
// Opening the link shows a button; the link is only used when the button is pressed, so email scanners
// that open links automatically can't use it up.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$raw = (string)($_GET['t'] ?? $_POST['t'] ?? '');
$purpose = !empty($_GET['v']) || !empty($_POST['v']) ? 'verify' : 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $row = consume_token($raw, $purpose);
    if ($row) {
        $st = db()->prepare('SELECT * FROM users WHERE id = ? AND active = 1');
        $st->execute([(int)$row['user_id']]);
        $u = $st->fetch();
        if ($u && normalize_email($u['email']) === $row['email']) {
            // Getting the link proves the person owns the address.
            if (!$u['email_verified_at']) db()->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = ?')->execute([$u['id']]);
            login_user((int)$u['id'], true);
            if ($purpose === 'verify') flash(t('auth.verified'));
            header('Location: ' . safe_next((string)($row['data']['next'] ?? ''))); exit;
        }
    }
    $bad = true;
} else {
    $bad = !peek_token($raw, $purpose);
}

html_open(t('auth.page_link'), 'auth-page'); ?>
<main class="auth-wrap single">
  <section class="glass auth-card">
    <h2 class="center"><?= brand_html() ?></h2>
    <?php if ($bad): ?>
      <div class="alert err" role="alert"><?= e(t('auth.link_bad')) ?></div>
      <p class="center"><a class="btn primary" href="index.php?mode=link"><?= e(t('auth.link_new')) ?></a></p>
    <?php else: ?>
      <p class="center"><?= e(t($purpose === 'verify' ? 'auth.verify_continue' : 'auth.link_continue')) ?></p>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="t" value="<?= e($raw) ?>">
        <?php if ($purpose === 'verify'): ?><input type="hidden" name="v" value="1"><?php endif; ?>
        <button class="btn primary glow" autofocus><?= e(t($purpose === 'verify' ? 'auth.btn_verify' : 'auth.btn_continue')) ?></button>
      </form>
    <?php endif; ?>
  </section>
</main>
<?php html_close();
