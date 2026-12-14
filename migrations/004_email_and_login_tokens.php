<?php
// 004: email queue, suppression list, one-time login tokens, "stay logged in" tokens; passwords become optional.
return function (PDO $pdo): void {
    // Every email is queued here and sent by the cron job (tools/cron.php). send_after allows scheduled emails.
    $pdo->exec("CREATE TABLE IF NOT EXISTS email_outbox (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        to_email VARCHAR(190) NOT NULL,
        to_name VARCHAR(100) NOT NULL DEFAULT '',
        template VARCHAR(50) NOT NULL,
        payload TEXT NOT NULL,
        locale VARCHAR(10) NOT NULL DEFAULT 'en',
        user_id INT NULL,
        group_id INT NULL,
        dedupe_key VARCHAR(190) NULL,
        status ENUM('queued','sending','sent','failed','cancelled','suppressed') NOT NULL DEFAULT 'queued',
        attempts TINYINT NOT NULL DEFAULT 0,
        claim VARCHAR(40) NULL,
        claimed_at DATETIME NULL,
        last_error VARCHAR(500) NULL,
        send_after DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        sent_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_dedupe (dedupe_key),
        KEY idx_due (status, send_after),
        KEY idx_claim (claim),
        KEY idx_group (group_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Addresses that must not be emailed: unsubscribed, bounced, spam complaints, or blocked by the site owner.
    $pdo->exec("CREATE TABLE IF NOT EXISTS email_suppressions (
        email VARCHAR(190) PRIMARY KEY,
        reason ENUM('unsubscribed','bounced','complained','manual') NOT NULL,
        note VARCHAR(255) NOT NULL DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // One-time links sent by email (login link, email verification). Only a hash of the token is stored.
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        email VARCHAR(190) NOT NULL,
        purpose VARCHAR(20) NOT NULL,
        token_hash CHAR(64) NOT NULL,
        data TEXT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_hash (token_hash),
        KEY idx_email (email, purpose),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // "Stay logged in" for 60 days: selector + hashed validator (rotated on use).
    $pdo->exec("CREATE TABLE IF NOT EXISTS remember_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        selector CHAR(24) NOT NULL,
        validator_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_selector (selector),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec('ALTER TABLE users MODIFY password_hash VARCHAR(255) NULL');
    if (!column_exists($pdo, 'users', 'email_verified_at')) $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL AFTER password_hash');
    if (!column_exists($pdo, 'users', 'last_login_at')) $pdo->exec('ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL');
    // Accounts that existed before email login were checked by the company-domain rule: treat them as verified.
    $pdo->exec('UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL');
    if (!column_exists($pdo, 'users', 'locale')) $pdo->exec("ALTER TABLE users ADD COLUMN locale VARCHAR(10) NULL AFTER country");
};
