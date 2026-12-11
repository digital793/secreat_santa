<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalog.php';
require __DIR__ . '/inc/layout.php';
$me = require_login();

$st = db()->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
$st->execute([$me['id']]);
$mine = array_flip($st->fetchAll(PDO::FETCH_COLUMN));

page_head('Wish Store', $me, 'wish');
?>
<section class="store-hero glass">
  <div>
    <h1>🛍️ The <span class="grad">Wish Store</span></h1>
    <p class="muted">Tap ♡ on anything you'd love to unwrap. Your Secret Santa sees your list (not who you are 😉).</p>
  </div>
  <a href="#" class="cart-bubble" id="openDrawer">♥ <b id="wishCount"><?= count($mine) ?></b></a>
</section>

<div class="store-tools">
  <input type="search" id="search" placeholder="🔍 Search teddy, chocolate, hoodie…">
  <select id="sort">
    <option value="">Sort: Featured</option><option value="low">Price: Low → High</option><option value="high">Price: High → Low</option>
  </select>
</div>
<div class="chips" id="chips">
  <button class="chip active" data-cat="all"><?= icon('grid') ?> All</button>
  <?php foreach (CATEGORIES as $k => $c): ?>
    <button class="chip" data-cat="<?= $k ?>" style="--c1:<?= $c[2] ?>;--c2:<?= $c[3] ?>"><?= icon(CAT_ICONS[$k] ?? 'sparkle') ?> <?= e($c[0]) ?></button>
  <?php endforeach; ?>
</div>

<div class="pgrid" id="store">
  <?php foreach (product_index() as $p): ?>
    <div class="pwrap" data-price="<?= $p['price'] ?>"><?= product_card($p, isset($mine[$p['id']])) ?></div>
  <?php endforeach; ?>
</div>
<p class="center muted" id="noResults" hidden>No gifts match that search 🎅</p>

<aside class="drawer glass" id="drawer">
  <div class="row-between"><h3>💝 My Wishlist</h3><button class="btn ghost sm" id="closeDrawer">✕</button></div>
  <p class="muted small">Tap ⭐ to mark your top wish.</p>
  <div id="drawerList"></div>
</aside>
<?php page_foot();
