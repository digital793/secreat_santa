<?php
// Numbered database migrations: migrations/NNN_name.sql or migrations/NNN_name.php.
// Each runs once, in order, and is recorded in schema_migrations.
// A .php migration returns function (PDO $pdo): void — use it when a step must check before changing
// (for example adding a column only if it is missing), because MySQL cannot undo DDL in a transaction.
require_once __DIR__ . '/backup.php';

const MIGRATIONS_DIR = APP_ROOT . '/migrations';

/** All migration files, keyed by version (file name without extension), in order. */
function migration_files(): array {
    $out = [];
    foreach (glob(MIGRATIONS_DIR . '/*.{sql,php}', GLOB_BRACE) ?: [] as $f) {
        if (preg_match('/^(\d{3}_[a-z0-9_]+)\.(sql|php)$/', basename($f), $m)) $out[$m[1]] = $f;
    }
    ksort($out, SORT_STRING);
    return $out;
}

function ensure_migrations_table(PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(100) PRIMARY KEY,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function applied_migrations(PDO $pdo): array {
    try { return $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN); }
    catch (PDOException $e) { return []; }   // table not created yet
}

/** Versions not applied yet. */
function pending_migrations(PDO $pdo): array {
    return array_values(array_diff(array_keys(migration_files()), applied_migrations($pdo)));
}

/** Split a .sql file into statements (one per ";" at the end of a line). */
function sql_statements(string $sql): array {
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    return array_values(array_filter(array_map('trim', preg_split('/;\s*$/m', $sql)), fn($s) => $s !== ''));
}

/** Does the database already hold any of our tables? */
function database_has_tables(PDO $pdo): bool {
    return (bool)$pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
}

/**
 * Apply all pending migrations. Takes a backup first when the database already has data.
 * Returns ['applied' => [...], 'backup' => path|null]. Stops at the first failure (throws).
 */
function run_migrations(PDO $pdo, bool $backup = true): array {
    $pending = pending_migrations($pdo);
    $result = ['applied' => [], 'backup' => null];
    if (!$pending) return $result;
    if ($backup && database_has_tables($pdo)) $result['backup'] = db_backup($pdo, 'before-migrate');
    ensure_migrations_table($pdo);
    $files = migration_files();
    $mark = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
    foreach ($pending as $v) {
        $f = $files[$v];
        if (str_ends_with($f, '.php')) {
            $fn = require $f;
            $fn($pdo);
        } else {
            foreach (sql_statements((string)file_get_contents($f)) as $stmt) $pdo->exec($stmt);
        }
        $mark->execute([$v]);
        $result['applied'][] = $v;
    }
    return $result;
}

/** Helpers for .php migrations. */
function column_exists(PDO $pdo, string $table, string $column): bool {
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([$table, $column]);
    return (int)$st->fetchColumn() > 0;
}
