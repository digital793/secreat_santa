<?php
// Copy this file to config.php on the server and fill in your Hostinger MySQL details.
// (hPanel → Databases → MySQL Databases)
return [
    'db_host' => 'localhost',
    'db_name' => 'u123456789_santa',
    'db_user' => 'u123456789_santa',
    'db_pass' => 'CHANGE_ME',
    'app_name' => 'Secret Santa',
    'timezone' => 'Asia/Kolkata',  // all gift/reveal times use this zone
    // Secret key used once by install.php — change it before running the installer.
    // Only emails on this domain can sign up / log in ('' allows any email).
    'allowed_email_domain' => 'cloutgency.com',
    'install_key' => 'change-this-install-key',
];
