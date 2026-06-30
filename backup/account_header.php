<?php
require_once __DIR__ . '/lib.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$user = startSession();
if (!$user) {
    header('Location: auth.php?action=login-form');
    exit;
}
$name = htmlspecialchars($user['name'] ?? '');
$email = htmlspecialchars($user['email'] ?? '');
$role = htmlspecialchars($user['role'] ?? '');
?>
