<?php
$html = file_get_contents('http://127.0.0.1:8000/register');
preg_match('/_csrf_token.*?value="([^"]+)"/', $html, $m);
$csrf = $m[1] ?? '';
echo "CSRF: $csrf\n";

if (!$csrf) {
    preg_match('/csrf-token.*?content="([^"]+)"/', $html, $m2);
    $csrf = $m2[1] ?? '';
    echo "CSRF meta: $csrf\n";
}

$ch = curl_init('http://127.0.0.1:8000/login');
$payload = http_build_query([
    '_csrf_token' => $csrf,
    'user[name]' => 'Konstantin Emelyanov',
    'user[email]' => 'info@renovavia.ru',
    'user[password]' => 'R3n0vaV1a2026Secure',
]);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded', 'X-Requested-With: XMLHttpRequest'],
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_COOKIEJAR => '/tmp/plausible-cookies.txt',
    CURLOPT_COOKIEFILE => '/tmp/plausible-cookies.txt',
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
echo "HTTP: $httpCode\n";
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
echo "Body (first 300): " . substr($body, 0, 300) . "\n";
