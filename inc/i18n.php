<?php
// Wording lives in lang/<locale>.php. Use t('key', ['name' => 'Priya']) in pages.
// {brand} is filled in automatically and is never translated.

/** Current locale. Phase 0: one site-wide locale from config.php (default 'en'). */
function locale(): string {
    global $CONFIG;
    $l = preg_replace('/[^a-z_-]/i', '', (string)($CONFIG['locale'] ?? 'en'));
    return is_file(APP_ROOT . "/lang/$l.php") ? $l : 'en';
}

function lang_strings(string $locale): array {
    static $cache = [];
    if (!isset($cache[$locale])) {
        $f = APP_ROOT . "/lang/$locale.php";
        $cache[$locale] = is_file($f) ? (require $f) : [];
    }
    return $cache[$locale];
}

/** Translate a key. Falls back to English, then to the key itself so a missing string is easy to spot. */
function t(string $key, array $vars = []): string {
    $s = lang_strings(locale())[$key] ?? lang_strings('en')[$key] ?? $key;
    if (str_contains($s, '{brand}') && !isset($vars['brand'])) $vars['brand'] = brand_fallback();
    if ($vars) {
        $rep = [];
        foreach ($vars as $k => $v) $rep['{' . $k . '}'] = (string)$v;
        $s = strtr($s, $rep);
    }
    return $s;
}

/** Text direction for the current locale ('ltr' or 'rtl'), set in each language file. */
function text_dir(): string {
    return (lang_strings(locale())['_dir'] ?? 'ltr') === 'rtl' ? 'rtl' : 'ltr';
}

/** Strings the browser script needs, sent once per page as JSON. */
function js_strings(): array {
    $out = [];
    foreach (lang_strings('en') as $k => $_) if (str_starts_with($k, 'js.')) $out[substr($k, 3)] = t($k);
    return $out;
}
