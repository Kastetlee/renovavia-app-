<?php
passthru("docker exec plausible_plausible_db_1 psql -U plausible -t -c 'SELECT email, email_verified FROM users' 2>&1");
