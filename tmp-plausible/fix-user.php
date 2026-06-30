<?php
passthru("docker exec plausible_plausible_db_1 psql -U plausible -c \"UPDATE users SET email_verified = true, totp_enabled = false, allow_next_upgrade_override = false WHERE email = 'info@renovavia.ru'\" 2>&1");
echo "\nDone\n";
