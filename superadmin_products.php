<?php
// Site owner: product catalogue overview, search, and adding products.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/catalog.php';
require __DIR__ . '/inc/layout.php';
$me = require_superadmin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    check_csrf();
    $cat = (string)($_POST['category'] ?? '');
    $name = clean_text((string)($_POST['name'] ?? ''), 120);
    $band = in_array($_POST['band'] ?? '', BANDS, true) ? $_POST['band'] : 'mid';
    if (!isset(CATEGORIES[$cat]) || mb_strlen($name) < 2) { flash(t('prod.err_add'), 'err'); header('Location: superadmin_products.php'); exit; }
    // New id: category prefix + next number, e.g. "cl11". Ids never change once created.
    $prefix = substr(preg_replace('/[^a-z]/', '', $cat), 0, 2);
    $n = 1; $ids = $pdo->query('SELECT id FROM products')->fetchAll(PDO::FETCH_COLUMN);
    while (in_array($prefix . $n, $ids, true)) $n++;
    $id = $prefix . $n;
    $order = (int)$pdo->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM products')->fetchColumn();
    $pdo->prepare('INSERT INTO products (id, category, name, emoji, tag, price_band, sort_order) VALUES (?,?,?,?,?,?,?)')
        ->execute([$id, $cat, $name, '', clean_text((string)($_POST['tag'] ?? ''), 40), $band, $order]);
    flash(t('prod.added', ['id' => $id])); header('Location: superadmin_product.php?id=' . urlencode($id)); exit;
}

$q = clean_text((string)($_GET['q'] ?? ''), 60);
$cat = isset(CATEGORIES[$_GET['cat'] ?? '']) ? $_GET['cat'] : '';
$filter = in_array($_GET['f'] ?? '', ['nolinks', 'inactive', 'affiliate'], true) ? $_GET['f'] : '';
$where = ['1=1']; $args = [];
if ($q !== '') { $where[] = '(p.name LIKE ? OR p.id = ?)'; $args[] = "%$q%"; $args[] = $q; }
if ($cat !== '') { $where[] = 'p.category = ?'; $args[] = $cat; }
if ($filter === 'inactive') $where[] = 'p.active = 0';
$st = $pdo->prepare('SELECT p.*,
    (SELECT COUNT(*) FROM product_links l WHERE l.product_id = p.id AND l.active = 1) AS links,
    (SELECT COUNT(*) FROM product_links l WHERE l.product_id = p.id AND l.active = 1 AND l.network <> \'direct\' AND l.network <> \'amazon\') AS aff_links,
    (SELECT GROUP_CONCAT(DISTINCT COALESCE(l.country, \'*\') ORDER BY l.country SEPARATOR \' \') FROM product_links l WHERE l.product_id = p.id AND l.active = 1) AS countries,
    (SELECT COUNT(*) FROM link_clicks c WHERE c.product_id = p.id AND c.created_at > NOW() - INTERVAL 30 DAY) AS clicks30,
    (SELECT GROUP_CONCAT(r.country SEPARATOR \' \') FROM product_regions r WHERE r.product_id = p.id) AS regions
    FROM products p WHERE ' . implode(' AND ', $where) . ' ORDER BY p.sort_order, p.id');
$st->execute($args);
$rows = $st->fetchAll();
if ($filter === 'nolinks') $rows = array_filter($rows, fn($r) => !$r['links']);
if ($filter === 'affiliate') $rows = array_filter($rows, fn($r) => $r['aff_links'] > 0);
$totals = $pdo->query('SELECT COUNT(*) total, SUM(active) active FROM products')->fetch();
$linkTotal = (int)$pdo->query('SELECT COUNT(*) FROM product_links WHERE active = 1')->fetchColumn();

page_head(t('prod.title'), $me, 'super');
?>
<section class="welcome"><h1><?= icon('sparkle') ?> <span class="grad"><?= e(t('prod.title')) ?></span></h1>
  <p class="muted"><?= e(t('prod.intro', ['products' => (int)$totals['active'], 'links' => $linkTotal])) ?></p></section>
<?php super_nav('superadmin_products.php'); ?>

<section class="glass">
  <form method="get" class="filter-row">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('prod.search')) ?>" aria-label="<?= e(t('prod.search')) ?>">
    <select name="cat" aria-label="<?= e(t('prod.category')) ?>"><option value=""><?= e(t('store.all')) ?></option>
      <?php foreach (CATEGORIES as $k => $c): ?><option value="<?= $k ?>" <?= $cat === $k ? 'selected' : '' ?>><?= e($c[0]) ?></option><?php endforeach; ?></select>
    <select name="f" aria-label="<?= e(t('prod.filter')) ?>">
      <option value=""><?= e(t('prod.f_all')) ?></option>
      <option value="nolinks" <?= $filter === 'nolinks' ? 'selected' : '' ?>><?= e(t('prod.f_nolinks')) ?></option>
      <option value="affiliate" <?= $filter === 'affiliate' ? 'selected' : '' ?>><?= e(t('prod.f_affiliate')) ?></option>
      <option value="inactive" <?= $filter === 'inactive' ? 'selected' : '' ?>><?= e(t('prod.f_inactive')) ?></option>
    </select>
    <button class="btn ghost"><?= e(t('prod.filter_btn')) ?></button>
  </form>
  <p class="muted small"><?= e(t('prod.placeholder_note')) ?></p>
  <div class="table-wrap"><table>
    <thead><tr><th><?= e(t('prod.col_product')) ?></th><th><?= e(t('prod.col_band')) ?></th><th><?= e(t('prod.col_links')) ?></th><th><?= e(t('prod.col_regions')) ?></th><th><?= e(t('prod.col_clicks')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['active'] ? '' : 'dim' ?>">
        <td><code><?= e($r['id']) ?></code> <?= e($r['name']) ?> <small class="muted">· <?= e(CATEGORIES[$r['category']][0] ?? $r['category']) ?></small></td>
        <td><?= e(t('band.' . $r['price_band'])) ?></td>
        <td><?= $r['links'] ? e($r['links'] . ' · ' . str_replace('*', t('country.worldwide_short'), (string)$r['countries'])) : '<span class="muted">' . e(t('prod.placeholder_only')) . '</span>' ?></td>
        <td><?= $r['regions'] ? e($r['regions']) : '<span class="muted">' . e(t('prod.everywhere')) . '</span>' ?></td>
        <td><?= (int)$r['clicks30'] ?></td>
        <td><a class="btn ghost xs" href="superadmin_product.php?id=<?= urlencode($r['id']) ?>"><?= e(t('prod.edit')) ?></a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted"><?= e(t('prod.none')) ?></td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>

<section class="glass">
  <h2><?= e(t('prod.add')) ?></h2>
  <form method="post" class="inline-form add-product">
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <input name="name" placeholder="<?= e(t('prod.name')) ?>" required maxlength="120" aria-label="<?= e(t('prod.name')) ?>">
    <select name="category" aria-label="<?= e(t('prod.category')) ?>"><?php foreach (CATEGORIES as $k => $c): ?><option value="<?= $k ?>"><?= e($c[0]) ?></option><?php endforeach; ?></select>
    <select name="band" aria-label="<?= e(t('prod.col_band')) ?>"><?php foreach (BANDS as $b): ?><option value="<?= $b ?>" <?= $b === 'mid' ? 'selected' : '' ?>><?= e(t('band.' . $b)) ?></option><?php endforeach; ?></select>
    <button class="btn primary"><?= e(t('prod.add_btn')) ?></button>
  </form>
  <p class="muted small"><?= e(t('prod.photo_hint')) ?></p>
</section>
<?php page_foot();
