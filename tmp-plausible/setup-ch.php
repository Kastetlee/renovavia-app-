<?php
$cmds = [
    "docker exec plausible_plausible_events_db_1 clickhouse-client --query \"ALTER USER default IDENTIFIED BY 'plaus1bleRV2026'\"",
    "docker exec plausible_plausible_events_db_1 clickhouse-client --query \"GRANT ALL ON *.* TO default WITH GRANT OPTION\""
];
foreach ($cmds as $cmd) {
    echo "$cmd\n";
    passthru($cmd . " 2>&1");
    echo "\n";
}
echo "Done\n";
