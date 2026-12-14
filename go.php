<?php
// Buy-button redirect. Only goes to links stored by the site owner (or the automatic Amazon placeholder
// for an existing product) — never to a URL taken from the request, so it can't be used as an open redirect.
//   go.php?l=LINK_ID&c=COUNTRY[&g=GROUP]   saved link
//   go.php?p=PRODUCT_ID&c=COUNTRY[&g=GROUP] placeholder search link
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalog.php';
require_login();

$country = country_code($_GET['c'] ?? '') ?: user_country(current_user());
$group = isset($_GET['g']) ? (int)$_GET['g'] : null;
$dest = null;

if (isset($_GET['l'])) {
    $st = db()->prepare('SELECT l.* FROM product_links l JOIN products p ON p.id = l.product_id WHERE l.id = ? AND l.active = 1 AND p.active = 1');
    $st->execute([(int)$_GET['l']]);
    if ($link = $st->fetch()) {
        $dest = link_destination($link['url'], $link['network'])['url'];
        log_click((int)$link['id'], $link['product_id'], $country, $group);
    }
} elseif (isset($_GET['p'])) {
    $p = product_index()[(string)$_GET['p']] ?? null;
    if ($p && ($url = placeholder_url($p, $country))) {
        $dest = link_destination($url, 'amazon')['url'];
        log_click(null, $p['id'], $country, $group);
    }
}

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (!$dest) { http_response_code(404); exit(t('go.not_found')); }
header('Location: ' . $dest, true, 302);
