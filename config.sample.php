<?php
// Copy this file to config.php on the server and fill in your Hostinger MySQL details.
// (hPanel → Databases → MySQL Databases). config.php is git-ignored, so deploys never overwrite it.
return [
    'db_host' => 'localhost',
    'db_name' => 'u123456789_santa',
    'db_user' => 'u123456789_santa',
    'db_pass' => 'CHANGE_ME',

    // Fallback site name. The real brand name is set in Site settings (superadmin.php) and stored in the database;
    // this value is only used before the database is reachable (e.g. on error pages).
    'app_name' => 'Secret Santa',

    'timezone' => 'Asia/Kolkata',  // all gift/reveal times use this zone
    'locale'   => 'en',            // wording from lang/en.php

    // 'production' (live site), 'staging' (test copy: shows a banner and asks search engines not to index it) or 'local'.
    'env' => 'production',

    // Only emails on this domain can sign up / log in ('' allows any email).
    'allowed_email_domain' => 'cloutgency.com',

    // Secret key for install.php and migrate.php — change it before running the installer.
    'install_key' => 'change-this-install-key',

    // Database backups (taken automatically before every database update, or with: php tools/backup.php).
    // Best outside the website folder, e.g. '/home/u123456789/backups' on Hostinger. Default: backups/ in the app (blocked from the web).
    'backup_dir'  => '',
    'backup_keep' => 20,

    // Full address of the site, used for links in emails (needed because the cron job has no web address).
    'base_url' => 'https://your-domain.com',

    // Email. 'smtp' (recommended; Hostinger: hPanel → Emails → create a mailbox), 'mail' (PHP mail()), or
    // 'log' (local testing: emails are written to storage/mail/ instead of being sent).
    'mail_driver' => 'smtp',
    'mail_from'   => 'hello@your-domain.com',   // must be a mailbox on your own domain (SPF/DKIM)
    'smtp_host'   => 'smtp.hostinger.com',
    'smtp_port'   => 465,
    'smtp_secure' => 'ssl',                     // 'ssl' (port 465) or 'tls' (port 587)
    'smtp_user'   => 'hello@your-domain.com',
    'smtp_pass'   => 'CHANGE_ME',

    // Secret for webhook_email.php (bounce and spam-complaint reports from your email provider). Leave '' to turn it off.
    'webhook_secret' => '',
];
