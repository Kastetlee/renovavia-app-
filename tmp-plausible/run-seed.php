<?php
passthru("docker run --rm --network plausible_default " .
    "-e BASE_URL=https://stats.renovavia.ru " .
    "-e SECRET_KEY_BASE=RVplausible2026secretKeyBASE64genR3n0vaV1aPr0duct10nK3yF0rS3cur1ty " .
    "-e DATABASE_URL=postgres://plausible:plaus1bleRV2026@plausible_db:5432/plausible " .
    "-e CLICKHOUSE_DATABASE_URL=http://default:plaus1bleRV2026@plausible_events_db:8123/plausible " .
    "ghcr.io/plausible/community-edition:v3.2.1 " .
    "/app/seed.sh 2>&1");
