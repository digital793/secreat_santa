<?php
require_once __DIR__ . '/icons.php';

/** Stylesheets, in order. Split by component; no build step. */
const STYLESHEETS = ['tokens', 'base', 'components', 'effects', 'layout', 'auth', 'dashboard', 'store', 'admin', 'responsive'];

/** <!doctype> … <body>. Shared by every page. */
function html_open(string $title, string $bodyClass = '', bool $effects = true): void { ?>
<!doctype html>
<html lang="<?= e(locale()) ?>" dir="<?= text_dir() ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= csrf() ?>">
<?php if (app_env() !== 'production'): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<title><?= e($title === '' ? brand() : t('common.title', ['page' => $title, 'brand' => brand()])) ?></title>
<link rel="preload" href="<?= e(asset('fonts/outfit-latin-wght-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php foreach (STYLESHEETS as $s): ?><link rel="stylesheet" href="<?= e(asset("css/$s.css")) ?>">
<?php endforeach; ?>
</head><body class="theme-<?= e(site_theme()) ?> <?= e($bodyClass) ?>">
<?php if (app_env() !== 'production'): ?><div class="env-banner"><?= e(t('env.' . app_env())) ?></div><?php endif; ?>
<?php if ($effects): ?><canvas id="snow" aria-hidden="true"></canvas><div class="aurora" aria-hidden="true"></div><?php endif;
}

function html_close(): void {
    site_footer(); ?>
<script>window.I18N = <?= json_encode(js_strings(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= e(asset('app.js')) ?>"></script>
</body></html>
<?php }

/** The default theme from site settings (only "aurora" in Phase 0). */
function site_theme(): string {
    try { return site_setting('default_theme'); } catch (Throwable $t) { return 'aurora'; }
}

/** Logged-in pages: top navigation + main container. */
function page_head(string $title, array $user, string $active): void {
    html_open($title); ?>
<nav class="topnav glass">
  <a class="brand" href="dashboard.php"><span class="brand-mark"><?= icon('gift') ?></span><span class="brand-text"><?= brand_html() ?></span></a>
  <div class="links">
    <a href="dashboard.php" class="<?= $active==='dash'?'active':'' ?>"><?= icon('home') ?> <span><?= e(t('nav.dashboard')) ?></span></a>
    <a href="wishlist.php" class="<?= $active==='wish'?'active':'' ?>"><?= icon('bag') ?> <span><?= e(t('nav.store')) ?></span></a>
    <?php if ($user['is_admin']): ?><a href="admin.php" class="<?= $active==='admin'?'active':'' ?>"><?= icon('wrench') ?> <span><?= e(t('nav.admin')) ?></span></a><?php endif; ?>
    <?php if (is_superadmin($user)): ?><a href="superadmin.php" class="<?= $active==='super'?'active':'' ?>"><?= icon('sparkle') ?> <span><?= e(t('nav.site')) ?></span></a><?php endif; ?>
  </div>
  <div class="me">
    <a href="account.php" class="avatar" style="background:<?= avatar_color($user['name']) ?>" title="<?= e(t('nav.account')) ?>" aria-label="<?= e(t('nav.account')) ?>"><?= e(initials($user['name'])) ?></a>
    <a href="logout.php" class="btn ghost sm"><?= e(t('nav.logout')) ?></a>
  </div>
</nav>
<main class="container">
<?php
    if (is_superadmin($user)) {
        require_once __DIR__ . '/migrate.php';
        if ($n = count(pending_migrations(db()))) echo '<div class="alert warn">' . e(t('migrate.banner', ['count' => $n])) . ' <a href="migrate.php">' . e(t('migrate.open')) . '</a></div>';
    }
    if (array_key_exists('email_verified_at', $user) && !$user['email_verified_at'] && $active !== 'account')
        echo '<div class="alert warn">' . e(t('auth.unverified', ['email' => $user['email']])) . ' <a href="account.php#verify">' . e(t('auth.unverified_link')) . '</a></div>';
    if ($f = flash()): ?><div class="toast <?= e($f[1]) ?>" role="status"><?= e($f[0]) ?></div><?php endif;
}

function page_foot(): void { ?>
</main>
<?php html_close();
}

/** Footer on every page: disclosure (when any link earns a commission) and legal links. */
function site_footer(): void {
    $aff = false;
    try { require_once __DIR__ . '/links.php'; $aff = affiliate_active(); } catch (Throwable $t) { /* not installed yet */ } ?>
<footer class="site-footer">
  <?php if ($aff): ?><p><?= e(t('aff.footer')) ?> <a href="disclosure.php"><?= e(t('aff.learn_more')) ?></a></p><?php endif; ?>
  <nav><?php foreach (footer_links() as $href => $label): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
  <p class="muted">© <?= date('Y') ?> <?= e(site_setting_safe('legal_name') ?: brand()) ?></p>
</footer>
<?php }

/** Footer links (legal pages are added in Phase 4). */
function footer_links(): array {
    $links = ['disclosure.php' => t('footer.disclosure')];
    foreach (['privacy.php' => 'footer.privacy', 'terms.php' => 'footer.terms'] as $f => $k) if (is_file(APP_ROOT . '/' . $f)) $links[$f] = t($k);
    return $links;
}

/** Information pages (disclosure, privacy, terms): full menu when logged in, plain card otherwise. */
function info_head(string $title): void {
    $u = null; try { $u = current_user(); } catch (Throwable $t) {}
    if ($u) { page_head($title, $u, ''); echo '<section class="glass prose">'; }
    else { html_open($title, 'auth-page'); echo '<div class="glass auth-card wide prose"><p><a href="index.php">' . e(t('common.back_to_site')) . '</a></p>'; }
    $GLOBALS['__info_logged'] = (bool)$u;
}
function info_foot(): void {
    if (!empty($GLOBALS['__info_logged'])) { echo '</section>'; page_foot(); }
    else { echo '</div>'; html_close(); }
}

/** Sub-menu of the site owner's area. */
function super_nav(string $active): void {
    $items = ['superadmin.php' => 'super.nav_settings', 'superadmin_affiliate.php' => 'super.nav_affiliate', 'superadmin_products.php' => 'super.nav_products'];
    foreach (['superadmin_users.php' => 'super.nav_users', 'superadmin_email.php' => 'super.nav_email', 'superadmin_groups.php' => 'super.nav_groups', 'superadmin_reports.php' => 'super.nav_reports'] as $f => $k)
        if (is_file(APP_ROOT . '/' . $f)) $items[$f] = $k;
    echo '<nav class="subnav">';
    foreach ($items as $href => $key) echo '<a href="' . $href . '" class="' . ($href === $active ? 'active' : '') . '">' . e(t($key)) . '</a>';
    echo '</nav>';
}

/** Simple centred pages (installer, migrations). */
function plain_head(string $title): void { html_open($title, 'auth-page'); }
function plain_foot(): void { html_close(); }
