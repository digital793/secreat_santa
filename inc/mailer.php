<?php
// Email: every message is queued in email_outbox and sent by tools/cron.php (or "Send now" on Site → Email).
// Wording lives in lang/<locale>.php as mail.<template>.subject / .intro / .body / .button / .after.
// Emails never contain affiliate links (shop rules) — they link to pages on this site.
use PHPMailer\PHPMailer\PHPMailer;

/** Emails that must reach people even if they unsubscribed from group emails (they asked for them). */
const ESSENTIAL_TEMPLATES = ['login_link', 'verify_email', 'test'];

/** Absolute URL for links in emails. Set 'base_url' in config.php (needed for the cron job). */
function url(string $path = ''): string {
    global $CONFIG;
    $base = rtrim((string)($CONFIG['base_url'] ?? ''), '/');
    if ($base === '' && !empty($_SERVER['HTTP_HOST'])) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $base = ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $dir;
    }
    return $base . '/' . ltrim($path, '/');
}

function normalize_email(string $e): string { return strtolower(trim($e)); }

function suppression_reason(string $email): ?string {
    $st = db()->prepare('SELECT reason FROM email_suppressions WHERE email = ?');
    $st->execute([normalize_email($email)]);
    return $st->fetchColumn() ?: null;
}
function suppress_email(string $email, string $reason, string $note = ''): void {
    db()->prepare('INSERT INTO email_suppressions (email, reason, note) VALUES (?,?,?) ON DUPLICATE KEY UPDATE reason = VALUES(reason), note = VALUES(note)')
        ->execute([normalize_email($email), $reason, mb_substr($note, 0, 255)]);
}

/**
 * Queue an email. $opts: send_after (DateTime string, server time), user_id, group_id, dedupe (unique key so the
 * same email is never queued twice), locale. Returns the outbox id, or null if it was a duplicate.
 */
function queue_email(string $to, string $name, string $template, array $data = [], array $opts = []): ?int {
    $st = db()->prepare('INSERT IGNORE INTO email_outbox (to_email, to_name, template, payload, locale, user_id, group_id, dedupe_key, send_after)
        VALUES (?,?,?,?,?,?,?,?,?)');
    $st->execute([normalize_email($to), mb_substr(clean_text($name, 100), 0, 100), $template, json_encode($data, JSON_UNESCAPED_UNICODE),
        $opts['locale'] ?? locale(), $opts['user_id'] ?? null, $opts['group_id'] ?? null, $opts['dedupe'] ?? null,
        $opts['send_after'] ?? date('Y-m-d H:i:s')]);
    return $st->rowCount() ? (int)db()->lastInsertId() : null;
}

/** Stateless unsubscribe link: the address plus a signature, so it can't be forged for someone else. */
function unsubscribe_sig(string $email): string {
    global $CONFIG;
    return substr(hash_hmac('sha256', 'unsub|' . normalize_email($email), (string)$CONFIG['install_key']), 0, 32);
}
function unsubscribe_url(string $email): string {
    return url('unsubscribe.php?e=' . rawurlencode(base64_encode(normalize_email($email))) . '&s=' . unsubscribe_sig($email));
}

/** Subject, HTML and text for a template. */
function render_email(string $template, array $data, string $toEmail, string $toName): array {
    $vars = ['name' => $toName ?: t('mail.friend')] + array_map(fn($v) => is_scalar($v) ? (string)$v : '', $data);
    $tt = fn(string $k) => ($s = t("mail.$template.$k", $vars)) === "mail.$template.$k" ? '' : $s;
    $subject = $tt('subject');
    $intro = $tt('intro');
    $paras = array_values(array_filter(array_map('trim', explode("\n\n", $tt('body')))));
    $after = array_values(array_filter(array_map('trim', explode("\n\n", $tt('after')))));
    $button = $tt('button'); $btnUrl = (string)($data['url'] ?? '');
    $unsub = unsubscribe_url($toEmail);
    $brand = brand();

    $text = ($intro ? "$intro\n\n" : '') . implode("\n\n", $paras) . ($button && $btnUrl ? "\n\n$button: $btnUrl" : '')
        . ($after ? "\n\n" . implode("\n\n", $after) : '')
        . "\n\n— $brand\n" . url() . "\n\n" . t('mail.footer_why') . "\n" . t('mail.footer_unsub') . ": $unsub\n";

    $p = fn($s) => '<p style="margin:0 0 16px;font-size:16px;line-height:1.55;color:#1f2347">' . nl2br(e($s)) . '</p>';
    $html = '<!doctype html><html lang="' . e(locale()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="color-scheme" content="light dark"><meta name="supported-color-schemes" content="light dark"><title>' . e($subject) . '</title>'
        . '<style>@media (prefers-color-scheme:dark){.card{background:#151a3a!important}.card p,.card h1{color:#eef1ff!important}.muted{color:#a9b1d6!important}}</style></head>'
        . '<body style="margin:0;padding:0;background:#0b1030;font-family:Segoe UI,Roboto,Helvetica,Arial,sans-serif">'
        . '<div style="display:none;max-height:0;overflow:hidden">' . e($intro ?: ($paras[0] ?? '')) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0b1030;padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">'
        . '<tr><td style="padding:8px 4px 18px;font-size:20px;font-weight:800;color:#ff4d6d">🎁 ' . e($brand) . '</td></tr>'
        . '<tr><td class="card" style="background:#ffffff;border-radius:16px;padding:28px 26px">'
        . ($intro ? '<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;color:#1f2347">' . e($intro) . '</h1>' : '')
        . implode('', array_map($p, $paras))
        . ($button && $btnUrl ? '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 20px"><tr><td style="border-radius:12px;background:#d63358">'
            . '<a href="' . e($btnUrl) . '" style="display:inline-block;padding:14px 26px;font-size:16px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:12px">' . e($button) . '</a></td></tr></table>'
            . '<p class="muted" style="margin:0 0 16px;font-size:12px;color:#6b7093;word-break:break-all">' . e(t('mail.button_fallback')) . ' ' . e($btnUrl) . '</p>' : '')
        . implode('', array_map($p, $after))
        . '</td></tr>'
        . '<tr><td style="padding:18px 6px;font-size:12px;line-height:1.5;color:#a9b1d6">' . e(t('mail.footer_why')) . '<br>'
        . '<a href="' . e($unsub) . '" style="color:#a9b1d6">' . e(t('mail.footer_unsub')) . '</a> · <a href="' . e(url()) . '" style="color:#a9b1d6">' . e($brand) . '</a>'
        . (site_setting_safe('legal_name') ? '<br>' . e(site_setting_safe('legal_name')) : '') . '</td></tr>'
        . '</table></td></tr></table></body></html>';
    return ['subject' => $subject, 'html' => $html, 'text' => $text, 'unsubscribe' => $unsub];
}

/** Hand one message to the configured driver. Throws on failure. */
function mail_send(string $to, string $toName, array $msg): void {
    global $CONFIG;
    $driver = $CONFIG['mail_driver'] ?? 'log';
    if ($driver === 'log') {   // local testing: write to storage/ instead of sending
        $dir = APP_ROOT . '/storage/mail'; if (!is_dir($dir)) mkdir($dir, 0700, true);
        $id = date('Ymd-His') . '-' . substr(md5($to . microtime()), 0, 6);
        file_put_contents("$dir/$id.html", $msg['html']);
        file_put_contents(APP_ROOT . '/storage/mail.log', json_encode(['at' => date('c'), 'to' => $to, 'subject' => $msg['subject'], 'file' => "$id.html", 'text' => $msg['text']], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
        return;
    }
    $m = new PHPMailer(true);
    $m->CharSet = 'UTF-8';
    if ($driver === 'smtp') {
        $m->isSMTP();
        $m->Host = (string)$CONFIG['smtp_host'];
        $m->Port = (int)($CONFIG['smtp_port'] ?? 587);
        $m->SMTPAuth = ($CONFIG['smtp_user'] ?? '') !== '';
        $m->Username = (string)($CONFIG['smtp_user'] ?? '');
        $m->Password = (string)($CONFIG['smtp_pass'] ?? '');
        $sec = $CONFIG['smtp_secure'] ?? 'tls';
        $m->SMTPSecure = $sec === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($sec === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
        $m->Timeout = 20;
    } else {
        $m->isMail();
    }
    $m->setFrom((string)$CONFIG['mail_from'], email_from_name());
    if ($support = site_setting_safe('support_email')) $m->addReplyTo($support);
    $m->addAddress($to, $toName);
    $m->Subject = $msg['subject'];
    $m->isHTML(true);
    $m->Body = $msg['html'];
    $m->AltBody = $msg['text'];
    // One-click unsubscribe (RFC 8058), required by Gmail and Yahoo for bulk senders.
    $m->addCustomHeader('List-Unsubscribe', '<' . $msg['unsubscribe'] . '>');
    $m->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
    $m->send();
}

/**
 * Send due emails. Safe to run from several places at once: rows are claimed first.
 * Returns ['sent' => n, 'failed' => n, 'skipped' => n].
 */
function process_outbox(int $limit = 50): array {
    $pdo = db();
    // Rows stuck in "sending" (a crashed run) go back to the queue after 15 minutes.
    $pdo->exec("UPDATE email_outbox SET status = 'queued', claim = NULL WHERE status = 'sending' AND claimed_at < NOW() - INTERVAL 15 MINUTE");
    $claim = bin2hex(random_bytes(10));
    $st = $pdo->prepare("UPDATE email_outbox SET status = 'sending', claim = ?, claimed_at = NOW() WHERE status = 'queued' AND send_after <= NOW() ORDER BY id LIMIT " . max(1, $limit));
    $st->execute([$claim]);
    $rows = $pdo->prepare('SELECT * FROM email_outbox WHERE claim = ? AND status = \'sending\' ORDER BY id');
    $rows->execute([$claim]);
    $done = $pdo->prepare("UPDATE email_outbox SET status = ?, sent_at = IF(? = 'sent', NOW(), sent_at), last_error = ?, attempts = attempts + ?, claim = NULL, send_after = ? WHERE id = ?");
    $r = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
    foreach ($rows->fetchAll() as $row) {
        $reason = suppression_reason($row['to_email']);
        if ($reason && !($reason === 'unsubscribed' && in_array($row['template'], ESSENTIAL_TEMPLATES, true))) {
            $done->execute(['suppressed', 'suppressed', $reason, 0, $row['send_after'], $row['id']]); $r['skipped']++; continue;
        }
        try {
            $msg = render_email($row['template'], json_decode($row['payload'], true) ?: [], $row['to_email'], $row['to_name']);
            mail_send($row['to_email'], $row['to_name'], $msg);
            $done->execute(['sent', 'sent', null, 1, $row['send_after'], $row['id']]); $r['sent']++;
        } catch (Throwable $t) {
            $attempts = (int)$row['attempts'] + 1;
            $final = $attempts >= 5;
            // Try again later: 2, 4, 8, 16 minutes.
            $next = date('Y-m-d H:i:s', time() + 60 * (2 ** $attempts));
            $done->execute([$final ? 'failed' : 'queued', 'x', mb_substr($t->getMessage(), 0, 500), 1, $next, $row['id']]);
            $r['failed']++;
            error_log('Email ' . $row['id'] . ' failed: ' . $t->getMessage());
        }
    }
    return $r;
}

/** Health check for the site owner: oldest email still waiting, in minutes (null when none). */
function outbox_oldest_wait(): ?int {
    $v = db()->query("SELECT TIMESTAMPDIFF(MINUTE, MIN(send_after), NOW()) FROM email_outbox WHERE status IN ('queued','sending') AND send_after <= NOW()")->fetchColumn();
    return $v === null || $v === false ? null : max(0, (int)$v);
}
