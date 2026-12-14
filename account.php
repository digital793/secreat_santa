<?php
// Your account: name, country, password (optional), email confirmation, log out everywhere.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/catalog.php';
$me = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    if ($a === 'profile') {
        $name = clean_text((string)($_POST['name'] ?? ''), 100);
        $country = country_code((string)($_POST['country'] ?? ''));
        if (mb_strlen($name) < 2) $errors[] = t('auth.err_name');
        else {
            db()->prepare('UPDATE users SET name = ?, country = ? WHERE id = ?')->execute([$name, isset(COUNTRIES[$country]) ? $country : null, $me['id']]);
            flash(t('account.saved')); header('Location: account.php'); exit;
        }
    } elseif ($a === 'password') {
        $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? '');
        if ($me['password_hash'] !== null && !password_verify($cur, (string)$me['password_hash'])) $errors[] = t('account.err_current');
        elseif (strlen($new) < PASSWORD_MIN) $errors[] = t('auth.err_password', ['min' => PASSWORD_MIN]);
        else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            forget_all_devices((int)$me['id']);   // other remembered devices must log in again
            login_user((int)$me['id'], true);
            flash(t('account.pw_saved')); header('Location: account.php'); exit;
        }
    } elseif ($a === 'remove_password' && $me['password_hash'] !== null) {
        db()->prepare('UPDATE users SET password_hash = NULL WHERE id = ?')->execute([$me['id']]);
        flash(t('account.pw_removed')); header('Location: account.php'); exit;
    } elseif ($a === 'verify' && !$me['email_verified_at']) {
        send_verify_link($me);
        flash(t('account.verify_sent', ['email' => $me['email']])); header('Location: account.php'); exit;
    } elseif ($a === 'logout_all') {
        forget_all_devices((int)$me['id']);
        logout_user();
        header('Location: index.php'); exit;
    } elseif ($a === 'emails') {
        if (isset($_POST['subscribe'])) db()->prepare("DELETE FROM email_suppressions WHERE email = ? AND reason = 'unsubscribed'")->execute([normalize_email($me['email'])]);
        else suppress_email($me['email'], 'unsubscribed', 'account page');
        flash(t('account.saved')); header('Location: account.php'); exit;
    }
}
$supp = suppression_reason($me['email']);
page_head(t('account.title'), $me, 'account');
?>
<section class="welcome"><h1><span class="grad"><?= e(t('account.title')) ?></span></h1>
  <p class="muted"><?= e($me['email']) ?></p></section>
<?php if ($errors): ?><div class="alert err" role="alert"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>

<div class="grid-2">
  <section class="glass">
    <h2><?= e(t('account.profile')) ?></h2>
    <form method="post" class="settings-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <label><?= e(t('auth.name')) ?><input name="name" required maxlength="100" value="<?= e($me['name']) ?>" autocomplete="name"></label>
      <label><?= e(t('auth.country')) ?><select name="country"><?= country_options(user_country($me)) ?></select></label>
      <button class="btn primary"><?= e(t('common.save')) ?></button>
    </form>
  </section>

  <section class="glass" id="verify">
    <h2><?= e(t('account.email')) ?></h2>
    <?php if ($me['email_verified_at']): ?>
      <p><span class="pill ok"><?= e(t('account.verified')) ?></span></p>
    <?php else: ?>
      <p class="muted"><?= e(t('account.not_verified')) ?></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="verify">
        <button class="btn ghost"><?= e(t('account.send_verify')) ?></button></form>
    <?php endif; ?>
    <form method="post" class="settings-form"><?= csrf_field() ?><input type="hidden" name="action" value="emails">
      <label class="check"><input type="checkbox" name="subscribe" value="1" <?= $supp === 'unsubscribed' ? '' : 'checked' ?> <?= $supp && $supp !== 'unsubscribed' ? 'disabled' : '' ?>> <?= e(t('account.group_emails')) ?></label>
      <?php if ($supp && $supp !== 'unsubscribed'): ?><p class="muted small"><?= e(t('account.email_blocked')) ?></p><?php endif; ?>
      <p class="muted small"><?= e(t('account.group_emails_help')) ?></p>
      <button class="btn ghost"><?= e(t('common.save')) ?></button>
    </form>
  </section>

  <section class="glass">
    <h2><?= e(t('account.password')) ?></h2>
    <p class="muted small"><?= e(t($me['password_hash'] === null ? 'account.pw_none' : 'account.pw_set')) ?></p>
    <form method="post" class="settings-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <?php if ($me['password_hash'] !== null): ?><label><?= e(t('account.pw_current')) ?><input type="password" name="current" required autocomplete="current-password"></label><?php endif; ?>
      <label><?= e(t('account.pw_new')) ?><input type="password" name="new" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password">
        <small class="hint"><?= e(t('auth.password_hint', ['min' => PASSWORD_MIN])) ?></small></label>
      <button class="btn primary"><?= e(t($me['password_hash'] === null ? 'account.pw_add' : 'account.pw_change')) ?></button>
    </form>
    <?php if ($me['password_hash'] !== null): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove_password">
        <button class="btn ghost sm"><?= e(t('account.pw_remove')) ?></button></form>
    <?php endif; ?>
  </section>

  <section class="glass">
    <h2><?= e(t('account.devices')) ?></h2>
    <p class="muted small"><?= e(t('account.devices_help', ['days' => REMEMBER_DAYS])) ?></p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="logout_all">
      <button class="btn ghost"><?= e(t('account.logout_all')) ?></button></form>
  </section>
</div>
<?php page_foot();
