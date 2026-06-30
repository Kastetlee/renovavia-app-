<?php
require_once __DIR__ . '/lib.php';
header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$yookassaIps = ['185.71.65.0/24','185.71.66.0/24','77.75.153.0/24','77.75.154.128/25','2a02:5180::/32'];
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$allowed = false;
foreach ($yookassaIps as $cidr) {
    if (strpos($cidr, '/') !== false) {
        list($subnet, $bits) = explode('/', $cidr);
        $bits = (int)$bits;
        if (filter_var($clientIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            if (strpos($subnet, ':') === false) continue;
            $ipBin = inet_pton($clientIp);
            $subBin = inet_pton($subnet);
            if (!$ipBin || !$subBin) continue;
            $mask = str_repeat("\xff", intdiv($bits, 8));
            $extra = $bits % 8;
            if ($extra) $mask .= chr(0xff << (8 - $extra));
            $mask = str_pad($mask, 16, "\x00");
            $allowed = ($ipBin & $mask) === ($subBin & $mask);
        } else {
            if (strpos($subnet, ':') !== false) continue;
            $ipl = ip2long($clientIp);
            $netl = ip2long($subnet);
            if ($ipl === false || $netl === false) continue;
            $mask = -1 << (32 - $bits);
            $allowed = ($ipl & $mask) === ($netl & $mask);
        }
        if ($allowed) break;
    } elseif ($clientIp === $cidr) { $allowed = true; break; }
}
if (!$allowed) { http_response_code(403); exit; }

$rawBody = file_get_contents('php://input');
$env = parse_ini_file('/etc/renovavia/.env');
$secretKey = $env['YOOKASSA_SECRET_KEY'] ?? '';

$signatureHeader = $_SERVER['HTTP_CONTENT_SIGNATURE'] ?? '';
if (!$signatureHeader || !$secretKey) { http_response_code(403); exit; }

$expectedSig = base64_encode(hash_hmac('sha256', $rawBody, $secretKey, true));
if (!hash_equals($expectedSig, $signatureHeader)) { http_response_code(403); exit; }

$input = json_decode($rawBody, true);
if (!$input) { http_response_code(400); exit; }

$event = $input['event'] ?? '';
$payment = $input['object'] ?? [];
$paymentId = $payment['id'] ?? '';
$status = $payment['status'] ?? '';

if ($event === 'payment.succeeded' && $paymentId) {
    $stmt = db()->prepare('SELECT id, user_id, service, amount FROM payments WHERE payment_id = ? AND status = \'pending\'');
    $stmt->execute([$paymentId]);
    $p = $stmt->fetch();
    if ($p) {
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        db()->prepare('UPDATE payments SET status = \'succeeded\', subscription_active = 1, subscription_expires = ? WHERE id = ?')
            ->execute([$expires, $p['id']]);
        db()->prepare('UPDATE payments SET subscription_active = 0 WHERE user_id = ? AND id != ? AND subscription_active = 1')
            ->execute([$p['user_id'], $p['id']]);
        db()->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (?, \'payment\', \'Подписка активирована\', ?)')
            ->execute([$p['user_id'], 'Тариф активирован до ' . date('d.m.Y', strtotime($expires))]);
    }
} elseif ($event === 'payment.canceled' && $paymentId) {
    db()->prepare('UPDATE payments SET status = \'canceled\' WHERE payment_id = ? AND status = \'pending\'')
        ->execute([$paymentId]);
} elseif ($event === 'refund.succeeded' && $paymentId) {
    db()->prepare('UPDATE payments SET status = \'refunded\', subscription_active = 0 WHERE payment_id = ?')
        ->execute([$paymentId]);
}

http_response_code(200);
echo json_encode(['ok' => true]);
