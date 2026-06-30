<?php
require_once __DIR__ . '/lib.php';
header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);

$user = startSession();
if (!$user) jsonOut(['ok' => false, 'error' => 'Не авторизован'], 401);
$uid = (int)$user['id'];

if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF'], 403);

$input = getRequestInput();
$tariff = trim($input['tariff'] ?? '');
if (!$tariff) jsonOut(['ok' => false, 'error' => 'Не выбран тариф'], 400);

$tariffs = [
    'flagman' => ['price' => 490, 'title' => 'RenovaVia Восстановление — ФЛАГМАН', 'months' => 1, 'is_subscription' => 1],
    'flagman_year' => ['price' => 4900, 'title' => 'RenovaVia Восстановление — ФЛАГМАН годовой', 'months' => 12, 'is_subscription' => 1],
    'clinic_map' => ['price' => 3000, 'title' => 'RenovaVia для клиник — позиция на карте', 'months' => 0, 'is_subscription' => 0],
];

if (!isset($tariffs[$tariff])) jsonOut(['ok' => false, 'error' => 'Неизвестный тариф'], 400);
$t = $tariffs[$tariff];

$env = parse_ini_file('/etc/renovavia/.env');
$shopId = $env['YOOKASSA_SHOP_ID'] ?? '';
$secretKey = $env['YOOKASSA_SECRET_KEY'] ?? '';

if (!$shopId || !$secretKey) jsonOut(['ok' => false, 'error' => 'Платёжная система не настроена'], 500);

$idempotenceKey = bin2hex(random_bytes(16));

$periodText = $t['is_subscription'] ? ($t['months'] === 12 ? ' — подписка на 12 месяцев' : ' — подписка на 1 месяц') : ' — разовый платёж';

$paymentData = [
    'amount' => ['value' => number_format($t['price'], 2, '.', ''), 'currency' => 'RUB'],
    'confirmation' => ['type' => 'redirect', 'return_url' => 'https://renovavia.ru/pay-result.php'],
    'capture' => true,
    'description' => $t['title'] . $periodText,
    'metadata' => ['user_id' => $uid, 'tariff' => $tariff],
    'receipt' => [
        'customer' => ['email' => $user['email'] ?? ''],
        'items' => [['description' => $t['title'], 'quantity' => '1', 'amount' => ['value' => number_format($t['price'], 2, '.', ''), 'currency' => 'RUB'], 'vat_code' => 1, 'payment_subject' => 'service', 'payment_mode' => 'full_payment']]
    ]
];

$ch = curl_init('https://api.yookassa.ru/v3/payments');
curl_setopt($ch, CURLOPT_USERPWD, $shopId . ':' . $secretKey);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Idempotence-Key: ' . $idempotenceKey]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr) jsonOut(['ok' => false, 'error' => 'Платёжная система недоступна'], 502);

$result = json_decode($response, true);
if ($httpCode !== 200 && $httpCode !== 201) {
    $errMsg = $result['description'] ?? 'Ошибка платёжной системы';
    jsonOut(['ok' => false, 'error' => $errMsg], 502);
}

$paymentId = $result['id'] ?? '';
$confirmationUrl = $result['confirmation']['confirmation_url'] ?? '';

$expires = $t['is_subscription'] ? date('Y-m-d H:i:s', strtotime('+' . $t['months'] . ' months')) : null;

$isSub = $t['is_subscription'] ? 1 : 0;
$subActive = $t['is_subscription'] ? 0 : 0;

db()->prepare('INSERT INTO payments (user_id, payment_id, gateway, service, amount, status, email, name, is_subscription, subscription_active, subscription_expires) VALUES (?, ?, \'yookassa\', ?, ?, \'pending\', ?, ?, ?, ?, ?)')
    ->execute([$uid, $paymentId, $tariff, $t['price'], $user['email'] ?? '', $user['name'] ?? '', $isSub, $subActive, $expires]);

jsonOut(['ok' => true, 'payment_id' => $paymentId, 'confirmation_url' => $confirmationUrl]);
