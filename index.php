<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
if (current_user()) { header('Location: ' . safe_next((string)($_GET['next'] ?? ''))); exit; }

$modes = ['login', 'register', 'link'];
$mode = in_array($_GET['mode'] ?? '', $modes, true) ? $_GET['mode'] : 'login';
$next = safe_next((string)($_GET['next'] ?? $_POST['next'] ?? ''));
$error = ''; $notice = '';
$regOpen = setting('registration_open', '1') === '1';
$dom = allowed_domain();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = normalize_email($_POST['email'] ?? '');
    $pw = (string)($_POST['password'] ?? '');
    $remember = !empty($_POST['remember']);
    $action = $_POST['action'] ?? '';
    if ($action === 'register') {
        $mode = 'register';
        $name = clean_text($_POST['name'] ?? '', 100);
        $country = country_code($_POST['country'] ?? '') ?: null;
        if (!$regOpen) $error = t('auth.err_reg_closed');
        elseif (mb_strlen($name) < 2) $error = t('auth.err_name');
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = t('auth.err_email');
        elseif (!email_allowed($email)) $error = t('auth.err_domain', ['domain' => $dom]);
        elseif ($pw !== '' && strlen($pw) < PASSWORD_MIN) $error = t('auth.err_password', ['min' => PASSWORD_MIN]);
        else {
            $st = db()->prepare('SELECT id FROM users WHERE email = ?'); $st->execute([$email]);
            if ($st->fetch()) $error = t('auth.err_exists');
            else {
                db()->prepare('INSERT INTO users (name,email,country,password_hash,locale) VALUES (?,?,?,?,?)')
                    ->execute([$name, $email, isset(COUNTRIES[$country]) ? $country : null, $pw !== '' ? password_hash($pw, PASSWORD_DEFAULT) : null, locale()]);
                $id = (int)db()->lastInsertId();
                send_verify_link(['id' => $id, 'email' => $email, 'name' => $name]);
                login_user($id, true);
                flash(t('auth.welcome_verify', ['name' => $name, 'email' => $email]));
                header('Location: ' . ($next !== 'dashboard.php' ? $next : 'dashboard.php?welcome=1')); exit;
            }
        }
    } elseif ($action === 'link') {
        $mode = 'link';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = t('auth.err_email');
        else {
            // Same answer whether or not the address has an account (nobody can test which emails are registered).
            send_login_link($email, $next !== 'dashboard.php' ? $next : '');
            $notice = t('auth.link_sent', ['email' => $email, 'minutes' => LOGIN_LINK_MINUTES]);
        }
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?'); $st->execute([$email]);
        $u = $st->fetch();
        if (!email_allowed($email)) $error = t('auth.err_login_domain', ['domain' => $dom]);
        elseif ($u && $u['password_hash'] === null) { $mode = 'link'; $error = t('auth.err_no_password'); }
        elseif ($u && password_verify($pw, (string)$u['password_hash'])) {
            if (!$u['active']) $error = t('auth.err_disabled');
            else { login_user((int)$u['id'], $remember); header('Location: ' . $next); exit; }
        } else $error = t('auth.err_wrong');
    }
}
$gift = setting('gift_date');
html_open(t(['register' => 'auth.page_join', 'link' => 'auth.page_link', 'login' => 'auth.page_login'][$mode]), 'auth-page');
$q = fn(string $m) => '?mode=' . $m . ($next !== 'dashboard.php' ? '&next=' . rawurlencode($next) : '');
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
      <a href="<?= e($q('login')) ?>" class="<?= $mode !== 'register' ? 'active' : '' ?>"><?= e(t('auth.tab_login')) ?></a>
      <a href="<?= e($q('register')) ?>" class="<?= $mode === 'register' ? 'active' : '' ?>"><?= e(t('auth.tab_register')) ?></a>
    </div>
    <?php if ($error): ?><div class="alert err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="alert ok" role="status"><?= e($notice) ?></div><?php endif; ?>
    <form method="post" class="fade-in">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= e($mode) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <?php if ($mode === 'register'): ?>
        <?php if (!$regOpen): ?><div class="alert err"><?= e(t('auth.reg_closed_banner')) ?></div><?php endif; ?>
        <label><?= e(t('auth.name')) ?><input name="name" required maxlength="100" value="<?= e($_POST['name'] ?? '') ?>" autocomplete="name"></label>
        <label><?= e(t('auth.country')) ?><select name="country" autocomplete="country"><?= country_options(country_code($_POST['country'] ?? '') ?: (country_code(site_setting('default_country')) ?: 'IN')) ?></select></label>
      <?php endif; ?>
      <label><?= e(t('auth.email')) ?><input type="email" name="email" required placeholder="you@<?= e($dom ?: 'example.com') ?>" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email"
        <?php if ($dom): ?>pattern="[^@\s]+@<?= e(preg_quote($dom, '/')) ?>" title="<?= e(t('auth.email_title', ['domain' => $dom])) ?>"<?php endif; ?>>
        <?php if ($dom && $mode === 'register'): ?><small class="hint"><?= e(t('auth.email_hint', ['domain' => $dom])) ?></small><?php endif; ?></label>
      <?php if ($mode === 'register'): ?>
        <label><?= e(t('auth.password_optional')) ?><input type="password" name="password" minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password">
          <small class="hint"><?= e(t('auth.password_optional_hint', ['min' => PASSWORD_MIN])) ?></small></label>
      <?php elseif ($mode === 'login'): ?>
        <label><?= e(t('auth.password')) ?><input type="password" name="password" required autocomplete="current-password"></label>
        <label class="check"><input type="checkbox" name="remember" value="1" checked> <?= e(t('auth.remember', ['days' => REMEMBER_DAYS])) ?></label>
      <?php else: ?>
        <p class="muted small"><?= e(t('auth.link_explain')) ?></p>
      <?php endif; ?>
      <button class="btn primary glow"><?= e(t(['register' => 'auth.btn_register', 'link' => 'auth.btn_link', 'login' => 'auth.btn_login'][$mode])) ?></button>
    </form>
    <?php if ($mode === 'login'): ?>
      <p class="center small"><a href="<?= e($q('link')) ?>"><?= e(t('auth.use_link')) ?></a></p>
    <?php elseif ($mode === 'link'): ?>
      <p class="center small"><a href="<?= e($q('login')) ?>"><?= e(t('auth.use_password')) ?></a></p>
    <?php endif; ?>
    <p class="muted small center"><?php if ($mode === 'register'): ?><?= e(t('auth.have_account')) ?> <a href="<?= e($q('login')) ?>"><?= e(t('auth.log_in')) ?></a><?php else: ?><?= e(t('auth.new_here')) ?> <a href="<?= e($q('register')) ?>"><?= e(t('auth.register_yourself')) ?></a><?php endif; ?></p>
  </section>
</main>
<?php html_close();
