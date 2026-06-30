<?php
$pw = 'R3n0vaV1a2026Secure';
$hash = password_hash($pw, PASSWORD_BCRYPT);
$escaped = str_replace("$", "\\$", $hash);
$cmd = "docker exec plausible_plausible_db_1 psql -U plausible -c \"UPDATE users SET password_hash = E'{$escaped}' WHERE email = 'info@renovavia.ru'\"";
passthru($cmd . " 2>&1");
echo "\nHash length: " . strlen($hash) . "\n";
echo "Hash: $hash\n";

$verify = "docker exec plausible_plausible_db_1 psql -U plausible -t -c \"SELECT password_hash FROM users WHERE email = 'info@renovavia.ru'\"";
passthru($verify . " 2>&1");
