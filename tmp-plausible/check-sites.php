<?php
passthru("docker exec plausible_plausible_db_1 psql -U plausible -t -c 'SELECT id, domain FROM sites' 2>&1");
