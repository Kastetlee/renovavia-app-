<?php
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header_remove('X-Powered-By');
header('X-Robots-Tag: noindex, nofollow');

$checks = [];

$ch = curl_init('https://renovavia.ru/');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_NOBODY => true,
    CURLOPT_TIMEOUT => 5,
    CURLOPT_SSL_VERIFYPEER => true,
]);
curl_exec($ch);
$hcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$sslVerify = 0;
$info = curl_getinfo($ch);
$sslVerify = isset($info['ssl_verify_result']) ? $info['ssl_verify_result'] : 0;
curl_close($ch);

$checks['https'] = $hcode === 200 ? 'OK' : 'FAIL (' . $hcode . ')';
$checks['ssl_verify'] = $sslVerify === 0 ? 'OK' : 'FAIL (' . $sslVerify . ')';

$hdrs = get_headers('https://renovavia.ru/', 1);
$checks['hsts'] = isset($hdrs['Strict-Transport-Security']) ? 'OK' : 'MISSING';
$checks['x_frame'] = isset($hdrs['X-Frame-Options']) ? 'OK' : 'MISSING';
$checks['x_content_type'] = isset($hdrs['X-Content-Type-Options']) ? 'OK' : 'MISSING';
$checks['csp'] = isset($hdrs['Content-Security-Policy']) ? 'OK' : 'MISSING';
$checks['referrer_policy'] = isset($hdrs['Referrer-Policy']) ? 'OK' : 'MISSING';
$checks['permissions_policy'] = isset($hdrs['Permissions-Policy']) ? 'OK' : 'MISSING';

$caa = trim(shell_exec('dig CAA renovavia.ru +short 2>/dev/null'));
$checks['caa'] = $caa !== '' ? 'OK (' . $caa . ')' : 'MISSING';

$ds = trim(shell_exec('dig DS renovavia.ru +short 2>/dev/null'));
$checks['dnssec'] = $ds !== '' ? 'OK' : 'MISSING (enable in Cloudflare dashboard)';

$dotComCaa = trim(shell_exec('dig CAA renovavia.com +short 2>/dev/null'));
$checks['caa_com'] = $dotComCaa !== '' ? 'OK' : 'MISSING (add in Timeweb panel)';

foreach (['/.git/', '/.env', '/.claude/', '/rv_prereg.log'] as $path) {
    $url = 'https://renovavia.ru' . $path;
    $ctx = stream_context_create(['http' => ['method' => 'HEAD', 'timeout' => 3]]);
    $resp = @get_headers($url, 1, $ctx);
    $code = is_array($resp) && isset($resp[0]) ? (int)substr($resp[0], 9, 3) : 0;
    $key = str_replace(['/', '.', '_'], '', ltrim($path, '/'));
    $checks['block_' . $key] = ($code === 403 || $code === 404) ? 'OK (403/404)' : 'FAIL (' . $code . ')';
}

echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
