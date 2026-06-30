<?php
require '/var/www/renovavia/lib.php';

$uid = 3;
$token = bin2hex(random_bytes(32));
$hash = hash('sha256', $token);
db()->prepare('UPDATE users SET auth_cookie = ? WHERE id = ?')->execute([$hash, $uid]);

$cookie = $uid . ':' . $token;

$ch = curl_init('https://renovavia.ru/health.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['action' => 'save-exam', 'exam_key' => 'blood', 'value' => '2026-06-28']));
curl_setopt($ch, CURLOPT_COOKIE, 'rv_auth=' . $cookie);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HEADER, false);
$resp = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
echo "HTTP: $httpCode\n";
echo "Response: $resp\n";

// Verify it was stored
$s = db()->prepare("SELECT value FROM health_habits WHERE user_id = ? AND habit_key = 'exam_blood'");
$s->execute([$uid]);
$v = $s->fetchColumn();
echo "Stored value: " . ($v ?: 'NOT FOUND') . "\n";
