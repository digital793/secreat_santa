<?php
require_once __DIR__ . '/icons.php';
function page_head(string $title, array $user, string $active): void {
    global $CONFIG; ?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= csrf() ?>">
<title><?= e($title) ?> · <?= e($CONFIG['app_name']) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head><body>
<canvas id="snow"></canvas><div class="aurora"></div>
<nav class="topnav glass">
  <a class="brand" href="dashboard.php"><span class="brand-mark"><?= icon('gift') ?></span><span class="brand-text"><span>Secret</span>Santa</span></a>
  <div class="links">
    <a href="dashboard.php" class="<?= $active==='dash'?'active':'' ?>"><?= icon('home') ?> <span>Dashboard</span></a>
    <a href="wishlist.php" class="<?= $active==='wish'?'active':'' ?>"><?= icon('bag') ?> <span>Wish Store</span></a>
    <?php if ($user['is_admin']): ?><a href="admin.php" class="<?= $active==='admin'?'active':'' ?>"><?= icon('wrench') ?> <span>Admin</span></a><?php endif; ?>
  </div>
  <div class="me">
    <span class="avatar" style="background:<?= avatar_color($user['name']) ?>"><?= e(initials($user['name'])) ?></span>
    <a href="logout.php" class="btn ghost sm">Logout</a>
  </div>
</nav>
<main class="container">
<?php if ($f = flash()): ?><div class="toast <?= e($f[1]) ?>"><?= e($f[0]) ?></div><?php endif;
}

function page_foot(): void { ?>
</main>
<script src="assets/app.js"></script>
</body></html>
<?php }
