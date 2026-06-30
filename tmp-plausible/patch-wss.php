<?php
$f = '/etc/nginx/sites-enabled/renovavia';
$cfg = file_get_contents($f);
$cfg = str_replace("https://stats.renovavia.ru https://*.tile", "https://stats.renovavia.ru wss://stats.renovavia.ru https://*.tile", $cfg);
file_put_contents($f, $cfg);
echo "Updated\n";
