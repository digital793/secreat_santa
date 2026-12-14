<?php
// Site owner: affiliate programs. Everything here is a placeholder until you join a program —
// fill in the tracking ID and every matching link starts earning, with the disclosure switched on automatically.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/links.php';
$me = require_superadmin();

$stores = array_values(array_unique(AMAZON_STORES));
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $tags = [];
    foreach ($stores as $s) {
        $v = clean_text((string)($_POST['tag'][$s] ?? ''), 40);
        if ($v !== '' && !preg_match('/^[A-Za-z0-9_-]{2,40}$/', $v)) { $errors[] = t('aff.err_tag', ['store' => $s]); continue; }
        if ($v !== '') $tags[$s] = $v;
    }
    $provider = (string)($_POST['conv_provider'] ?? '');
    if (!in_array($provider, ['', 'skimlinks', 'sovrn'], true)) $provider = '';
    $convId = clean_text((string)($_POST['conv_id'] ?? ''), 80);
    if ($provider !== '' && $convId !== '' && !preg_match('/^[A-Za-z0-9_.-]+$/', $convId)) $errors[] = t('aff.err_conv');
    $extra = trim(preg_replace('/[^\P{C}\n]+/u', '', (string)($_POST['extra'] ?? '')));
    $extra = mb_substr($extra, 0, 1000);
    if (!$errors) {
        ksort($tags);
        set_setting_logged('aff_amazon_tags', $tags ? json_encode($tags) : '', (int)$me['id']);
        set_setting_logged('aff_conversion_provider', $provider, (int)$me['id']);
        set_setting_logged('aff_conversion_id', $provider ? $convId : '', (int)$me['id']);
        set_setting_logged('aff_placeholders', isset($_POST['placeholders']) ? '1' : '0', (int)$me['id']);
        set_setting_logged('aff_disclosure_extra', $extra, (int)$me['id']);
        flash(t('aff.saved')); header('Location: superadmin_affiliate.php'); exit;
    }
}
$tags = amazon_tags();
$conv = conversion_service();
$byStore = [];
foreach (AMAZON_STORES as $c => $s) $byStore[$s][] = country_name($c);

page_head(t('aff.title'), $me, 'super');
?>
<section class="welcome"><h1><?= icon('sparkle') ?> <span class="grad"><?= e(t('aff.title')) ?></span></h1>
  <p class="muted"><?= e(t('aff.intro')) ?></p></section>
<?php super_nav('superadmin_affiliate.php'); ?>
<?php if ($errors): ?><div class="alert err" role="alert"><?php foreach ($errors as $er) echo '<div>' . e($er) . '</div>'; ?></div><?php endif; ?>

<form method="post" class="grid-2 settings-form">
  <?= csrf_field() ?>
  <section class="glass">
    <h2><?= e(t('aff.amazon')) ?></h2>
    <p class="muted small"><?= e(t('aff.amazon_help')) ?></p>
    <div class="tag-grid">
    <?php foreach ($stores as $s): ?>
      <label><span><?= e($s) ?> <small class="muted">(<?= e(implode(', ', $byStore[$s])) ?>)</small></span>
        <input name="tag[<?= e($s) ?>]" value="<?= e($_POST['tag'][$s] ?? $tags[$s] ?? '') ?>" placeholder="<?= e(t('aff.tag_placeholder')) ?>" pattern="[A-Za-z0-9_-]{2,40}">
        <?php if (!empty($tags[$s])): ?><small class="pill ok"><?= e(t('aff.earning')) ?></small><?php else: ?><small class="pill"><?= e(t('aff.placeholder')) ?></small><?php endif; ?></label>
    <?php endforeach; ?>
    </div>
    <label class="check"><input type="checkbox" name="placeholders" <?= placeholder_links_on() ? 'checked' : '' ?>> <?= e(t('aff.placeholders_on')) ?></label>
    <p class="muted small"><?= e(t('aff.placeholders_help')) ?></p>
  </section>

  <section class="glass">
    <h2><?= e(t('aff.conversion')) ?></h2>
    <p class="muted small"><?= e(t('aff.conversion_help')) ?></p>
    <label><?= e(t('aff.conv_provider')) ?>
      <select name="conv_provider">
        <option value=""><?= e(t('aff.conv_none')) ?></option>
        <option value="skimlinks" <?= $conv['provider'] === 'skimlinks' ? 'selected' : '' ?>>Skimlinks</option>
        <option value="sovrn" <?= $conv['provider'] === 'sovrn' ? 'selected' : '' ?>>Sovrn Commerce</option>
      </select></label>
    <label><?= e(t('aff.conv_id')) ?><input name="conv_id" value="<?= e($conv['id']) ?>" placeholder="<?= e(t('aff.conv_id_placeholder')) ?>"></label>

    <h2><?= e(t('aff.other_programs')) ?></h2>
    <p class="muted small"><?= e(t('aff.other_help')) ?></p>

    <h2><?= e(t('aff.disclosure')) ?></h2>
    <label><?= e(t('aff.extra')) ?>
      <textarea name="extra" rows="4" maxlength="1000"><?= e(setting('aff_disclosure_extra', '')) ?></textarea>
      <small class="hint"><?= e(t('aff.extra_help')) ?></small></label>
    <p class="small"><?= affiliate_active() ? '✅ ' . e(t('aff.disclosure_on')) : e(t('aff.disclosure_off')) ?> <a href="disclosure.php"><?= e(t('aff.view_page')) ?></a></p>
    <button class="btn primary"><?= e(t('common.save')) ?></button>
  </section>
</form>
<?php page_foot();
