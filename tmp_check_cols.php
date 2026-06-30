<?php
$db = new PDO("mysql:host=localhost;dbname=cx905860_renovavia;charset=utf8mb4", "cx905860_renovavia", "SFMVa193");
$s = $db->query("SHOW COLUMNS FROM users");
$cols = [];
foreach ($s as $r) {
    $cols[] = $r["Field"];
}
$wanted = ["birth_year", "gender", "height_cm", "waist_cm", "smokes", "alcohol", "sport", "sleep_hours"];
echo "Existing: " . implode(", ", $cols) . "\n";
echo "---\n";
foreach ($wanted as $w) {
    echo "$w: " . (in_array($w, $cols) ? "YES" : "NO") . "\n";
}
