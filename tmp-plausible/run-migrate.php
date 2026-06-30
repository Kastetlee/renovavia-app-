<?php
passthru("docker run --rm --network plausible_default " .
    "-e BASE_URL=https://stats.renovavia.ru " .
    "-e SECRET_KEY_BASE=RVplausible2026secretKeyBASE64gen " .
    "-e DATABASE_URL=postgres://plausible:plaus1bleRV2026@plausible_db:5432/plausible " .
    "-e CLICKHOUSE_DATABASE_URL=http://plausible_events_db:8123/plausible " .
    "ghcr.io/plausible/community-edition:v3.2.1 " .
    "/app/migrate.sh 2>&1");
echo "\nDone\n";
