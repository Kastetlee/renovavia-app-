<?php
$pw = 'R3n0vaV1a2026Secure';
$hash = password_hash($pw, PASSWORD_BCRYPT);
$stmt = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=plausible', 'plausible', 'plaus1bleRV2026');
$stmt->exec("INSERT INTO users (name, email, password_hash, inserted_at, updated_at) VALUES ('Konstantin Emelyanov', 'info@renovavia.ru', " . $stmt->quote($hash) . ", NOW(), NOW()) ON CONFLICT (email) DO NOTHING");
echo "User created. Login: info@renovavia.ru / R3n0vaV1a2026Secure\n";
