<?php
$f = '/etc/nginx/sites-enabled/renovavia';
$cfg = file_get_contents($f);

$csp = "default-src 'self'; script-src 'self' 'unsafe-inline' https://mc.yandex.ru https://api-maps.yandex.ru https://yastatic.net https://unpkg.com https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://unpkg.com https://yastatic.net https://api-maps.yandex.ru; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob: https://*.tile.openstreetmap.org https://*.yandex.ru https://*.yandex.net https://*.yastatic.net https://challenges.cloudflare.com; media-src 'self'; connect-src 'self' https://api.renovavia.ru https://mc.yandex.ru wss://mc.yandex.ru https://*.tile.openstreetmap.org https://challenges.cloudflare.com https://*.yandex.ru https://*.yandex.net https://yastatic.net https://api-maps.yandex.ru https://renovavia.ru; frame-src https://challenges.cloudflare.com https://www.openstreetmap.org; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'; manifest-src 'self'; worker-src 'self' blob:";

$cspApi = "default-src 'self'; frame-ancestors 'none'; object-src 'none'";

$comHttps = "server {
    listen 443 ssl;
    server_name renovavia.com www.renovavia.com;
    ssl_certificate /etc/letsencrypt/live/renovavia.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/renovavia.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;
    server_tokens off;
    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options DENY always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;
    add_header Strict-Transport-Security \"max-age=31536000; includeSubDomains; preload\" always;
    add_header Content-Security-Policy \"{$cspApi}\" always;
    add_header Permissions-Policy \"camera=(), microphone=(), geolocation=()\" always;
    return 301 https://renovavia.ru\$request_uri;
}";

$oldComHttps = "server {
    listen 443 ssl;
    server_name renovavia.com www.renovavia.com;
    ssl_certificate /etc/letsencrypt/live/renovavia.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/renovavia.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;
    server_tokens off;
    return 301 https://renovavia.ru\$request_uri;
}";

if (strpos($cfg, $oldComHttps) !== false) {
    $cfg = str_replace($oldComHttps, $comHttps, $cfg);
    echo "Patched .com HTTPS block\n";
} else {
    echo "WARNING: .com HTTPS block not found exactly, attempting regex\n";
    $cfg = preg_replace(
        '/server\s*\{\s*listen\s+443\s+ssl;\s*server_name\s+renovavia\.com\s+www\.renovavia\.com;.*?return\s+301\s+https:\/\/renovavia\.ru\$request_uri;\s*\}/s',
        $comHttps,
        $cfg,
        1,
        $count
    );
    echo $count ? "Patched via regex\n" : "FAILED to patch .com\n";
}

$oldApiCsp = 'add_header Content-Security-Policy "default-src \'self\'; frame-ancestors \'none\'; object-src \'none\'" always;';
$newApiCsp = "add_header Content-Security-Policy \"{$cspApi}\" always;";

$cfg = str_replace($oldApiCsp, $newApiCsp, $cfg, $apiCount);
echo "API CSP replaced: {$apiCount} occurrences\n";

file_put_contents($f, $cfg);
echo "Done\n";
