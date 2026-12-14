<?php
// 003: product catalogue in the database, shop/affiliate links per country, regions, click log, user country.
return function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id VARCHAR(40) PRIMARY KEY,
        category VARCHAR(30) NOT NULL,
        name VARCHAR(120) NOT NULL,
        emoji VARCHAR(16) NOT NULL DEFAULT '',
        tag VARCHAR(40) NOT NULL DEFAULT '',
        price_band ENUM('budget','mid','premium') NOT NULL DEFAULT 'mid',
        ref_price INT NULL COMMENT 'approximate INR price, internal only (sorting); never shown',
        sort_order INT NOT NULL DEFAULT 0,
        active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_cat (category, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // No rows for a product = available everywhere.
    $pdo->exec("CREATE TABLE IF NOT EXISTS product_regions (
        product_id VARCHAR(40) NOT NULL,
        country CHAR(2) NOT NULL,
        PRIMARY KEY (product_id, country),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // country NULL = worldwide fallback. network 'direct' = plain shop link (no program joined yet, no commission).
    $pdo->exec("CREATE TABLE IF NOT EXISTS product_links (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_id VARCHAR(40) NOT NULL,
        network VARCHAR(30) NOT NULL DEFAULT 'direct',
        country CHAR(2) NULL,
        url VARCHAR(2000) NOT NULL,
        active TINYINT(1) NOT NULL DEFAULT 1,
        note VARCHAR(255) NOT NULL DEFAULT '',
        last_checked DATE NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_lookup (product_id, active, country),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // No user id: only a visitor hash that changes every day, kept 90 days.
    // link_id is empty for placeholder links (automatic Amazon searches); product_id is always set.
    $pdo->exec("CREATE TABLE IF NOT EXISTS link_clicks (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        link_id INT NULL,
        product_id VARCHAR(40) NULL,
        group_id INT NULL,
        country CHAR(2) NULL,
        visitor_hash CHAR(64) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_link_time (link_id, created_at),
        KEY idx_time (created_at),
        KEY idx_product (product_id, created_at),
        FOREIGN KEY (link_id) REFERENCES product_links(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!column_exists($pdo, 'users', 'country')) {
        $pdo->exec("ALTER TABLE users ADD COLUMN country CHAR(2) NULL AFTER email");
    }

    // Fill the catalogue once.
    if (!(int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn()) {
        $ins = $pdo->prepare('INSERT INTO products (id, category, name, emoji, tag, price_band, ref_price, sort_order) VALUES (?,?,?,?,?,?,?,?)');
        foreach (require __DIR__ . '/data/catalog_seed.php' as [$id, $cat, $name, $emoji, $inr, $tag, $order]) {
            $band = $inr < 500 ? 'budget' : ($inr < 2000 ? 'mid' : 'premium');
            $ins->execute([$id, $cat, $name, $emoji, $tag, $band, $inr, $order]);
        }
        // Regional products: Chennai specials and ethnic wear make sense in India only.
        $pdo->exec("INSERT IGNORE INTO product_regions (product_id, country) SELECT id, 'IN' FROM products WHERE category IN ('chennai','ethnic')");
        // "Gift Card ₹1000" is an Indian-rupee item.
        $pdo->exec("INSERT IGNORE INTO product_regions (product_id, country) SELECT id, 'IN' FROM products WHERE name LIKE '%₹%'");
    }
};
