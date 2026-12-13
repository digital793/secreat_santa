<?php
// Apply database updates after a deploy.
//   Browser: https://your-domain/migrate.php?key=YOUR_INSTALL_KEY   (or log in as superadmin and open it)
//   SSH:     php migrate.php            (php migrate.php --status to only list pending updates)
// A backup is taken automatically before anything changes.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/migrate.php';

if (PHP_SAPI === 'cli') {
    $pdo = db();
    $pending = pending_migrations($pdo);
    if (in_array('--status', $argv, true)) {
        echo $pending ? "Pending:\n  " . implode("\n  ", $pending) . "\n" : "Database is up to date.\n";
        exit(0);
    }
    if (!$pending) { echo "Database is up to date.\n"; exit(0); }
    $r = run_migrations($pdo, !in_array('--no-backup', $argv, true));
    if ($r['backup']) echo "Backup: {$r['backup']}\n";
    echo "Applied:\n  " . implode("\n  ", $r['applied']) . "\n";
    exit(0);
}

// Web: allowed for the superadmin, or with the install key (needed for the very first update,
// before any superadmin exists).
$key = (string)($_POST['key'] ?? $_GET['key'] ?? '');
$keyOk = ($CONFIG['install_key'] ?? '') !== 'change-this-install-key' && $key !== '' && hash_equals((string)$CONFIG['install_key'], $key);
$u = null;
try { $u = current_user(); } catch (Throwable $t) { /* not installed yet */ }
if (!$keyOk && !is_superadmin($u)) {
    http_response_code(403);
    exit(t('migrate.forbidden'));
}

$pdo = db();
$result = null; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try { $result = run_migrations($pdo, true); }
    catch (Throwable $t) { error_log((string)$t); $error = $t->getMessage(); }
}
$pending = pending_migrations($pdo);
$applied = applied_migrations($pdo);
require __DIR__ . '/inc/layout.php';
plain_head(t('migrate.title'));
?>
<div class="glass auth-card wide">
  <h1><?= e(t('migrate.title')) ?></h1>
  <?php if ($error): ?><div class="alert err"><?= e(t('migrate.failed', ['error' => $error])) ?></div><?php endif; ?>
  <?php if ($result): ?>
    <div class="alert ok"><?= e(t('migrate.done', ['count' => count($result['applied'])])) ?></div>
    <?php if ($result['backup']): ?><p class="muted small"><?= e(t('migrate.backup_at', ['file' => basename($result['backup'])])) ?></p><?php endif; ?>
  <?php endif; ?>
  <?php if ($pending): ?>
    <p><?= e(t('migrate.pending', ['count' => count($pending)])) ?></p>
    <ul class="plain-list"><?php foreach ($pending as $v): ?><li><code><?= e($v) ?></code></li><?php endforeach; ?></ul>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="key" value="<?= e($key) ?>">
      <button class="btn primary"><?= e(t('migrate.run')) ?></button></form>
    <p class="muted small"><?= e(t('migrate.backup_note')) ?></p>
  <?php else: ?>
    <p><?= e(t('migrate.up_to_date')) ?></p>
  <?php endif; ?>
  <p class="muted small"><?= e(t('migrate.applied', ['count' => count($applied)])) ?></p>
  <p><a href="index.php"><?= e(t('common.back_to_site')) ?></a></p>
</div>
<?php plain_foot();
