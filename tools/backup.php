<?php
// Take a database backup from the command line:  php tools/backup.php
// The file goes to backups/ (or 'backup_dir' in config.php). Run this before any risky change.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/backup.php';
echo db_backup(db(), $argv[1] ?? 'manual') . PHP_EOL;
