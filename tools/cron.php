<?php
// Run every minute (Hostinger: hPanel → Advanced → Cron Jobs):
//   /usr/bin/php /home/<user>/public_html/tools/cron.php
// Sends queued emails and clears out expired login links. Only one copy runs at a time.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../inc/bootstrap.php';

$lockDir = APP_ROOT . '/storage';
if (!is_dir($lockDir)) mkdir($lockDir, 0700, true);
$lock = fopen("$lockDir/cron.lock", 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { echo "Another run is still busy.\n"; exit(0); }

$start = time();
$total = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
// Keep sending for up to 50 seconds, so a big batch (a draw in a large group) goes out within the minute.
do {
    $r = process_outbox(50);
    foreach ($r as $k => $v) $total[$k] += $v;
} while (array_sum($r) > 0 && time() - $start < 50);

// Housekeeping, once in a while.
if ((int)date('i') % 15 === 0 || in_array('--clean', $argv, true)) {
    db()->exec('DELETE FROM login_tokens WHERE expires_at < NOW() - INTERVAL 1 DAY');
    db()->exec('DELETE FROM remember_tokens WHERE expires_at < NOW()');
    db()->exec("DELETE FROM email_outbox WHERE status IN ('sent','cancelled','suppressed') AND created_at < NOW() - INTERVAL 90 DAY");
}
if (function_exists('cron_hooks')) cron_hooks();   // later phases add reminders here
setting_touch_cron();
echo date('c') . " sent {$total['sent']}, failed {$total['failed']}, skipped {$total['skipped']}\n";

function setting_touch_cron(): void { set_setting('cron_last_run', date('Y-m-d H:i:s')); }
