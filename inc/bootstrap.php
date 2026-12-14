<?php
declare(strict_types=1);

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
if (PHP_SAPI !== 'cli') session_start();

const APP_ROOT = __DIR__ . '/..';
const PASSWORD_MIN = 8;   // one minimum for every password form

// SS_CONFIG lets a staging copy or a test run use a different config file.
$cfgFile = getenv('SS_CONFIG') ?: APP_ROOT . '/config.php';
if (!file_exists($cfgFile)) {
    http_response_code(500);
    exit('Missing config.php — copy config.sample.php to config.php and fill in your database details, then open install.php.');
}
$CONFIG = require $cfgFile;

if (is_file(APP_ROOT . '/vendor/autoload.php')) require APP_ROOT . '/vendor/autoload.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/site.php';
require __DIR__ . '/countries.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/auth.php';

// Turn database problems into a readable message instead of a blank "HTTP 500".
set_exception_handler(function (Throwable $t) {
    error_log((string)$t);
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $t->getMessage() . PHP_EOL); exit(1); }
    http_response_code(500);
    $msg = t('error.generic');
    if ($t instanceof PDOException) {
        $info = $t->errorInfo[1] ?? 0; $code = (string)$t->getCode();
        if ($code === '42S02' || $info == 1146) $msg = t('error.not_installed');
        elseif ($info == 1045 || $info == 1044 || str_contains($t->getMessage(), '1045')) $msg = t('error.db_login');
        elseif ($info == 2002 || str_contains($t->getMessage(), '2002')) $msg = t('error.db_host');
    }
    $brand = htmlspecialchars(brand_fallback());
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $brand . '</title>'
       . '<body style="font-family:system-ui;background:#070b1f;color:#eef1ff;display:grid;place-items:center;min-height:100vh;margin:0;padding:1rem">'
       . '<div style="max-width:480px;padding:2rem;border:1px solid #ffffff24;border-radius:16px;background:#ffffff0d"><h2 style="margin-top:0">' . $brand . '</h2><p>' . htmlspecialchars($msg) . '</p></div>';
});
date_default_timezone_set($CONFIG['timezone'] ?? 'UTC');

function db(): PDO {
    static $pdo = null;
    global $CONFIG;
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host={$CONFIG['db_host']};dbname={$CONFIG['db_name']};charset=utf8mb4",
            $CONFIG['db_user'], $CONFIG['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** URL of a file in assets/ with a cache-busting version. */
function asset(string $path): string {
    $f = APP_ROOT . '/assets/' . $path;
    return 'assets/' . $path . (is_file($f) ? '?v=' . filemtime($f) : '');
}

/** 'production' (default), 'staging' or 'local'. */
function app_env(): string {
    global $CONFIG;
    $env = (string)($CONFIG['env'] ?? 'production');
    return in_array($env, ['production', 'staging', 'local'], true) ? $env : 'production';
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf(): void {
    $t = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!hash_equals(csrf(), $t)) { http_response_code(403); exit(t('error.csrf')); }
}

function current_user(): ?array {
    if (empty($_SESSION['uid'])) {
        // No session: try the 60-day "stay logged in" cookie (ignored until the database update has run).
        if (PHP_SAPI === 'cli' || empty($_COOKIE[REMEMBER_COOKIE])) return null;
        try { if (!remember_login()) return null; } catch (PDOException $e) { return null; }
    }
    static $u = false;
    if ($u === false) {
        $st = db()->prepare('SELECT * FROM users WHERE id = ? AND active = 1');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch() ?: null;
        if (!$u) unset($_SESSION['uid']);
    }
    return $u;
}
function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: index.php'); exit; }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if (!$u['is_admin']) { header('Location: dashboard.php'); exit; }
    return $u;
}
/** The site owner. Separate from group admins (who arrive in Phase 3). */
function is_superadmin(?array $u): bool { return !empty($u['is_superadmin']); }
function require_superadmin(): array {
    $u = require_login();
    if (!is_superadmin($u)) { header('Location: dashboard.php'); exit; }
    return $u;
}

/** All rows of the settings table, read once per request. */
function settings_cache(?array $replace = null): array {
    static $all = null;
    if ($replace !== null) $all = $replace;
    if ($all === null) $all = db()->query('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $all;
}
function setting(string $key, ?string $default = null): ?string {
    $v = settings_cache()[$key] ?? null;
    return $v === null ? $default : (string)$v;
}
function set_setting(string $key, string $value): void {
    db()->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)')->execute([$key, $value]);
    $all = settings_cache(); $all[$key] = $value; settings_cache($all);
}

/** Has the admin-defined reveal moment passed? */
function is_revealed(): bool {
    $r = setting('reveal_date');
    return $r && time() >= strtotime($r);
}

function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

function avatar_color(string $name): string {
    $h = crc32($name) % 360;
    return "hsl($h 80% 60%)";
}
function initials(string $name): string {
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(mb_substr($p[0] ?? '?', 0, 1) . (isset($p[1]) ? mb_substr($p[1], 0, 1) : ''));
}

/** Only company emails may register or log in. Set 'allowed_email_domain' in config.php ('' = allow any). */
function allowed_domain(): string {
    global $CONFIG;
    return strtolower(trim((string)($CONFIG['allowed_email_domain'] ?? 'cloutgency.com'), " @"));
}
function email_allowed(string $email): bool {
    $d = allowed_domain();
    return $d === '' || str_ends_with(strtolower($email), '@' . $d);
}
