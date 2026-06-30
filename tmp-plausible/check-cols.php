<?php
passthru("docker exec plausible_plausible_db_1 psql -U plausible -c \"SELECT column_name, data_type, is_nullable FROM information_schema.columns WHERE table_name='users' ORDER BY ordinal_position\" 2>&1");
