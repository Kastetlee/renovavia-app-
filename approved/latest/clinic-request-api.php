<?php
require_once __DIR__ . '/lib.php';
header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);

if (!rateLimit('clinic_request', 5, 300)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);

$input = getRequestInput();
$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');
$clinicName = trim($input['clinic_name'] ?? '');
$message = trim($input['message'] ?? '');

if (!$name || !$email || !$message) jsonOut(['ok' => false, 'error' => 'Заполните все обязательные поля'], 400);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['ok' => false, 'error' => 'Некорректный email'], 400);
if (mb_strlen($name) > 255) jsonOut(['ok' => false, 'error' => 'Слишком длинное имя'], 400);
if (mb_strlen($message) > 5000) jsonOut(['ok' => false, 'error' => 'Слишком длинное сообщение'], 400);
if ($phone && mb_strlen($phone) > 30) jsonOut(['ok' => false, 'error' => 'Некорректный телефон'], 400);
if ($clinicName && mb_strlen($clinicName) > 255) jsonOut(['ok' => false, 'error' => 'Слишком длинное название'], 400);

$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$ref = 'CR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

try {
    db()->prepare('INSERT INTO clinic_requests (name, email, phone, clinic_name, message, status, ip, reference) VALUES (?, ?, ?, ?, ?, \'new\', ?, ?)')
        ->execute([$name, $email, $phone, $clinicName, $message, $ip, $ref]);

    $requestId = (int)db()->lastInsertId();

    db()->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (1, \'clinic_request\', \'Новая заявка на подключение клиники\', ?)')
        ->execute([$ref . ' — ' . $name . ' (' . $email . ')']);

    $emailSent = false;
    $emailTo = 'partnership@renovavia.ru';
    $emailSubject = 'RenovaVia — заявка на подключение: ' . $name;
    $emailBody = "Новая заявка на подключение\n\n"
        . "Номер: {$ref}\n"
        . "Имя: {$name}\n"
        . "Email: {$email}\n"
        . "Телефон: {$phone}\n"
        . "Клиника: {$clinicName}\n"
        . "Сообщение:\n{$message}\n\n"
        . "Дата: " . date('d.m.Y H:i');
    $headers = "From: noreply@renovavia.ru\r\nContent-Type: text/plain; charset=utf-8";
    $emailSent = @mail($emailTo, $emailSubject, $emailBody, $headers, '-finfo@renovavia.ru');

    jsonOut(['ok' => true, 'reference' => $ref, 'email_sent' => $emailSent]);
} catch (Throwable $e) {
    error_log('clinic_request failed: ' . $e->getMessage());
    jsonOut(['ok' => false, 'error' => 'Ошибка сервера, попробуйте позже'], 500);
}