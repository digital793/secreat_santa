<?php
// Signing in: passwords (optional), one-time email links, and "stay logged in" for 60 days.

const LOGIN_LINK_MINUTES = 30;
const REMEMBER_DAYS = 60;
const REMEMBER_COOKIE = 'ss_remember';

function cookie_secure(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Start a fresh session for this user; optionally remember the device. */
function login_user(int $userId, bool $remember = true): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $userId;
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$userId]);
    if ($remember) remember_issue($userId);
}

function logout_user(): void {
    remember_forget();
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

/* ---------- Remember me (selector:validator, the validator is stored hashed and rotated on every use) ---------- */

function remember_issue(int $userId): void {
    $sel = bin2hex(random_bytes(12));
    $val = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at) VALUES (?,?,?, NOW() + INTERVAL ' . REMEMBER_DAYS . ' DAY)')
        ->execute([$userId, $sel, hash('sha256', $val)]);
    remember_cookie("$sel:$val", time() + REMEMBER_DAYS * 86400);
}
function remember_cookie(string $value, int $expires): void {
    if (headers_sent()) return;
    setcookie(REMEMBER_COOKIE, $value, ['expires' => $expires, 'path' => '/', 'secure' => cookie_secure(), 'httponly' => true, 'samesite' => 'Lax']);
}

/** Called by current_user() when there is no session: log in from the cookie if it is valid. */
function remember_login(): ?int {
    $c = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $c, $m)) return null;
    $st = db()->prepare('SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()');
    $st->execute([$m[1]]);
    $row = $st->fetch();
    if (!$row || !hash_equals($row['validator_hash'], hash('sha256', $m[2]))) {
        // A known selector with a wrong validator means the cookie was copied: end that remembered login.
        if ($row) db()->prepare('DELETE FROM remember_tokens WHERE id = ?')->execute([$row['id']]);
        remember_cookie('', time() - 3600);
        return null;
    }
    db()->prepare('DELETE FROM remember_tokens WHERE id = ?')->execute([$row['id']]);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$row['user_id'];
    remember_issue((int)$row['user_id']);
    return (int)$row['user_id'];
}

function remember_forget(): void {
    $c = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (preg_match('/^([a-f0-9]{24}):/', $c, $m)) {
        try { db()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$m[1]]); } catch (Throwable $t) {}
    }
    remember_cookie('', time() - 3600);
}

/** Log out every device (after a password change, for example). */
function forget_all_devices(int $userId): void {
    db()->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
}

/* ---------- One-time email links ---------- */

/** Create a one-time token. Only its hash is stored; the raw token goes in the emailed link. */
function issue_token(string $purpose, string $email, ?int $userId, array $data = [], int $minutes = LOGIN_LINK_MINUTES): string {
    $raw = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    db()->prepare('INSERT INTO login_tokens (user_id, email, purpose, token_hash, data, expires_at) VALUES (?,?,?,?,?, NOW() + INTERVAL ' . (int)$minutes . ' MINUTE)')
        ->execute([$userId, normalize_email($email), $purpose, hash('sha256', $raw), $data ? json_encode($data) : null]);
    return $raw;
}

/** Look up a token without using it (for the "click to continue" page). */
function peek_token(string $raw, string $purpose): ?array {
    if (!preg_match('/^[A-Za-z0-9_-]{30,60}$/', $raw)) return null;
    $st = db()->prepare('SELECT * FROM login_tokens WHERE token_hash = ? AND purpose = ? AND used_at IS NULL AND expires_at > NOW()');
    $st->execute([hash('sha256', $raw), $purpose]);
    return $st->fetch() ?: null;
}

/** Use a token exactly once. Returns the row, or null if missing, used or expired. */
function consume_token(string $raw, string $purpose): ?array {
    $row = peek_token($raw, $purpose);
    if (!$row) return null;
    $st = db()->prepare('UPDATE login_tokens SET used_at = NOW() WHERE id = ? AND used_at IS NULL');
    $st->execute([$row['id']]);
    if ($st->rowCount() !== 1) return null;   // someone else used it a moment ago
    $row['data'] = $row['data'] ? (json_decode($row['data'], true) ?: []) : [];
    return $row;
}

/** Simple rate limit for emailed links: at most $max per address per hour. */
function token_rate_ok(string $email, string $purpose, int $max = 5): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM login_tokens WHERE email = ? AND purpose = ? AND created_at > NOW() - INTERVAL 1 HOUR');
    $st->execute([normalize_email($email), $purpose]);
    return (int)$st->fetchColumn() < $max;
}

/** Email a login link, if the address belongs to an active account. Callers always show the same message. */
function send_login_link(string $email, string $next = ''): void {
    $email = normalize_email($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !token_rate_ok($email, 'login')) return;
    $st = db()->prepare('SELECT * FROM users WHERE email = ? AND active = 1');
    $st->execute([$email]);
    $u = $st->fetch();
    if (!$u) return;
    $raw = issue_token('login', $email, (int)$u['id'], $next !== '' ? ['next' => $next] : []);
    queue_email($email, $u['name'], 'login_link', ['url' => url('login.php?t=' . $raw), 'minutes' => LOGIN_LINK_MINUTES],
        ['user_id' => (int)$u['id'], 'locale' => $u['locale'] ?: locale()]);
    send_now_if_possible();
}

/** Email a "confirm your address" link to a new account. */
function send_verify_link(array $u): void {
    if (!token_rate_ok($u['email'], 'verify', 3)) return;
    $raw = issue_token('verify', $u['email'], (int)$u['id'], [], 60 * 48);
    queue_email($u['email'], $u['name'], 'verify_email', ['url' => url('login.php?t=' . $raw . '&v=1')], ['user_id' => (int)$u['id']]);
    send_now_if_possible();
}

/**
 * Login links can't wait for the next cron run: try to send right away (a few seconds at most).
 * If it fails, the cron job retries it.
 */
function send_now_if_possible(): void {
    try { process_outbox(5); } catch (Throwable $t) { error_log('Immediate send failed: ' . $t->getMessage()); }
}

/** Only allow redirects to pages on this site (no "//evil.com", no schemes). */
function safe_next(string $next): string {
    return preg_match('#^[a-z0-9_]+\.php(\?[A-Za-z0-9_\-=&%.]*)?$#', $next) ? $next : 'dashboard.php';
}
