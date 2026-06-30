<?php
$d = new PDO("mysql:host=localhost;dbname=cx905860_renovavia;charset=utf8mb4","cx905860_renovavia","SFMVa193");
$d->exec("ALTER TABLE daily_stats ADD COLUMN walk_min INT UNSIGNED DEFAULT 0 AFTER weight_kg");
$d->exec("ALTER TABLE daily_stats ADD COLUMN steps INT UNSIGNED DEFAULT 0 AFTER walk_min");
$d->exec("ALTER TABLE daily_stats ADD COLUMN water_l DECIMAL(4,2) DEFAULT 0 AFTER steps");
echo "OK\n";
