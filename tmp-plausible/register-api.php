<?php
passthru("docker exec plausible_plausible_db_1 psql -U plausible -c \"DELETE FROM users WHERE email = 'info@renovavia.ru'\" 2>&1");
echo "Deleted\n";

$ch = curl_init('http://127.0.0.1:8000/register');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_POSTFIELDS => http_build_query([
        'user' => [
            'name' => 'Konstantin Emelyanov',
            'email' => 'info@renovavia.ru',
            'password' => 'R3n0vaV1a2026Secure',
        ]
    ]),
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
echo "HTTP: $httpCode\n";
echo "Headers: $headers\n";
echo "Body (first 500): " . substr($body, 0, 500) . "\n";
