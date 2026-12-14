<?php
// Affiliate disclosure. Public page, linked from every footer and from each "Affiliate link" label.
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/links.php';

$extra = trim((string)setting('aff_disclosure_extra', ''));
$amazon = (bool)amazon_tags();
info_head(t('disclosure.title'));
?>
<h1><?= e(t('disclosure.title')) ?></h1>
<p><?= e(t('disclosure.p1')) ?></p>
<p><?= e(t('disclosure.p2')) ?></p>
<p><?= e(t('disclosure.p3')) ?></p>
<?php if ($amazon): ?><p><b><?= e(t('disclosure.amazon')) ?></b></p><?php endif; ?>
<?php if ($extra !== ''): ?><p><?= nl2br(e($extra)) ?></p><?php endif; ?>
<p class="muted small"><?= e(t('disclosure.updated', ['date' => date('d M Y')])) ?></p>
<?php info_foot();
