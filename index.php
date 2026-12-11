<?php
require __DIR__ . '/inc/bootstrap.php';
if (current_user()) { header('Location: dashboard.php'); exit; }

$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$error = '';
$regOpen = setting('registration_open', '1') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';
    if (($_POST['action'] ?? '') === 'register') {
        $mode = 'register';
        $name = trim($_POST['name'] ?? '');
        if (!$regOpen) $error = 'Registration is closed by the admin.';
        elseif (mb_strlen($name) < 2) $error = 'Please enter your name.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email.';
        elseif (!email_allowed($email)) $error = 'Please use your @' . allowed_domain() . ' email.';
        elseif (strlen($pw) < 6) $error = 'Password must be at least 6 characters.';
        else {
            $st = db()->prepare('SELECT id FROM users WHERE email = ?'); $st->execute([$email]);
            if ($st->fetch()) $error = 'That email is already registered — please log in.';
            else {
                db()->prepare('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)')
                    ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)db()->lastInsertId();
                flash("Welcome to the party, $name! 🎉 Start building your wishlist.");
                header('Location: dashboard.php?welcome=1'); exit;
            }
        }
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE email = ?'); $st->execute([$email]);
        $u = $st->fetch();
        if (!email_allowed($email)) $error = 'Only @' . allowed_domain() . ' accounts can log in.';
        elseif ($u && password_verify($pw, $u['password_hash'])) {
            if (!$u['active']) $error = 'Your account is disabled. Contact the admin.';
            else { session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id']; header('Location: dashboard.php'); exit; }
        } else $error = 'Wrong email or password.';
    }
}
$gift = setting('gift_date');
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($CONFIG['app_name']) ?> — <?= $mode === 'register' ? 'Join' : 'Login' ?></title>
<link rel="stylesheet" href="assets/style.css">
</head><body class="auth-page">
<canvas id="snow"></canvas>
<div class="aurora"></div>
<main class="auth-wrap">
  <section class="hero">
    <div class="gift-3d"><div class="lid"></div><div class="box"></div><div class="ribbon"></div></div>
    <h1 class="neon">Secret <span>Santa</span></h1>
    <p class="tagline">Draw names. Build wishlists. Keep the mystery alive until the big reveal.</p>
    <?php if ($gift): ?><div class="mini-count" data-countdown="<?= strtotime($gift) * 1000 ?>"></div><?php endif; ?>
  </section>
  <section class="glass auth-card">
    <div class="tabs">
      <a href="?mode=login" class="<?= $mode === 'login' ? 'active' : '' ?>">Login</a>
      <a href="?mode=register" class="<?= $mode === 'register' ? 'active' : '' ?>">Register</a>
    </div>
    <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="fade-in">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $mode ?>">
      <?php if ($mode === 'register'): ?>
        <?php if (!$regOpen): ?><div class="alert err">Registration is currently closed.</div><?php endif; ?>
        <label>Your name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>" autocomplete="name"></label>
      <?php endif; ?>
      <?php $dom = allowed_domain(); ?>
      <label>Work email<input type="email" name="email" required placeholder="you@<?= e($dom ?: 'company.com') ?>" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email"
        <?php if ($dom): ?>pattern="[^@\s]+@<?= e(preg_quote($dom, '/')) ?>" title="Use your @<?= e($dom) ?> email"<?php endif; ?>>
        <?php if ($dom && $mode === 'register'): ?><small class="hint">Only @<?= e($dom) ?> emails can register.</small><?php endif; ?></label>
      <label>Password<input type="password" name="password" required autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>"></label>
      <button class="btn primary glow"><?= $mode === 'register' ? '🎁 Create my account' : '✨ Enter the workshop' ?></button>
    </form>
    <p class="muted small center"><?= $mode === 'register' ? 'Already joined? <a href="?mode=login">Log in</a>' : 'New here? <a href="?mode=register">Register yourself</a>' ?></p>
  </section>
</main>
<script src="assets/app.js"></script>
</body></html>
