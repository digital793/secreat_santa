<?php
// Site owner: email health. Queue status, recent emails, blocked addresses, a test email.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$me = require_superadmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    if ($a === 'test') {
        $to = normalize_email((string)($_POST['to'] ?? '')) ?: normalize_email($me['email']);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) flash(t('auth.err_email'), 'err');
        else {
            queue_email($to, $me['name'], 'test', ['url' => url('dashboard.php'), 'time' => date('Y-m-d H:i')], ['user_id' => (int)$me['id']]);
            $r = process_outbox(10);
            flash(t('mailadm.test_done', ['sent' => $r['sent'], 'failed' => $r['failed']]), $r['failed'] ? 'err' : 'ok');
        }
    } elseif ($a === 'process') {
        $r = process_outbox(100);
        flash(t('mailadm.processed', $r));
    } elseif ($a === 'retry') {
        db()->prepare("UPDATE email_outbox SET status = 'queued', attempts = 0, send_after = NOW() WHERE id = ? AND status = 'failed'")->execute([(int)$_POST['id']]);
        flash(t('mailadm.requeued'));
    } elseif ($a === 'cancel') {
        db()->prepare("UPDATE email_outbox SET status = 'cancelled' WHERE id = ? AND status IN ('queued','failed')")->execute([(int)$_POST['id']]);
        flash(t('mailadm.cancelled'));
    } elseif ($a === 'block') {
        $em = normalize_email((string)($_POST['email'] ?? ''));
        if (filter_var($em, FILTER_VALIDATE_EMAIL)) { suppress_email($em, 'manual', clean_text((string)($_POST['note'] ?? ''), 200)); flash(t('mailadm.blocked')); }
        else flash(t('auth.err_email'), 'err');
    } elseif ($a === 'unblock') {
        db()->prepare('DELETE FROM email_suppressions WHERE email = ?')->execute([normalize_email((string)$_POST['email'])]);
        flash(t('mailadm.unblocked'));
    }
    header('Location: superadmin_email.php'); exit;
}

$counts = db()->query('SELECT status, COUNT(*) FROM email_outbox GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$wait = outbox_oldest_wait();
$cronLast = setting('cron_last_run');
$cronStale = !$cronLast || strtotime($cronLast) < time() - 600;
$recent = db()->query('SELECT id, to_email, template, status, attempts, last_error, send_after, sent_at, created_at FROM email_outbox ORDER BY id DESC LIMIT 50')->fetchAll();
$supps = db()->query('SELECT * FROM email_suppressions ORDER BY created_at DESC LIMIT 200')->fetchAll();
$driver = (string)($CONFIG['mail_driver'] ?? 'log');

page_head(t('mailadm.title'), $me, 'super');
?>
<section class="welcome"><h1><?= icon('sparkle') ?> <span class="grad"><?= e(t('mailadm.title')) ?></span></h1>
  <p class="muted"><?= e(t('mailadm.intro')) ?></p></section>
<?php super_nav('superadmin_email.php'); ?>

<?php if ($driver === 'log'): ?><div class="alert warn"><?= e(t('mailadm.log_driver')) ?></div><?php endif; ?>
<?php if ($wait !== null && $wait >= 10): ?><div class="alert err" role="alert"><?= e(t('mailadm.stuck', ['min' => $wait])) ?></div><?php endif; ?>
<?php if ($cronStale): ?><div class="alert warn"><?= e(t('mailadm.cron_stale', ['when' => $cronLast ?: t('mailadm.never')])) ?></div><?php endif; ?>

<div class="stats">
  <?php foreach (['queued', 'sent', 'failed', 'suppressed'] as $s): ?>
    <div class="glass stat"><b><?= (int)($counts[$s] ?? 0) ?></b><span><?= e(t("mailadm.st_$s")) ?></span></div>
  <?php endforeach; ?>
</div>

<div class="grid-2">
  <section class="glass">
    <h2><?= e(t('mailadm.test')) ?></h2>
    <p class="muted small"><?= e(t('mailadm.driver', ['driver' => $driver, 'from' => (string)($CONFIG['mail_from'] ?? '—')])) ?></p>
    <form method="post" class="settings-form"><?= csrf_field() ?><input type="hidden" name="action" value="test">
      <label><?= e(t('mailadm.test_to')) ?><input type="email" name="to" value="<?= e($me['email']) ?>"></label>
      <button class="btn primary"><?= e(t('mailadm.test_btn')) ?></button></form>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="process">
      <button class="btn ghost"><?= e(t('mailadm.process_btn')) ?></button></form>
    <p class="muted small"><?= e(t('mailadm.cron_help')) ?></p>
    <code class="small">/usr/bin/php <?= e(realpath(APP_ROOT) . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'cron.php') ?></code>
  </section>

  <section class="glass">
    <h2><?= e(t('mailadm.blocked_title')) ?></h2>
    <p class="muted small"><?= e(t('mailadm.blocked_help')) ?></p>
    <form method="post" class="filter-row"><?= csrf_field() ?><input type="hidden" name="action" value="block">
      <input type="email" name="email" required placeholder="name@example.com" aria-label="<?= e(t('auth.email')) ?>">
      <input name="note" maxlength="200" placeholder="<?= e(t('mailadm.note')) ?>" aria-label="<?= e(t('mailadm.note')) ?>">
      <button class="btn ghost sm"><?= e(t('mailadm.block_btn')) ?></button></form>
    <?php if (!$supps): ?><p class="muted"><?= e(t('mailadm.none_blocked')) ?></p><?php else: ?>
    <table><thead><tr><th><?= e(t('auth.email')) ?></th><th><?= e(t('mailadm.reason')) ?></th><th></th></tr></thead><tbody>
    <?php foreach ($supps as $s): ?>
      <tr><td><?= e($s['email']) ?><?php if ($s['note']): ?><br><small class="muted"><?= e($s['note']) ?></small><?php endif; ?></td>
        <td><span class="pill"><?= e(t('mailadm.r_' . $s['reason'])) ?></span></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unblock"><input type="hidden" name="email" value="<?= e($s['email']) ?>">
          <button class="btn ghost sm"><?= e(t('mailadm.unblock_btn')) ?></button></form></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
</div>

<section class="glass">
  <h2><?= e(t('mailadm.recent')) ?></h2>
  <div class="table-wrap"><table><thead><tr><th>#</th><th><?= e(t('mailadm.to')) ?></th><th><?= e(t('mailadm.template')) ?></th><th><?= e(t('mailadm.status')) ?></th><th><?= e(t('mailadm.when')) ?></th><th></th></tr></thead><tbody>
  <?php foreach ($recent as $r): ?>
    <tr><td><?= (int)$r['id'] ?></td><td><?= e($r['to_email']) ?></td><td><?= e($r['template']) ?></td>
      <td><span class="pill <?= $r['status'] === 'sent' ? 'ok' : '' ?>"><?= e(t('mailadm.st_' . $r['status'])) ?></span>
        <?php if ($r['last_error'] && $r['status'] !== 'sent'): ?><br><small class="muted"><?= e(mb_substr($r['last_error'], 0, 120)) ?></small><?php endif; ?></td>
      <td><small><?= e($r['sent_at'] ?: $r['send_after']) ?></small></td>
      <td><?php if (in_array($r['status'], ['failed'], true)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="retry"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn ghost sm"><?= e(t('mailadm.retry')) ?></button></form><?php endif; ?>
        <?php if (in_array($r['status'], ['queued', 'failed'], true)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn ghost sm"><?= e(t('mailadm.cancel')) ?></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="6" class="muted"><?= e(t('mailadm.empty')) ?></td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php page_foot();
