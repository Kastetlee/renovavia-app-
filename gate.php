<?php
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('X-Robots-Tag: noindex, nofollow');

$allowedOrigins = ['https://renovavia.ru', 'https://renovavia.com', 'https://api.renovavia.ru'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (!rateLimit('gate', 30, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($action === 'check') {
    $user = startSession();
    if ($user) {
        $stmt = db()->prepare('SELECT service, subscription_active, subscription_expires FROM payments WHERE user_id = ? AND service IN (\'flagman\',\'flagman_year\') AND subscription_active = 1 AND status = \'succeeded\' AND subscription_expires > NOW() ORDER BY created_at DESC LIMIT 1');
        $stmt->execute([$user['id']]);
        $sub = $stmt->fetch();
        jsonOut([
            'ok' => true,
            'authenticated' => true,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'verified' => (int)$user['verified'],
            ],
            'subscription' => $sub ? [
                'service' => $sub['service'],
                'active' => (int)$sub['subscription_active'],
                'expires' => $sub['subscription_expires'],
            ] : null,
        ]);
    }
    jsonOut(['ok' => true, 'authenticated' => false, 'user' => null, 'subscription' => null]);
}

jsonOut(['ok' => false, 'error' => 'Unknown action'], 400);
