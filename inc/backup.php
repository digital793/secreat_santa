<?php
// Plain-PHP database backup (no mysqldump needed, works on shared hosting).
// Writes backups/<db>-YYYYmmdd-HHMMSS-<reason>.sql(.gz). Restore with phpMyAdmin → Import, or:
//   gunzip -c FILE.sql.gz | mysql -u USER -p DBNAME

function backup_dir(): string {
    global $CONFIG;
    $dir = rtrim((string)($CONFIG['backup_dir'] ?? ''), '/\\') ?: APP_ROOT . '/backups';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException("Cannot create backup folder: $dir");
    // If the folder sits inside the website, make sure the web server never serves it.
    if (!is_file("$dir/.htaccess")) @file_put_contents("$dir/.htaccess", "Require all denied\n");
    return $dir;
}

/** Dump every table (structure + data). Returns the file path. */
function db_backup(PDO $pdo, string $reason = 'manual'): string {
    global $CONFIG;
    $reason = preg_replace('/[^a-z0-9-]/i', '', $reason) ?: 'manual';
    $gz = function_exists('gzopen');
    $file = backup_dir() . '/' . preg_replace('/[^a-z0-9_-]/i', '', (string)$CONFIG['db_name']) . '-' . date('Ymd-His') . "-$reason.sql" . ($gz ? '.gz' : '');
    $h = $gz ? gzopen($file, 'wb6') : fopen($file, 'wb');
    if (!$h) throw new RuntimeException("Cannot write backup file: $file");
    $w = fn(string $s) => $gz ? gzwrite($h, $s) : fwrite($h, $s);

    $w("-- Backup of {$CONFIG['db_name']} taken " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$table, $type]) {
        if ($type !== 'BASE TABLE') continue;
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM)[1];
        $w("DROP TABLE IF EXISTS `$table`;\n$create;\n\n");
        $rows = $pdo->query("SELECT * FROM `$table`", PDO::FETCH_ASSOC);
        $batch = [];
        foreach ($rows as $row) {
            $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row)) . ')';
            if (count($batch) >= 200) { $w("INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; }
        }
        if ($batch) $w("INSERT INTO `$table` VALUES\n" . implode(",\n", $batch) . ";\n");
        $w("\n");
    }
    $w("SET FOREIGN_KEY_CHECKS=1;\n");
    $gz ? gzclose($h) : fclose($h);
    prune_backups((int)($CONFIG['backup_keep'] ?? 20));
    return $file;
}

/** Keep only the newest $keep backups. */
function prune_backups(int $keep): void {
    if ($keep < 1) return;
    $files = glob(backup_dir() . '/*.sql*') ?: [];
    rsort($files, SORT_STRING);   // names sort by date
    foreach (array_slice($files, $keep) as $old) @unlink($old);
}
