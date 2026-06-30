<?php
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('X-Robots-Tag: noindex, nofollow');
$allowedOrigins = ['https://renovavia.ru', 'https://renovavia.com'];
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (!rateLimit('prereg', 5, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests']);
    exit;
}

$dataDir = __DIR__ . '/prereg_data';
if (!is_dir($dataDir)) mkdir($dataDir, 0700, true);

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['count'])) {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    $notifySecret = env('RV_NOTIFY_SECRET', '');
    if ($notifySecret && $authHeader !== 'Bearer ' . $notifySecret) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $count = 0;
    foreach (glob($dataDir . '/*.json') as $f) $count++;
    echo json_encode(['ok' => true, 'count' => $count]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

if (!verifyCsrf()) { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'CSRF']); exit; }

if (isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 4096) {
    http_response_code(413);
    echo json_encode(['ok' => false, 'error' => 'Request too large']);
    exit;
}

$clientIp = $_SERVER['REMOTE_ADDR'];
$clientIp = preg_replace('/[^0-9a-f.:]/', '', $clientIp);
$rateFile = sys_get_temp_dir() . '/rv_rate_prereg_' . md5($clientIp);
$now = time();
$fp = fopen($rateFile, 'c+');
if (flock($fp, LOCK_EX)) {
    $last = (int)fread($fp, 32);
    if ($now - $last < 30) {
        flock($fp, LOCK_UN);
        fclose($fp);
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'Too many requests']);
        exit;
    }
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, (string)$now);
    flock($fp, LOCK_UN);
}
fclose($fp);

$honeypot = isset($_POST['website']) ? trim($_POST['website']) : '';
if ($honeypot !== '') {
    echo json_encode(['ok' => true]);
    exit;
}

$turnstileToken = isset($_POST['cf-turnstile-response']) ? trim($_POST['cf-turnstile-response']) : '';
if ($turnstileToken !== '') {
$turnstileSecret = env('TURNSTILE_SECRET', '');
    $verifyCh = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($verifyCh, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => 'secret=' . urlencode($turnstileSecret) . '&response=' . urlencode($turnstileToken) . '&remoteip=' . urlencode($clientIp),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10
    ]);
    $verifyResult = curl_exec($verifyCh);
    curl_close($verifyCh);
    if ($verifyResult === false) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Turnstile verification failed']);
        exit;
    }
    $verifyData = json_decode($verifyResult, true);
    if (empty($verifyData['success'])) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Bot verification failed']);
        exit;
    }
}

$name = isset($_POST['Name']) ? trim($_POST['Name']) : '';
$email = isset($_POST['Email']) ? trim($_POST['Email']) : '';
$phone = isset($_POST['Phone']) ? trim($_POST['Phone']) : '';
$role = isset($_POST['Role']) ? trim($_POST['Role']) : '';
$ref = isset($_POST['Ref']) ? trim($_POST['Ref']) : '';
$date = date('c');

$allowedRoles = ['patient', 'relative', 'doctor', 'clinic', 'healthy'];
if (!in_array($role, $allowedRoles, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid role']);
    exit;
}

if ($name === '' || strlen($name) > 100 || mb_strlen($email, 'UTF-8') > 200 || mb_strlen($phone, 'UTF-8') > 30 || ($email === '' && $phone === '')) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Name and email or phone required']);
    exit;
}

$ipHash = substr(hash('sha256', $clientIp), 0, 16);
$refCode = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

$entry = [
    'name' => $name,
    'role' => $role,
    'date' => $date,
    'ref' => $ref,
    'refCode' => $refCode,
    'ip' => $ipHash,
    'ts' => time()
];

$id = uniqid('rv_', true);
file_put_contents($dataDir . '/' . $id . '.json', json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

$refFile = $dataDir . '/refs.json';
$refs = file_exists($refFile) ? json_decode(file_get_contents($refFile), true) : [];
$refs[$refCode] = ['id' => $id, 'email' => $email, 'name' => $name, 'role' => $role];
file_put_contents($refFile, json_encode($refs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);

$webhookData = [
    'name' => $name,
    'email' => $email,
    'phone' => $phone,
    'role' => $role,
    'date' => $date,
    'ref' => $ref,
    'refCode' => $refCode
];

$ch = curl_init('https://n8n.renovavia.ru/webhook/prereg');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($webhookData, JSON_UNESCAPED_UNICODE),
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => true
]);
curl_exec($ch);
curl_close($ch);

echo json_encode(['ok' => true, 'refCode' => $refCode]);
