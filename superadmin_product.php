<?php
// Site owner: one product — details, where it's offered, and its shop/affiliate links per country.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalog.php';
require __DIR__ . '/inc/layout.php';
$me = require_superadmin();
$pdo = db();

$id = (string)($_GET['id'] ?? $_POST['id'] ?? '');
$st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([$id]);
$product = $st->fetch();
if (!$product) { flash(t('prod.not_found'), 'err'); header('Location: superadmin_products.php'); exit; }
$back = 'superadmin_product.php?id=' . urlencode($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    $lid = (int)($_POST['link_id'] ?? 0);
    $own = fn() => (function () use ($pdo, $lid, $id) { $s = $pdo->prepare('SELECT COUNT(*) FROM product_links WHERE id = ? AND product_id = ?'); $s->execute([$lid, $id]); return (int)$s->fetchColumn() === 1; })();
    switch ($a) {
        case 'details':
            $name = clean_text((string)($_POST['name'] ?? ''), 120);
            $cat = isset(CATEGORIES[$_POST['category'] ?? '']) ? $_POST['category'] : $product['category'];
            $band = in_array($_POST['band'] ?? '', BANDS, true) ? $_POST['band'] : $product['price_band'];
            if (mb_strlen($name) < 2) { flash(t('prod.err_add'), 'err'); break; }
            $pdo->prepare('UPDATE products SET name = ?, category = ?, price_band = ?, tag = ?, emoji = ?, active = ? WHERE id = ?')
                ->execute([$name, $cat, $band, clean_text((string)($_POST['tag'] ?? ''), 40), clean_text((string)($_POST['emoji'] ?? ''), 8), isset($_POST['active']) ? 1 : 0, $id]);
            $pdo->prepare('DELETE FROM product_regions WHERE product_id = ?')->execute([$id]);
            $ins = $pdo->prepare('INSERT IGNORE INTO product_regions (product_id, country) VALUES (?, ?)');
            foreach ((array)($_POST['regions'] ?? []) as $c) if (isset(COUNTRIES[$c])) $ins->execute([$id, $c]);
            flash(t('prod.saved')); break;
        case 'add_link':
        case 'edit_link':
            $url = trim((string)($_POST['url'] ?? ''));
            $network = isset(LINK_NETWORKS[$_POST['network'] ?? '']) ? $_POST['network'] : 'direct';
            $country = country_code($_POST['country'] ?? '') ?: null;
            if (!valid_shop_url($url) || strlen($url) > 2000) { flash(t('prod.err_url'), 'err'); break; }
            if ($network === 'direct' && amazon_store_of($url)) $network = 'amazon';
            $note = clean_text((string)($_POST['note'] ?? ''), 255);
            if ($a === 'add_link') {
                $pdo->prepare('INSERT INTO product_links (product_id, network, country, url, note, created_by, last_checked) VALUES (?,?,?,?,?,?,CURDATE())')
                    ->execute([$id, $network, $country, $url, $note, $me['id']]);
                flash(t('prod.link_added'));
            } elseif ($own()) {
                $pdo->prepare('UPDATE product_links SET network = ?, country = ?, url = ?, note = ? WHERE id = ?')->execute([$network, $country, $url, $note, $lid]);
                flash(t('prod.link_saved'));
            }
            break;
        case 'toggle_link':
            if ($own()) $pdo->prepare('UPDATE product_links SET active = 1 - active WHERE id = ?')->execute([$lid]);
            break;
        case 'checked_link':
            if ($own()) $pdo->prepare('UPDATE product_links SET last_checked = CURDATE() WHERE id = ?')->execute([$lid]);
            flash(t('prod.link_checked')); break;
        case 'delete_link':
            if ($own()) $pdo->prepare('DELETE FROM product_links WHERE id = ?')->execute([$lid]);
            flash(t('prod.link_deleted'), 'warn'); break;
    }
    header('Location: ' . $back); exit;
}

$regions = $pdo->prepare('SELECT country FROM product_regions WHERE product_id = ?'); $regions->execute([$id]);
$regions = $regions->fetchAll(PDO::FETCH_COLUMN);
$links = $pdo->prepare('SELECT l.*, (SELECT COUNT(*) FROM link_clicks c WHERE c.link_id = l.id AND c.created_at > NOW() - INTERVAL 30 DAY) clicks30
    FROM product_links l WHERE l.product_id = ? ORDER BY (l.country IS NULL), l.country, l.id');
$links->execute([$id]); $links = $links->fetchAll();
$phClicks = $pdo->prepare('SELECT COUNT(*) FROM link_clicks WHERE product_id = ? AND link_id IS NULL AND created_at > NOW() - INTERVAL 30 DAY');
$phClicks->execute([$id]); $phClicks = (int)$phClicks->fetchColumn();
$p = ['id' => $id, 'name' => $product['name']];

page_head(t('prod.edit_title', ['name' => $product['name']]), $me, 'super');
?>
<section class="welcome"><h1><?= icon('sparkle') ?> <span class="grad"><?= e($product['name']) ?></span> <code><?= e($id) ?></code></h1>
  <p><a href="superadmin_products.php"><?= e(t('prod.back')) ?></a></p></section>
<?php super_nav('superadmin_products.php'); ?>

<div class="grid-2">
  <section class="glass">
    <h2><?= e(t('prod.details')) ?></h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="action" value="details">
      <label><?= e(t('prod.name')) ?><input name="name" required maxlength="120" value="<?= e($product['name']) ?>"></label>
      <label><?= e(t('prod.category')) ?><select name="category"><?php foreach (CATEGORIES as $k => $c): ?><option value="<?= $k ?>" <?= $k === $product['category'] ? 'selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?></select></label>
      <label><?= e(t('prod.col_band')) ?><select name="band"><?php foreach (BANDS as $b): ?><option value="<?= $b ?>" <?= $b === $product['price_band'] ? 'selected' : '' ?>><?= e(t('band.' . $b)) ?> (<?= e(band_label($b, 'INR')) ?> · <?= e(band_label($b, 'USD')) ?>)</option><?php endforeach; ?></select></label>
      <label><?= e(t('prod.tag')) ?><input name="tag" maxlength="40" value="<?= e($product['tag']) ?>"></label>
      <label><?= e(t('prod.emoji')) ?><input name="emoji" maxlength="8" value="<?= e($product['emoji']) ?>"></label>
      <label><?= e(t('prod.regions')) ?>
        <select name="regions[]" multiple size="6"><?= str_replace('<option value=""', '<option disabled value=""', country_options('')) ?></select>
        <small class="hint"><?= e(t('prod.regions_hint')) ?> <?= $regions ? e(t('prod.regions_now', ['list' => implode(', ', array_map('country_name', $regions))])) : '' ?></small></label>
      <label class="check"><input type="checkbox" name="active" <?= $product['active'] ? 'checked' : '' ?>> <?= e(t('prod.active')) ?></label>
      <button class="btn primary"><?= e(t('common.save')) ?></button>
    </form>
    <script>/* mark current regions */ (() => { const s = document.querySelector('select[name="regions[]"]'); const cur = <?= json_encode($regions) ?>; [...s.options].forEach(o => o.selected = cur.includes(o.value)); })();</script>
  </section>

  <section class="glass">
    <h2><?= e(t('prod.links')) ?></h2>
    <p class="muted small"><?= e(t('prod.links_help')) ?></p>
    <?php foreach ($links as $l): $d = link_destination($l['url'], $l['network']); ?>
      <details class="link-row <?= $l['active'] ? '' : 'dim' ?>">
        <summary>
          <b><?= e($l['country'] ? country_name($l['country']) : t('country.worldwide')) ?></b>
          <span class="pill"><?= e(LINK_NETWORKS[$l['network']]['label'] ?? $l['network']) ?></span>
          <?= $d['affiliate'] ? '<span class="pill ok">' . e(t('aff.earning')) . '</span>' : '<span class="pill">' . e(t('aff.no_commission')) . '</span>' ?>
          <span class="muted small"><?= e(shop_host($l['url'])) ?> · <?= e(t('prod.clicks30', ['n' => (int)$l['clicks30']])) ?><?= $l['last_checked'] ? ' · ' . e(t('prod.checked_on', ['date' => date('d M Y', strtotime($l['last_checked']))])) : '' ?></span>
        </summary>
        <form method="post" class="link-form">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="link_id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="action" value="edit_link">
          <?php link_fields($l); ?>
          <div class="row"><button class="btn primary sm"><?= e(t('common.save')) ?></button>
            <button class="btn ghost sm" name="action" value="checked_link"><?= e(t('prod.mark_checked')) ?></button>
            <button class="btn ghost sm" name="action" value="toggle_link"><?= e(t($l['active'] ? 'prod.disable' : 'prod.enable')) ?></button>
            <button class="btn danger sm" name="action" value="delete_link" onclick="return confirm(<?= e(json_encode(t('prod.confirm_delete'))) ?>)"><?= e(t('prod.delete')) ?></button>
            <a class="btn ghost sm" href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(t('prod.open')) ?></a></div>
        </form>
      </details>
    <?php endforeach; ?>
    <?php if (!$links): ?><p class="muted"><?= e(t('prod.no_links')) ?></p><?php endif; ?>
    <p class="muted small"><?= e(t('prod.placeholder_now', ['n' => $phClicks])) ?>
      <?php if ($ph = placeholder_url($p, user_country($me))): ?><a href="<?= e($ph) ?>" target="_blank" rel="noopener noreferrer"><?= e(shop_host($ph)) ?></a><?php endif; ?></p>

    <h3><?= e(t('prod.add_link')) ?></h3>
    <form method="post" class="link-form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= e($id) ?>"><input type="hidden" name="action" value="add_link">
      <?php link_fields(['network' => 'direct', 'country' => 'IN', 'url' => '', 'note' => '']); ?>
      <button class="btn primary sm"><?= e(t('prod.add_link_btn')) ?></button>
    </form>
  </section>
</div>
<?php
function link_fields(array $l): void { ?>
  <label><?= e(t('prod.url')) ?><input type="url" name="url" required maxlength="2000" value="<?= e($l['url']) ?>" placeholder="https://www.amazon.in/dp/…"></label>
  <div class="grid-2 tight">
    <label><?= e(t('prod.country')) ?><select name="country"><?= country_options((string)($l['country'] ?? ''), true) ?></select></label>
    <label><?= e(t('prod.network')) ?><select name="network"><?php foreach (LINK_NETWORKS as $k => $n): ?><option value="<?= $k ?>" <?= $k === $l['network'] ? 'selected' : '' ?>><?= e($n['label']) ?></option><?php endforeach; ?></select></label>
  </div>
  <label><?= e(t('prod.note')) ?><input name="note" maxlength="255" value="<?= e($l['note']) ?>"></label>
<?php }
page_foot();
