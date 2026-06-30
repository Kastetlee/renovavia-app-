<?php
require '/var/www/renovavia/lib.php';

// Find users with role=healthy or try specific IDs/emails
$stmt = db()->prepare('SELECT id, name, email, role, mode, route, stroke_date FROM users WHERE role = ?');
$stmt->execute(['healthy']);
echo "Users with role=healthy:\n";
while ($r = $stmt->fetch()) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
}

// Also try to find by common names
$stmt2 = db()->prepare('SELECT id, name, email, role, mode FROM users WHERE name LIKE ? OR name LIKE ?');
$stmt2->execute(['%тать%', '%tat%']);
echo "\nUsers matching name:\n";
while ($r = $stmt2->fetch()) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
}
