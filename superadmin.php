<?php
// Site owner area. Phase 0: Site settings (brand name and related settings) with a change history.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$me = require_superadmin();

$errors = [];
$input = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $input = $_POST;
    $errors = save_site_settings($_POST, (int)$me['id']);
    if (!$errors) { flash(t('super.saved')); header('Location: superadmin.php'); exit; }
}
$val = fn(string $k) => $input !== null ? (string)($input[$k] ?? '') : (string)(setting($k) ?? site_setting_defs()[$k]['default']);

$log = db()->query('SELECT l.*, u.name AS who FROM settings_log l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 30')->fetchAll();

page_head(t('super.title'), $me, 'super');
?>
<section class="welcome"><h1><?= icon('sparkle') ?> <span class="grad"><?= e(t('super.heading')) ?></span></h1>
  <p class="muted"><?= e(t('super.intro')) ?></p></section>
<?php super_nav('superadmin.php'); ?>

<?php if ($errors): ?><div class="alert err" role="alert"><?php foreach ($errors as $er) echo '<div>' . e(t($er)) . '</div>'; ?></div><?php endif; ?>

<form method="post" class="grid-2 settings-form">
  <?= csrf_field() ?>
  <section class="glass">
    <h2><?= e(t('super.brand_section')) ?></h2>
    <label><?= e(t('super.brand_name')) ?>
      <input name="brand_name" id="brand_name" required maxlength="40" value="<?= e($val('brand_name')) ?>">
      <small class="hint"><?= e(t('super.brand_name_hint')) ?></small></label>
    <label><?= e(t('super.brand_hl')) ?>
      <input name="brand_highlight" id="brand_highlight" maxlength="40" value="<?= e($val('brand_highlight')) ?>">
      <small class="hint"><?= e(t('super.brand_hl_hint')) ?></small></label>
    <div class="brand-preview" aria-live="polite">
      <span class="muted small"><?= e(t('super.preview')) ?></span>
      <span class="brand"><span class="brand-mark"><?= icon('gift') ?></span><span class="brand-text" id="pv-logo"><?= brand_html() ?></span></span>
      <span class="neon neon-sm" id="pv-hero"><?= brand_html() ?></span>
    </div>
    <label><?= e(t('super.theme')) ?>
      <select name="default_theme"><option value="aurora" selected><?= e(t('super.theme_aurora')) ?></option></select></label>
    <label><?= e(t('super.default_country')) ?>
      <select name="default_country"><?= country_options($val('default_country')) ?></select>
      <small class="hint"><?= e(t('super.default_country_hint')) ?></small></label>
  </section>

  <section class="glass">
    <h2><?= e(t('super.email_section')) ?></h2>
    <label><?= e(t('super.from_name')) ?>
      <input name="email_from_name" maxlength="60" value="<?= e($val('email_from_name')) ?>" placeholder="<?= e(brand()) ?>">
      <small class="hint"><?= e(t('super.from_name_hint')) ?></small></label>
    <div class="alert warn small"><?= e(t('super.from_warning')) ?></div>
    <label><?= e(t('super.support_email')) ?>
      <input type="email" name="support_email" maxlength="190" value="<?= e($val('support_email')) ?>"></label>
    <label><?= e(t('super.legal_name')) ?>
      <input name="legal_name" maxlength="120" value="<?= e($val('legal_name')) ?>">
      <small class="hint"><?= e(t('super.legal_hint')) ?></small></label>
    <button class="btn primary"><?= e(t('common.save')) ?></button>
  </section>
</form>

<section class="glass">
  <h2><?= e(t('super.log')) ?></h2>
  <?php if (!$log): ?><p class="muted"><?= e(t('super.log_empty')) ?></p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th><?= e(t('super.log_when')) ?></th><th><?= e(t('super.log_setting')) ?></th><th><?= e(t('super.log_change')) ?></th><th><?= e(t('super.log_by')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($log as $l): ?>
      <tr><td><?= e(date('d M Y, H:i', strtotime($l['created_at']))) ?></td><td><code><?= e($l['k']) ?></code></td>
        <td class="wrap"><?= e(($l['old_value'] ?? '') === '' ? t('super.empty_value') : $l['old_value']) ?> → <b><?= e(($l['new_value'] ?? '') === '' ? t('super.empty_value') : $l['new_value']) ?></b></td>
        <td><?= e($l['who'] ?? t('super.log_deleted')) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_foot();
