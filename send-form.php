<?php
require_once __DIR__ . '/lib.php';
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$allowedOrigins = ['https://renovavia.ru', 'https://renovavia.com', 'https://api.renovavia.ru'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $origin !== '' && !in_array($origin, $allowedOrigins, true)) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Invalid origin']); exit; }
header('Content-Type: application/json; charset=utf-8');
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('X-Robots-Tag: noindex, nofollow');
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

if (isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 4096) {
    http_response_code(413);
    echo json_encode(['ok' => false, 'error' => 'Request too large']);
    exit;
}

if (!rateLimit('form', 2, 30)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests']);
    exit;
}

$honeypot = isset($_POST['website']) ? trim($_POST['website']) : '';
if ($honeypot !== '') {
    http_response_code(200);
    echo json_encode(['ok' => true]);
    exit;
}

$turnstileToken = isset($_POST['cf-turnstile-response']) ? trim($_POST['cf-turnstile-response']) : '';
if ($turnstileToken) {
    require_once __DIR__ . '/lib.php';
    $turnstileSecret = env('TURNSTILE_SECRET', '');
    if ($turnstileSecret) {
        $verify = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($verify, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'secret=' . urlencode($turnstileSecret) . '&response=' . urlencode($turnstileToken) . '&remoteip=' . urlencode($clientIp),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
        ]);
        $result = curl_exec($verify);
        curl_close($verify);
        if ($result) {
            $json = json_decode($result, true);
            if (empty($json['success'])) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'Captcha verification failed']);
                exit;
            }
        }
    }
}

$formType = isset($_POST['form_type']) ? trim($_POST['form_type']) : '';
$allowedTypes = ['patient', 'doctor', 'contact', 'volunteer', 'feedback', 'cancel-subscription'];
if (!in_array($formType, $allowedTypes, true)) {
    $formType = 'general';
}

function getPost($key) {
    $val = '';
    if (isset($_POST[$key])) { $val = trim($_POST[$key]); }
    $lc = strtolower($key);
    if (!$val && isset($_POST[$lc])) { $val = trim($_POST[$lc]); }
    $uc = ucfirst($key);
    if (!$val && isset($_POST[$uc])) { $val = trim($_POST[$uc]); }
    return $val;
}

$name    = getPost('name');
$email   = getPost('email');
$phone   = getPost('phone');
$message = getPost('message');

$extraFields = [];
$skipKeys = ['name','Name','email','Email','phone','Phone','message','Message','form_type','website','consent_base','consent_comm','cf-turnstile-response'];
foreach ($_POST as $k => $v) {
    if (!in_array($k, $skipKeys, true) && !in_array(strtolower($k), array_map('strtolower', $skipKeys), true)) {
        $extraFields[$k] = mb_substr(trim($v), 0, 200);
    }
}

if (!$name || !$email) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing required fields']);
    exit;
}

$name    = mb_substr($name, 0, 100);
$email   = mb_substr($email, 0, 200);
$phone   = mb_substr($phone, 0, 30);
$message = mb_substr($message, 0, 2000);

$name    = str_replace(["\r", "\n"], '', $name);
$email   = str_replace(["\r", "\n"], '', $email);
$phone   = str_replace(["\r", "\n"], '', $phone);
$message = str_replace(["\r", "\n"], '', $message);

if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid email']);
    exit;
}

if (!preg_match('/^[\p{L}\p{N}\s\-\'.]+$/u', $name)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid name']);
    exit;
}

if ($phone && !preg_match('/^[\d\s\+\-\(\)]+$/', $phone)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid phone']);
    exit;
}

$safeFormType = preg_replace('/[^a-z_]/', '', $formType);
$to      = 'info@renovavia.ru';
$subject = 'RenovaVia: ' . $safeFormType;
$body    = "Форма: {$safeFormType}\nИмя: {$name}\nEmail: {$email}\nТелефон: {$phone}\n";
if ($message) { $body .= "Сообщение: {$message}\n"; }
foreach ($extraFields as $k => $v) {
    if ($v) { $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $k); $body .= "{$safeKey}: {$v}\n"; }
}
$headers = "From: noreply@renovavia.ru\r\nContent-Type: text/plain; charset=utf-8";

$sent = mail($to, $subject, $body, $headers, '-finfo@renovavia.ru');

if (!$sent) {
    require_once __DIR__ . '/lib.php';
    $mailApiUrl = 'http://127.0.0.1:8899/';
    $mailData = [
        'key'      => env('RV_SECRET_KEY', ''),
        'to'       => $to,
        'subject'  => $subject,
        'body'     => $body,
        'reply_to' => $email,
    ];
    $mailCh = curl_init($mailApiUrl);
    curl_setopt_array($mailCh, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($mailData),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $mailRes = curl_exec($mailCh);
    curl_close($mailCh);
    $sent = ($mailRes !== false);
}

$webhookData = [
    'name'     => $name,
    'email'    => $email,
    'phone'    => $phone,
    'message'  => $message,
    'formType' => $formType,
    'ip'       => $clientIp,
    'date'     => date('Y-m-d H:i:s'),
    'source'   => 'send_form',
];
foreach ($extraFields as $k => $v) {
    $webhookData[$k] = $v;
}

$ch = curl_init('http://127.0.0.1/notify-telegram.php');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($webhookData),
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . env('RV_NOTIFY_SECRET', '')],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 5,
    CURLOPT_CONNECTTIMEOUT => 3
]);
curl_exec($ch);
curl_close($ch);

$ipHash = substr(hash('sha256', $clientIp), 0, 16);
$logLine = date('Y-m-d H:i:s') . " | IP_hash={$ipHash} | Form={$formType} | Sent=" . ($sent ? '1' : '0') . "\n";
if (!file_put_contents(__DIR__ . '/rv_form.log', $logLine, FILE_APPEND | LOCK_EX)) {
    error_log('rv_form: log write failed');
}

if ($sent) {
    echo json_encode(['ok' => true]);
} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Request failed']);
}
