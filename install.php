<?php
// One-time installer: creates the tables (by running the database migrations) and the first admin account.
// Open https://your-domain/install.php?key=YOUR_INSTALL_KEY — then DELETE this file or leave it (it can't create a second admin).
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/migrate.php';
require __DIR__ . '/inc/layout.php';

$key = (string)($_GET['key'] ?? $_POST['key'] ?? '');
if ($CONFIG['install_key'] === 'change-this-install-key' || !hash_equals((string)$CONFIG['install_key'], $key)) {
    http_response_code(403);
    exit(t('install.bad_key'));
}

$pdo = db();
run_migrations($pdo, true);   // backs up first if tables already exist

$hasAdmin = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_admin = 1')->fetchColumn();
$msg = '';
if (!$hasAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = clean_text($_POST['name'] ?? '', 100); $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && email_allowed($email) && strlen($pw) >= PASSWORD_MIN) {
        $pdo->prepare('INSERT INTO users (name,email,password_hash,is_admin,is_superadmin) VALUES (?,?,?,1,1)')
            ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        if (!setting('gift_date')) set_setting('gift_date', date('Y') . '-12-25T10:00');
        if (!setting('reveal_date')) set_setting('reveal_date', date('Y') . '-12-24T18:00');
        set_setting('registration_open', '1');
        $hasAdmin = 1;
    } else $msg = t('install.err', ['min' => PASSWORD_MIN]);
}
plain_head(t('install.title'));
?>
<div class="glass auth-card">
<h1><?= e(t('install.heading')) ?></h1>
<?php if ($hasAdmin): ?>
  <p><?= e(t('install.ready')) ?> <a href="index.php"><?= e(t('install.go_login')) ?></a></p>
  <p class="muted"><?= e(t('install.delete_hint')) ?></p>
<?php else: ?>
  <p class="muted"><?= e(t('install.create_admin')) ?></p>
  <?php if ($msg) echo '<div class="alert err">' . e($msg) . '</div>'; ?>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="key" value="<?= e($key) ?>">
    <input name="name" placeholder="<?= e(t('install.admin_name')) ?>" aria-label="<?= e(t('install.admin_name')) ?>" required>
    <input name="email" type="email" placeholder="<?= e(t('install.admin_email')) ?>" aria-label="<?= e(t('install.admin_email')) ?>" required>
    <input name="password" type="password" minlength="<?= PASSWORD_MIN ?>" placeholder="<?= e(t('install.admin_pw', ['min' => PASSWORD_MIN])) ?>" aria-label="<?= e(t('install.admin_pw', ['min' => PASSWORD_MIN])) ?>" required>
    <button class="btn primary"><?= e(t('install.btn')) ?></button>
  </form>
<?php endif; ?>
</div>
<?php plain_foot();
