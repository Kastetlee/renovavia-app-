<?php
require_once __DIR__ . '/lib.php';
$notifySecret = env('RV_NOTIFY_SECRET', '');
if ($notifySecret === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Not configured']);
    exit;
}
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if ($authHeader !== 'Bearer ' . $notifySecret) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Unauthorized']); exit; }
$botToken = env('TG_BOT_TOKEN', '');
$chatId   = '429236485';
$apiBase  = 'https://tg.renovavia.ru';

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    $data = $_POST;
}
if (!$data) {
    http_response_code(400);
    echo 'No data';
    exit;
}

$name    = $data['name']    ?? '';
$email   = $data['email']   ?? '';
$phoneRaw = $data['phone']   ?? '';
$phone   = $phoneRaw ?: '-';
$role    = $data['role']    ?? '';
$refCode = $data['refCode'] ?? '';
$ref     = $data['ref']     ?? 'прямой';
$ip      = $data['ip']      ?? '-';
$source  = $data['source']  ?? '';
$service = $data['service'] ?? '';
$amount  = $data['amount']  ?? '';
$paymentId = $data['paymentId'] ?? '';

if ($source === 'yookassa_callback' && $paymentId) {
    $text = "\xF0\x9F\x92\xB3 Оплата: $service\n"
          . "\xF0\x9F\x92\xB0 $amount \xE2\x82\xBD\n"
          . "\xF0\x9F\x93\xA7 $email\n"
          . "\xF0\x9F\x94\x91 PaymentId: $paymentId\n"
          . "\xE2\x9C\x85 Статус: succeeded";
} elseif ($source === 'send_form') {
    $formType = $data['formType'] ?? 'general';
    $message  = $data['message'] ?? '';
    $text = "\xF0\x9F\x93\x9D Форма: $formType\n"
          . "\xF0\x9F\x91\xA4 $name\n"
          . "\xF0\x9F\x93\xA7 $email\n"
          . "\xF0\x9F\x93\x9E $phone\n"
          . ($message ? "\xF0\x9F\x92\xAC $message\n" : '');
} else {
    $text = "\xF0\x9F\x97\x97 Регистрация: $name\n"
          . "\xF0\x9F\x93\x9E $phone\n"
          . "\xF0\x9F\x93\xA7 $email\n"
          . "\xF0\x9F\x8F\xB7 Роль: $role\n"
          . "\xF0\x9F\x94\x91 Код: $refCode\n"
          . "\xF0\x9F\x93\x8D От: $ref";
}

$tgPayload = json_encode([
    'chat_id' => $chatId,
    'text'    => $text,
]);

$ch = curl_init("$apiBase/bot$botToken/sendMessage");
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $tgPayload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
]);
$tgResult = curl_exec($ch);
$tgHttp   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$gsUrl = env('GS_SCRIPT_URL', '');
$gsData = http_build_query([
    'sheet'   => 'registrations',
    'name'    => $name,
    'email'   => $email,
    'phone'   => $phone,
    'role'    => $role,
    'date'    => $data['date'] ?? date('Y-m-d H:i:s'),
    'refCode' => $refCode,
    'ref'     => $ref,
    'ip'      => $ip,
]);

$ch2 = curl_init($gsUrl);
curl_setopt_array($ch2, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $gsData,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
]);
$gsResult = curl_exec($ch2);
curl_close($ch2);

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
