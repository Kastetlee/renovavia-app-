<?php
passthru("docker exec plausible_plausible_db_1 psql -U plausible -c \"SELECT column_name, data_type, character_maximum_length FROM information_schema.columns WHERE table_name='users' AND column_name IN ('password_hash','email','name')\" 2>&1");
