<?php
require "/var/www/renovavia/lib.php";
$p = db();
$q = $p->query("SHOW COLUMNS FROM users LIKE 'login_token_expires'");
if ($q->fetch()) {
    echo "login_token_expires already exists\n";
} else {
    $p->exec("ALTER TABLE users ADD COLUMN login_token_expires DATETIME DEFAULT NULL AFTER login_token");
    echo "login_token_expires column added\n";
}
