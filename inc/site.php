<?php
// Site-wide settings the superadmin can change (superadmin.php → Site settings).
// Stored in the settings table; each change is recorded in settings_log.

/** Definitions: label key, default, max length, type. */
function site_setting_defs(): array {
    global $CONFIG;
    return [
        'brand_name'      => ['type' => 'text',  'max' => 40,  'required' => true, 'default' => (string)($CONFIG['app_name'] ?? 'Secret Santa')],
        'brand_highlight' => ['type' => 'text',  'max' => 40,  'required' => false, 'default' => 'Santa'],
        'email_from_name' => ['type' => 'text',  'max' => 60,  'required' => false, 'default' => ''],
        'support_email'   => ['type' => 'email', 'max' => 190, 'required' => false, 'default' => ''],
        'legal_name'      => ['type' => 'text',  'max' => 120, 'required' => false, 'default' => ''],
        'default_theme'   => ['type' => 'select', 'options' => ['aurora'], 'required' => true, 'default' => 'aurora'],
        'default_country' => ['type' => 'select', 'options' => array_keys(COUNTRIES), 'required' => true, 'default' => 'IN'],
    ];
}

/** Plain one-line text: no control characters or line breaks (safe for email headers), single spaces. */
function clean_text(string $s, int $max = 255): string {
    $s = preg_replace('/[\p{C}]+/u', ' ', $s) ?? '';
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    return mb_substr($s, 0, $max);
}

function site_setting(string $key): string {
    $def = site_setting_defs()[$key] ?? null;
    $default = $def['default'] ?? '';
    $v = setting($key);
    return ($v === null || $v === '') ? $default : $v;
}

/** A site setting, or '' when the database isn't reachable yet. */
function site_setting_safe(string $k): string { try { return site_setting($k); } catch (Throwable $t) { return ''; } }

/** The site's name as plain text. Use e(brand()) in HTML. */
function brand(): string {
    static $b = null;
    if ($b === null) {
        try { $b = clean_text(site_setting('brand_name'), 40); }
        catch (Throwable $t) { $b = ''; }   // database not reachable or not installed yet
        if ($b === '') $b = brand_fallback(false);
        $GLOBALS['__brand_loaded'] = $b;
    }
    return $b;
}

/** Brand without touching the database (error pages, early failures). */
function brand_fallback(bool $useLoaded = true): string {
    global $CONFIG;
    if ($useLoaded && !empty($GLOBALS['__brand_loaded'])) return $GLOBALS['__brand_loaded'];
    return clean_text((string)($CONFIG['app_name'] ?? 'Secret Santa'), 40) ?: 'Secret Santa';
}

/**
 * The brand as HTML with the highlighted part wrapped, e.g. Secret <span class="bn-hl">Santa</span>.
 * Each place styles it: the login hero colours the highlight, the header logo colours the rest.
 */
function brand_html(): string {
    $name = brand();
    try { $hl = clean_text(site_setting('brand_highlight'), 40); } catch (Throwable $t) { $hl = ''; }
    $pos = $hl !== '' ? mb_stripos($name, $hl) : false;
    if ($pos === false) return '<span class="bn-all">' . e($name) . '</span>';
    $before = mb_substr($name, 0, $pos);
    $mid = mb_substr($name, $pos, mb_strlen($hl));
    $after = mb_substr($name, $pos + mb_strlen($hl));
    $wrap = fn($s) => trim($s) === '' ? e($s) : '<span class="bn-rest">' . e($s) . '</span>';
    return $wrap($before) . '<span class="bn-hl">' . e($mid) . '</span>' . $wrap($after);
}

/** Sender name for emails (Phase 2): its own setting, or the brand. */
function email_from_name(): string {
    $n = clean_text(site_setting('email_from_name'), 60);
    return $n !== '' ? $n : brand();
}

/** Save one setting and record the change in settings_log (no-op if unchanged). */
function set_setting_logged(string $k, string $v, int $userId): void {
    $old = setting($k);
    if ($old === $v || ($old === null && $v === '')) return;
    set_setting($k, $v);
    db()->prepare('INSERT INTO settings_log (k, old_value, new_value, user_id) VALUES (?, ?, ?, ?)')->execute([$k, $old, $v, $userId]);
}

/**
 * Validate and save site settings. Returns a list of error keys (empty on success).
 * Every changed value is written to settings_log with who changed it.
 */
function save_site_settings(array $input, int $userId): array {
    $errors = []; $clean = [];
    foreach (site_setting_defs() as $k => $d) {
        $raw = (string)($input[$k] ?? '');
        if ($d['type'] === 'select') {
            $v = in_array($raw, $d['options'], true) ? $raw : $d['default'];
        } else {
            $v = clean_text($raw, $d['max']);
            if ($d['type'] === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = "site.err.$k";
        }
        if ($d['required'] && $v === '') $errors[] = "site.err.$k";
        $clean[$k] = $v;
    }
    if ($clean['brand_highlight'] !== '' && mb_stripos($clean['brand_name'], $clean['brand_highlight']) === false) $errors[] = 'site.err.brand_highlight';
    if ($errors) return array_values(array_unique($errors));

    $pdo = db();
    $log = $pdo->prepare('INSERT INTO settings_log (k, old_value, new_value, user_id) VALUES (?, ?, ?, ?)');
    $pdo->beginTransaction();
    try {
        foreach ($clean as $k => $v) {
            $old = setting($k);
            if ($old === $v || ($old === null && $v === site_setting_defs()[$k]['default'])) continue;
            set_setting($k, $v);
            $log->execute([$k, $old, $v, $userId]);
        }
        $pdo->commit();
    } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
    return [];
}
