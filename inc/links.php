<?php
// Shop and affiliate links.
//
// Which link a Buy button uses, for a product and a country (the group's delivery country from Phase 3):
//   1. an active link saved for that product and country (superadmin → Products & links)
//   2. an active "worldwide" link saved for that product
//   3. a placeholder: a search for the product on that country's Amazon store (if placeholders are on)
//   4. nothing — the product shows without a Buy button
//
// Programs not joined yet are placeholders too: an Amazon link (saved or automatic) becomes an affiliate
// link as soon as a tracking ID for that Amazon store is entered under superadmin → Affiliate programs.
// The "Affiliate link" label and the disclosure only appear for links that really earn a commission.
require_once __DIR__ . '/countries.php';

/** Networks a saved link can belong to. 'affiliate' = the saved URL already carries your tracking code. */
const LINK_NETWORKS = [
    'direct'   => ['label' => 'Direct shop link (no program yet)', 'affiliate' => false],
    'amazon'   => ['label' => 'Amazon (tracking ID added automatically)', 'affiliate' => false],
    'flipkart' => ['label' => 'Flipkart Affiliate', 'affiliate' => true],
    'cuelinks' => ['label' => 'Cuelinks / EarnKaro (India)', 'affiliate' => true],
    'awin'     => ['label' => 'Awin', 'affiliate' => true],
    'cj'       => ['label' => 'CJ Affiliate', 'affiliate' => true],
    'impact'   => ['label' => 'Impact', 'affiliate' => true],
    'rakuten'  => ['label' => 'Rakuten Advertising', 'affiliate' => true],
    'other'    => ['label' => 'Other affiliate program', 'affiliate' => true],
];

/** Amazon store for each country. Countries without one have no automatic placeholder. */
const AMAZON_STORES = [
    'IN' => 'amazon.in', 'US' => 'amazon.com', 'GB' => 'amazon.co.uk', 'IE' => 'amazon.co.uk', 'CA' => 'amazon.ca',
    'AU' => 'amazon.com.au', 'DE' => 'amazon.de', 'AT' => 'amazon.de', 'FR' => 'amazon.fr', 'BE' => 'amazon.com.be',
    'ES' => 'amazon.es', 'PT' => 'amazon.es', 'IT' => 'amazon.it', 'NL' => 'amazon.nl', 'SE' => 'amazon.se', 'PL' => 'amazon.pl',
    'AE' => 'amazon.ae', 'SA' => 'amazon.sa', 'SG' => 'amazon.sg', 'JP' => 'amazon.co.jp', 'BR' => 'amazon.com.br',
    'MX' => 'amazon.com.mx', 'ZA' => 'amazon.co.za',
];

/** Tracking IDs per Amazon store, e.g. ['amazon.in' => 'mysite-21']. Empty until you join Amazon Associates. */
function amazon_tags(): array {
    $v = json_decode((string)setting('aff_amazon_tags', '{}'), true);
    return is_array($v) ? array_filter($v, fn($t) => is_string($t) && $t !== '') : [];
}
function amazon_store_of(string $url): ?string {
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $host = preg_replace('/^(www\.|smile\.)/', '', $host);
    return in_array($host, AMAZON_STORES, true) ? $host : null;
}

/** Link-conversion service (Skimlinks / Sovrn): placeholder until you join one. */
function conversion_service(): array {
    return [
        'provider' => (string)setting('aff_conversion_provider', ''),   // '', 'skimlinks' or 'sovrn'
        'id' => clean_text((string)setting('aff_conversion_id', ''), 80),
    ];
}

/** Placeholder links on? (Superadmin can turn them off.) */
function placeholder_links_on(): bool { return setting('aff_placeholders', '1') === '1'; }

/** Only http(s) URLs to another site. */
function valid_shop_url(string $url): bool {
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $p = parse_url($url);
    return in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) && !empty($p['host']);
}

/**
 * The URL a click finally goes to, and whether it earns a commission.
 * Returns ['url' => string, 'affiliate' => bool].
 */
function link_destination(string $url, string $network): array {
    // Amazon: add your tracking ID for that store, if you have one.
    if ($store = amazon_store_of($url)) {
        $tag = amazon_tags()[$store] ?? '';
        if ($tag === '') return ['url' => $url, 'affiliate' => false];
        $parts = parse_url($url); parse_str($parts['query'] ?? '', $q); $q['tag'] = $tag;
        $base = strtok($url, '?#');
        return ['url' => $base . '?' . http_build_query($q), 'affiliate' => true];
    }
    if (LINK_NETWORKS[$network]['affiliate'] ?? false) return ['url' => $url, 'affiliate' => true];
    // Plain shop link: route through a link-conversion service if one is set up.
    $cs = conversion_service();
    if ($cs['id'] !== '' && $cs['provider'] === 'skimlinks') return ['url' => 'https://go.skimresources.com/?id=' . rawurlencode($cs['id']) . '&url=' . rawurlencode($url), 'affiliate' => true];
    if ($cs['id'] !== '' && $cs['provider'] === 'sovrn') return ['url' => 'https://redirect.viglink.com?key=' . rawurlencode($cs['id']) . '&u=' . rawurlencode($url), 'affiliate' => true];
    return ['url' => $url, 'affiliate' => false];
}

/** Placeholder: search for the product on the country's Amazon store. */
function placeholder_url(array $product, string $country): ?string {
    $store = AMAZON_STORES[$country] ?? null;
    if (!$store || !placeholder_links_on()) return null;
    return 'https://www.' . $store . '/s?k=' . rawurlencode($product['name']);
}

/** Saved links for a country: product_id => link row (country match first, then worldwide). Cached per request. */
function saved_links_for(string $country): array {
    static $cache = [];
    if (!isset($cache[$country])) {
        $st = db()->prepare('SELECT * FROM product_links WHERE active = 1 AND (country = ? OR country IS NULL) ORDER BY (country IS NULL), id');
        $st->execute([$country]);
        $out = [];
        foreach ($st->fetchAll() as $r) if (!isset($out[$r['product_id']])) $out[$r['product_id']] = $r;
        $cache[$country] = $out;
    }
    return $cache[$country];
}

/**
 * The Buy button for a product in a country, or null.
 * Returns ['href' => go.php URL, 'affiliate' => bool, 'shop' => host].
 */
function buy_link(array $product, string $country, ?int $groupId = null): ?array {
    $saved = saved_links_for($country)[$product['id']] ?? null;
    $g = $groupId ? '&g=' . $groupId : '';
    if ($saved) {
        $d = link_destination($saved['url'], $saved['network']);
        return ['href' => 'go.php?l=' . (int)$saved['id'] . '&c=' . $country . $g, 'affiliate' => $d['affiliate'], 'shop' => shop_host($saved['url'])];
    }
    if ($url = placeholder_url($product, $country)) {
        $d = link_destination($url, 'amazon');
        return ['href' => 'go.php?p=' . rawurlencode($product['id']) . '&c=' . $country . $g, 'affiliate' => $d['affiliate'], 'shop' => shop_host($url)];
    }
    return null;
}

function shop_host(string $url): string {
    return preg_replace('/^www\./', '', strtolower((string)parse_url($url, PHP_URL_HOST)));
}

/** Is any link on the site able to earn a commission? Decides whether the footer disclosure shows. */
function affiliate_active(): bool {
    static $on = null;
    if ($on === null) {
        try {
            $networks = array_keys(array_filter(LINK_NETWORKS, fn($n) => $n['affiliate']));
            $in = implode(',', array_fill(0, count($networks), '?'));
            $st = db()->prepare("SELECT COUNT(*) FROM product_links WHERE active = 1 AND network IN ($in)");
            $st->execute($networks);
            $on = amazon_tags() || conversion_service()['id'] !== '' || (int)$st->fetchColumn() > 0;
        } catch (Throwable $t) { $on = false; }
    }
    return $on;
}

/** Visitor hash for the click log: changes every day and can't be traced back to a person. */
function visitor_hash(): string {
    global $CONFIG;
    $who = !empty($_SESSION['uid']) ? 'u' . $_SESSION['uid'] : 's' . session_id() . ($_SERVER['REMOTE_ADDR'] ?? '');
    return hash_hmac('sha256', $who . '|' . date('Y-m-d'), (string)($CONFIG['install_key'] ?? 'salt'));
}

/** Record a click. Old clicks (90+ days) are removed now and then. */
function log_click(?int $linkId, ?string $productId, string $country, ?int $groupId): void {
    db()->prepare('INSERT INTO link_clicks (link_id, product_id, group_id, country, visitor_hash) VALUES (?,?,?,?,?)')
        ->execute([$linkId, $productId, $groupId, $country ?: null, visitor_hash()]);
    if (random_int(1, 50) === 1) db()->exec('DELETE FROM link_clicks WHERE created_at < NOW() - INTERVAL 90 DAY');
}
