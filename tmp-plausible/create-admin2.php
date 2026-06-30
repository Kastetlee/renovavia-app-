<?php
$pw = 'R3n0vaV1a2026Secure';
$hash = password_hash($pw, PASSWORD_BCRYPT);
$cmd = "docker exec -i plausible_plausible_db_1 psql -U plausible -c \"INSERT INTO users (name, email, password_hash, inserted_at, updated_at) VALUES ('Konstantin Emelyanov', 'info@renovavia.ru', '$hash', NOW(), NOW()) ON CONFLICT (email) DO NOTHING\"";
passthru($cmd . " 2>&1");
echo "Login: info@renovavia.ru / R3n0vaV1a2026Secure\n";
