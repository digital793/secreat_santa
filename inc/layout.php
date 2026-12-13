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

function html_close(): void { ?>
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
    <span class="avatar" style="background:<?= avatar_color($user['name']) ?>"><?= e(initials($user['name'])) ?></span>
    <a href="logout.php" class="btn ghost sm"><?= e(t('nav.logout')) ?></a>
  </div>
</nav>
<main class="container">
<?php
    if (is_superadmin($user)) {
        require_once __DIR__ . '/migrate.php';
        if ($n = count(pending_migrations(db()))) echo '<div class="alert warn">' . e(t('migrate.banner', ['count' => $n])) . ' <a href="migrate.php">' . e(t('migrate.open')) . '</a></div>';
    }
    if ($f = flash()): ?><div class="toast <?= e($f[1]) ?>" role="status"><?= e($f[0]) ?></div><?php endif;
}

function page_foot(): void { ?>
</main>
<?php html_close();
}

/** Simple centred pages (installer, migrations). */
function plain_head(string $title): void { html_open($title, 'auth-page'); }
function plain_foot(): void { html_close(); }
