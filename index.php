<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
if (current_user()) { header('Location: dashboard.php'); exit; }

$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$error = '';
$regOpen = setting('registration_open', '1') === '1';
$dom = allowed_domain();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';
    if (($_POST['action'] ?? '') === 'register') {
        $mode = 'register';
        $name = clean_text($_POST['name'] ?? '', 100);
        $country = country_code($_POST['country'] ?? '') ?: null;
        if (!$regOpen) $error = t('auth.err_reg_closed');
        elseif (mb_strlen($name) < 2) $error = t('auth.err_name');
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = t('auth.err_email');
        elseif (!email_allowed($email)) $error = t('auth.err_domain', ['domain' => $dom]);
        elseif (strlen($pw) < PASSWORD_MIN) $error = t('auth.err_password', ['min' => PASSWORD_MIN]);
        else {
            $st = db()->prepare('SELECT id FROM users WHERE email = ?'); $st->execute([$email]);
            if ($st->fetch()) $error = t('auth.err_exists');
            else {
                db()->prepare('INSERT INTO users (name,email,country,password_hash) VALUES (?,?,?,?)')
                    ->execute([$name, $email, isset(COUNTRIES[$country]) ? $country : null, password_hash($pw, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)db()->lastInsertId();
                flash(t('auth.welcome', ['name' => $name]));
                header('Location: dashboard.php?welcome=1'); exit;
            }
        }
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?'); $st->execute([$email]);
        $u = $st->fetch();
        if (!email_allowed($email)) $error = t('auth.err_login_domain', ['domain' => $dom]);
        elseif ($u && password_verify($pw, $u['password_hash'])) {
            if (!$u['active']) $error = t('auth.err_disabled');
            else { session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id']; header('Location: dashboard.php'); exit; }
        } else $error = t('auth.err_wrong');
    }
}
$gift = setting('gift_date');
html_open(t($mode === 'register' ? 'auth.page_join' : 'auth.page_login'), 'auth-page');
?>
<main class="auth-wrap">
  <section class="hero">
    <div class="gift-3d" aria-hidden="true"><div class="lid"></div><div class="box"></div><div class="ribbon"></div></div>
    <h1 class="neon"><?= brand_html() ?></h1>
    <p class="tagline"><?= e(t('auth.tagline')) ?></p>
    <?php if ($gift): ?><div class="mini-count" data-countdown="<?= strtotime($gift) * 1000 ?>" data-prefix="<?= e(t('auth.gift_day_in')) ?>"></div><?php endif; ?>
  </section>
  <section class="glass auth-card">
    <div class="tabs">
      <a href="?mode=login" class="<?= $mode === 'login' ? 'active' : '' ?>"><?= e(t('auth.tab_login')) ?></a>
      <a href="?mode=register" class="<?= $mode === 'register' ? 'active' : '' ?>"><?= e(t('auth.tab_register')) ?></a>
    </div>
    <?php if ($error): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="fade-in">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $mode ?>">
      <?php if ($mode === 'register'): ?>
        <?php if (!$regOpen): ?><div class="alert err"><?= e(t('auth.reg_closed_banner')) ?></div><?php endif; ?>
        <label><?= e(t('auth.name')) ?><input name="name" required maxlength="100" value="<?= e($_POST['name'] ?? '') ?>" autocomplete="name"></label>
        <label><?= e(t('auth.country')) ?><select name="country" autocomplete="country"><?= country_options(country_code($_POST['country'] ?? '') ?: (country_code(site_setting('default_country')) ?: 'IN')) ?></select></label>
      <?php endif; ?>
      <label><?= e(t('auth.email')) ?><input type="email" name="email" required placeholder="you@<?= e($dom ?: 'company.com') ?>" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email"
        <?php if ($dom): ?>pattern="[^@\s]+@<?= e(preg_quote($dom, '/')) ?>" title="<?= e(t('auth.email_title', ['domain' => $dom])) ?>"<?php endif; ?>>
        <?php if ($dom && $mode === 'register'): ?><small class="hint"><?= e(t('auth.email_hint', ['domain' => $dom])) ?></small><?php endif; ?></label>
      <label><?= e(t('auth.password')) ?><input type="password" name="password" required <?= $mode === 'register' ? 'minlength="' . PASSWORD_MIN . '"' : '' ?> autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>">
        <?php if ($mode === 'register'): ?><small class="hint"><?= e(t('auth.password_hint', ['min' => PASSWORD_MIN])) ?></small><?php endif; ?></label>
      <button class="btn primary glow"><?= e(t($mode === 'register' ? 'auth.btn_register' : 'auth.btn_login')) ?></button>
    </form>
    <p class="muted small center"><?php if ($mode === 'register'): ?><?= e(t('auth.have_account')) ?> <a href="?mode=login"><?= e(t('auth.log_in')) ?></a><?php else: ?><?= e(t('auth.new_here')) ?> <a href="?mode=register"><?= e(t('auth.register_yourself')) ?></a><?php endif; ?></p>
  </section>
</main>
<?php html_close();
