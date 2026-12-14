<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalog.php';
require __DIR__ . '/inc/layout.php';
$me = require_login();

// Shopping country: decides price-band currency and which products are offered.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'country') {
    check_csrf();
    if ($c = country_code($_POST['country'] ?? '')) db()->prepare('UPDATE users SET country = ? WHERE id = ?')->execute([$c, $me['id']]);
    header('Location: wishlist.php'); exit;
}
$country = user_country($me);
$currency = country_currency($country);
$ranks = price_ranks();

$st = db()->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
$st->execute([$me['id']]);
$mine = array_flip($st->fetchAll(PDO::FETCH_COLUMN));

page_head(t('store.title'), $me, 'wish');
?>
<section class="store-hero glass">
  <div>
    <h1>🛍️ <?= strtr(e(t('store.heading', ['store' => '{store}'])), ['{store}' => '<span class="grad">' . e(t('store.heading_hl')) . '</span>']) ?></h1>
    <p class="muted"><?= e(t('store.intro')) ?></p>
  </div>
  <a href="#" class="cart-bubble" id="openDrawer" aria-label="<?= e(t('store.open_list')) ?>">♥ <b id="wishCount"><?= count($mine) ?></b></a>
</section>

<form method="post" class="country-pick">
  <?= csrf_field() ?><input type="hidden" name="action" value="country">
  <label><?= e(t('store.country')) ?>
    <select name="country" onchange="this.form.submit()"><?= country_options($country) ?></select></label>
  <noscript><button class="btn ghost sm"><?= e(t('common.save')) ?></button></noscript>
  <span class="muted small"><?= e(t('store.country_hint')) ?></span>
</form>

<div class="store-tools">
  <input type="search" id="search" placeholder="<?= e(t('store.search')) ?>" aria-label="<?= e(t('store.search')) ?>">
  <select id="sort" aria-label="<?= e(t('store.sort')) ?>">
    <option value=""><?= e(t('store.sort')) ?></option><option value="low"><?= e(t('store.sort_low')) ?></option><option value="high"><?= e(t('store.sort_high')) ?></option>
  </select>
</div>
<div class="chips" id="chips">
  <button class="chip active" data-cat="all"><?= icon('grid') ?> <?= e(t('store.all')) ?></button>
  <?php foreach (CATEGORIES as $k => $c): ?>
    <button class="chip" data-cat="<?= $k ?>" style="--c1:<?= $c[2] ?>;--c2:<?= $c[3] ?>"><?= icon(CAT_ICONS[$k] ?? 'sparkle') ?> <?= e($c[0]) ?></button>
  <?php endforeach; ?>
</div>

<div class="pgrid" id="store">
  <?php foreach (product_index() as $p): if (!product_available($p, $country) && !isset($mine[$p['id']])) continue; ?>
    <div class="pwrap" data-rank="<?= $ranks[$p['id']] ?? 0 ?>"><?= product_card($p, isset($mine[$p['id']]), true, 0, null, $currency) ?></div>
  <?php endforeach; ?>
</div>
<p class="center muted" id="noResults" hidden><?= e(t('store.no_results')) ?></p>

<aside class="drawer glass" id="drawer" aria-label="<?= e(t('store.drawer')) ?>">
  <div class="row-between"><h3><?= e(t('store.drawer')) ?></h3><button class="btn ghost sm" id="closeDrawer" aria-label="<?= e(t('store.close')) ?>">✕</button></div>
  <p class="muted small"><?= e(t('store.drawer_hint')) ?></p>
  <div id="drawerList"></div>
</aside>
<?php page_foot();
