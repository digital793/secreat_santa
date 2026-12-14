<?php
require_once __DIR__ . '/icons.php';
// Categories (colours and icons). Products live in the database since Phase 1:
// superadmin → Products & links. Product ids must stay stable once people have wishlisted them.
const CATEGORIES = [
    'clothing'  => ['Clothing',        '👕', '#ff4d6d', '#ff8fa3'],
    'gifts'     => ['Gifts',           '🎁', '#7b2ff7', '#f107a3'],
    'toys'      => ['Toys',            '🧸', '#ff9f1c', '#ffbf69'],
    'games'     => ['Games',           '🎮', '#3a86ff', '#8338ec'],
    'teddy'     => ['Teddy & Plush',   '🐻', '#c77dff', '#e0aaff'],
    'chocolate' => ['Chocolates',      '🍫', '#6f4518', '#bc8a5f'],
    'food'      => ['Food & Treats',   '🍪', '#f77f00', '#fcbf49'],
    'tech'      => ['Tech & Gadgets',  '🎧', '#00b4d8', '#48cae4'],
    'beauty'    => ['Beauty & Care',   '💄', '#ff006e', '#ff5ca8'],
    'home'      => ['Home & Decor',    '🕯️', '#2a9d8f', '#8ab17d'],
    'books'     => ['Books & Stationery','📚', '#264653', '#2a9d8f'],
    'fancy'     => ['Fancy & Fun',     '🦄', '#f72585', '#4cc9f0'],
    'sports'    => ['Sports & Fitness','⚽', '#06d6a0', '#118ab2'],
    'jewel'     => ['Jewellery & Watches','💍', '#b08968', '#e6ccb2'],
    'office'    => ['Work & Desk',      '💼', '#3d5a80', '#98c1d9'],
    'ethnic'    => ['Ethnic Wear',      '🥻', '#9d0208', '#e85d04'],
    'chennai'   => ['Chennai Specials', '☕', '#7f4f24', '#dda15e'],
    'experience'=> ['Experiences & Vouchers','🎟️', '#5a189a', '#9d4edd'],
    'wellness'  => ['Health & Wellness','🌿', '#2d6a4f', '#74c69d'],
];

const CAT_ICONS = ['clothing'=>'shirt','gifts'=>'gift','toys'=>'blocks','games'=>'gamepad','teddy'=>'bear','chocolate'=>'candy','food'=>'cookie','tech'=>'headphones','beauty'=>'drop','home'=>'lamp','books'=>'book','fancy'=>'wand','sports'=>'dumbbell','jewel'=>'gem','office'=>'briefcase','ethnic'=>'shirt','chennai'=>'coffee','experience'=>'ticket','wellness'=>'leaf'];

/** Photo URL for a product, or '' if no photo exists yet. */
function product_img(string $id): string {
    $f = __DIR__ . '/../assets/products/' . $id . '.jpg';
    return is_file($f) ? 'assets/products/' . $id . '.jpg?v=' . filemtime($f) : '';
}

require_once __DIR__ . '/links.php';

/** All active products: id => product (with category, band, photo and regions). Cached per request. */
function product_index(): array {
    static $idx = null;
    if ($idx === null) {
        $idx = [];
        $regions = [];
        foreach (db()->query('SELECT product_id, country FROM product_regions') as $r) $regions[$r['product_id']][] = $r['country'];
        foreach (db()->query('SELECT * FROM products WHERE active = 1 ORDER BY sort_order, id') as $i => $p) {
            if (!isset(CATEGORIES[$p['category']])) continue;
            $idx[$p['id']] = ['id' => $p['id'], 'name' => $p['name'], 'emoji' => $p['emoji'], 'tag' => $p['tag'], 'cat' => $p['category'],
                'band' => $p['price_band'], 'ref' => (int)$p['ref_price'], 'img' => product_img($p['id']), 'regions' => $regions[$p['id']] ?? []];
        }
    }
    return $idx;
}

/** Does the product make sense in this country? (No regions = everywhere.) */
function product_available(array $p, string $country): bool {
    return !$p['regions'] || in_array($country, $p['regions'], true);
}

/** Position of each product when sorted by price (for the store's sort menu; prices themselves are never shown). */
function price_ranks(): array {
    $list = product_index();
    uasort($list, fn($a, $b) => [BANDS_ORDER[$a['band']], $a['ref']] <=> [BANDS_ORDER[$b['band']], $b['ref']]);
    return array_flip(array_keys($list));
}
const BANDS_ORDER = ['budget' => 0, 'mid' => 1, 'premium' => 2];

/** The shopping country of a user: their own setting, else the site default. */
function user_country(?array $u): string {
    return country_code($u['country'] ?? '') ?: (country_code(site_setting('default_country')) ?: 'IN');
}

/**
 * A product card.
 * $buy: result of buy_link() to show a Buy button (used on other people's wishlists).
 * $currency: for the price-band label.
 */
function product_card(array $p, bool $inList = false, bool $interactive = true, int $priority = 0, ?array $buy = null, string $currency = 'INR'): string {
    [$cn, , $c1, $c2] = CATEGORIES[$p['cat']];
    $tag = $p['tag'] ? '<span class="tag">' . e($p['tag']) . '</span>' : '';
    $prio = $priority === 1 ? '<span class="prio">' . e(t('product.top_wish')) . '</span>' : '';
    $btn = $interactive
        ? '<button class="wish-btn ' . ($inList ? 'on' : '') . '" data-id="' . e($p['id']) . '" aria-label="' . e(t('product.toggle')) . '" aria-pressed="' . ($inList ? 'true' : 'false') . '">' . ($inList ? '♥' : '♡') . '</button>'
        : '';
    $buyHtml = '';
    if ($buy) {
        $buyHtml = '<div class="buy-row"><a class="btn buy sm" href="' . e($buy['href']) . '" target="_blank" rel="sponsored nofollow noopener">'
            . e(t('product.buy', ['shop' => $buy['shop']])) . '</a>'
            . ($buy['affiliate'] ? '<a class="aff-label" href="disclosure.php" title="' . e(t('aff.label_title')) . '">' . e(t('aff.label')) . '</a>' : '')
            . '</div>';
    }
    return '<article class="pcard" data-cat="' . e($p['cat']) . '" data-name="' . e(mb_strtolower($p['name'])) . '" style="--c1:' . $c1 . ';--c2:' . $c2 . '">'
        . '<div class="pimg">' . ($p['img'] ? '<img class="photo" src="' . e($p['img']) . '" alt="' . e($p['name']) . '" loading="lazy">' : '<span class="ph-icon">' . icon(CAT_ICONS[$p['cat']] ?? 'gift') . '</span>') . $tag . $btn . '</div>'
        . '<div class="pbody"><small>' . e($cn) . '</small><h4>' . e($p['name']) . '</h4>'
        . '<div class="prow"><b class="band" title="' . e(t('band.title')) . '">' . e(band_label($p['band'], $currency)) . '</b>' . $prio . '</div>' . $buyHtml . '</div></article>';
}
