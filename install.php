<?php
// One-time installer: creates tables and the first admin account.
// Open https://your-domain/install.php?key=YOUR_INSTALL_KEY  — then DELETE this file or leave it (it locks itself once installed).
require __DIR__ . '/inc/bootstrap.php';

$key = $_GET['key'] ?? $_POST['key'] ?? '';
if (!hash_equals((string)$CONFIG['install_key'], (string)$key) || $CONFIG['install_key'] === 'change-this-install-key') {
    http_response_code(403);
    exit('Set a custom install_key in config.php and open install.php?key=YOUR_KEY');
}

$pdo = db();
$pdo->exec("
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id VARCHAR(40) NOT NULL,
  priority TINYINT NOT NULL DEFAULT 2,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_product (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- UNIQUE on giver AND receiver: nobody gives twice, nobody receives twice.
CREATE TABLE IF NOT EXISTS assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  giver_id INT NOT NULL UNIQUE,
  receiver_id INT NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (giver_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(50) PRIMARY KEY,
  v TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$hasAdmin = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_admin = 1')->fetchColumn();
$msg = '';
if (!$hasAdmin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && email_allowed($email) && strlen($pw) >= 8) {
        $pdo->prepare('INSERT INTO users (name,email,password_hash,is_admin) VALUES (?,?,?,1)')
            ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        if (!setting('gift_date')) set_setting('gift_date', date('Y') . '-12-25T10:00');
        if (!setting('reveal_date')) set_setting('reveal_date', date('Y') . '-12-24T18:00');
        set_setting('registration_open', '1');
        $hasAdmin = 1;
    } else $msg = 'Fill all fields (password min 8 chars).';
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Install</title><link rel="stylesheet" href="assets/style.css"></head><body class="auth-page">
<div class="glass auth-card">
<h1>🎅 Installer</h1>
<?php if ($hasAdmin): ?>
  <p>✅ Database ready and admin exists. <a href="index.php">Go to login →</a></p>
  <p class="muted">For safety you can delete <code>install.php</code> from the server.</p>
<?php else: ?>
  <p class="muted">Tables created. Create the first admin account:</p>
  <?php if ($msg) echo '<div class="alert err">' . e($msg) . '</div>'; ?>
  <form method="post">
    <input type="hidden" name="key" value="<?= e($key) ?>">
    <input name="name" placeholder="Admin name" required>
    <input name="email" type="email" placeholder="Admin email" required>
    <input name="password" type="password" placeholder="Password (min 8)" required>
    <button class="btn primary">Create admin</button>
  </form>
<?php endif; ?>
</div></body></html>
