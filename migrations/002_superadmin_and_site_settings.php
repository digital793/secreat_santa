<?php
// 002: superadmin role, a log of site-setting changes, and removal of the unused "public_wishlists" setting.
return function (PDO $pdo): void {
    if (!column_exists($pdo, 'users', 'is_superadmin')) {
        $pdo->exec('ALTER TABLE users ADD COLUMN is_superadmin TINYINT(1) NOT NULL DEFAULT 0 AFTER is_admin');
    }
    // The site owner = the first admin account (the one install.php created).
    $hasSuper = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE is_superadmin = 1')->fetchColumn();
    if (!$hasSuper) {
        $pdo->exec('UPDATE users SET is_superadmin = 1 WHERE id = (SELECT id FROM (SELECT MIN(id) id FROM users WHERE is_admin = 1) first_admin)');
    }

    $pdo->exec('CREATE TABLE IF NOT EXISTS settings_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        k VARCHAR(50) NOT NULL,
        old_value TEXT NULL,
        new_value TEXT NULL,
        user_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_k (k),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $pdo->exec("DELETE FROM settings WHERE k = 'public_wishlists'");
};
