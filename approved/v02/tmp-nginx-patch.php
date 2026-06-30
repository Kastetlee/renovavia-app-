<?php
$cfg = file_get_contents('/etc/nginx/sites-enabled/renovavia');

$cspFull = "default-src 'self'; script-src 'self' 'unsafe-inline' https://mc.yandex.ru https://api-maps.yandex.ru https://yastatic.net https://unpkg.com https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://unpkg.com https://yastatic.net https://api-maps.yandex.ru; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob: https://*.tile.openstreetmap.org https://*.yandex.ru https://*.yandex.net https://*.yastatic.net https://challenges.cloudflare.com; media-src 'self'; connect-src 'self' https://api.renovavia.ru https://mc.yandex.ru wss://mc.yandex.ru https://*.tile.openstreetmap.org https://challenges.cloudflare.com https://*.yandex.ru https://*.yandex.net https://yastatic.net https://api-maps.yandex.ru https://renovavia.ru; frame-src https://challenges.cloudflare.com https://www.openstreetmap.org; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'; manifest-src 'self'; worker-src 'self' blob:";

$cfg = preg_replace(
    '/(server_name renovavia\.com.*?return 301 https:\/\/renovavia\.ru\$request_uri;)/s',
    "server_name renovavia.com www.renovavia.com;\n    ssl_certificate /etc/letsencrypt/live/renovavia.com/fullchain.pem;\n    ssl_certificate_key /etc/letsencrypt/live/renovavia.com/privkey.pem;\n    include /etc/letsencrypt/options-ssl-nginx.conf;\n    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;\n    server_tokens off;\n    add_header X-Content-Type-Options nosniff always;\n    add_header X-Frame-Options DENY always;\n    add_header Strict-Transport-Security \"max-age=31536000; includeSubDomains; preload\" always;\n    add_header Content-Security-Policy \"default-src 'self'; frame-ancestors 'none'; object-src 'none'\" always;\n    return 301 https://renovavia.ru\$request_uri;",
    $cfg
);

$cfg = str_replace(
    "add_header Content-Security-Policy \"default-src 'self'; frame-ancestors 'none'; object-src 'none'\" always;",
    "add_header Content-Security-Policy \"" . $cspFull . "\" always;\n    add_header Access-Control-Allow-Origin \$cors_origin always;\n    add_header Access-Control-Allow-Methods 'POST, GET, OPTIONS' always;\n    add_header Access-Control-Allow-Headers 'Content-Type, Authorization' always;",
    $cfg
);

$cfg = str_replace(
    "add_header Content-Security-Policy \"default-src 'self'; script-src 'self' 'unsafe-inline' https://mc.yandex.ru https://api-maps.yandex.ru https://yastatic.net https://unpkg.com https://challenges.cloudflare.com; style-src 'self' 'unsafe-inline' https://unpkg.com https://yastatic.net https://api-maps.yandex.ru; font-src 'self'; img-src 'self' data: blob: https://*.tile.openstreetmap.org https://*.yandex.ru https://*.yandex.net https://*.yastatic.net https://challenges.cloudflare.com; media-src 'self'; connect-src 'self' https://api.renovavia.ru https://mc.yandex.ru wss://mc.yandex.ru https://*.tile.openstreetmap.org https://challenges.cloudflare.com https://*.yandex.ru https://*.yandex.net https://yastatic.net https://api-maps.yandex.ru ; frame-src https://challenges.cloudflare.com https://www.openstreetmap.org; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self'; manifest-src 'self'; worker-src 'self' blob:\" always;",
    "add_header Content-Security-Policy \"" . $cspFull . "\" always;",
    $cfg
);

file_put_contents('/etc/nginx/sites-enabled/renovavia', $cfg);
echo "Config updated\n";
