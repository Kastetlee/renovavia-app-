<?php
$f = '/etc/nginx/sites-enabled/renovavia';
$cfg = file_get_contents($f);

$oldCsp = "script-src 'self' 'unsafe-inline' https://mc.yandex.ru https://api-maps.yandex.ru https://yastatic.net https://unpkg.com https://challenges.cloudflare.com";
$newCsp = "script-src 'self' https://stats.renovavia.ru https://api-maps.yandex.ru https://yastatic.net https://unpkg.com https://challenges.cloudflare.com";
$cfg = str_replace($oldCsp, $newCsp, $cfg);

$oldConnect = "connect-src 'self' https://api.renovavia.ru https://mc.yandex.ru wss://mc.yandex.ru https://*.tile.openstreetmap.org";
$newConnect = "connect-src 'self' https://api.renovavia.ru https://stats.renovavia.ru https://*.tile.openstreetmap.org";
$cfg = str_replace($oldConnect, $newConnect, $cfg);

file_put_contents($f, $cfg);
echo "Updated " . substr_count($cfg, $newCsp) . " script-src entries\n";
echo "Updated " . substr_count($cfg, $newConnect) . " connect-src entries\n";
