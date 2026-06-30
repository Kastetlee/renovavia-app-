<?php
header('Content-Type: application/json; charset=utf-8');
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('X-Robots-Tag: noindex, nofollow');

require_once __DIR__ . '/lib.php';

$SHOP_ID    = env('YOOKASSA_SHOP_ID', '');
$SECRET_KEY = env('YOOKASSA_SECRET_KEY', '');
if ($SECRET_KEY === '') { http_response_code(500); exit('Secret key not configured'); }

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

$clientIp = preg_replace('/[^0-9a-f.:]/', '', $_SERVER['REMOTE_ADDR']);
$yookassaCidrs = ['185.6.240.0/22','77.75.153.0/24','77.75.154.0/24'];
$isYookassaIp = false;
foreach ($yookassaCidrs as $cidr) {
    list($subnet, $bits) = explode('/', $cidr);
    $ipLong = ip2long($clientIp);
    $subnetLong = ip2long($subnet);
    $mask = -1 << (32 - (int)$bits);
    if ($ipLong !== false && $subnetLong !== false && ($ipLong & $mask) === ($subnetLong & $mask)) {
        $isYookassaIp = true;
        break;
    }
}

$signatureHeader = $_SERVER['HTTP_X_YOOKASSA_SIGNATURE'] ?? '';
if ($signatureHeader === '' && !$isYookassaIp) {
    $logEntry = date('Y-m-d H:i:s') . " | CALLBACK REJECT | No signature, non-YK IP=$clientIp\n";
    @file_put_contents(__DIR__ . '/payment.log', $logEntry, FILE_APPEND);
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Missing signature']);
    exit;
}
if ($signatureHeader !== '') {
    $expectedSig = base64_encode(hash_hmac('sha256', $rawInput, $SECRET_KEY, true));
    if (!hash_equals($expectedSig, $signatureHeader)) {
        $logEntry = date('Y-m-d H:i:s') . " | CALLBACK HMAC_FAIL | IP=$clientIp\n";
        @file_put_contents(__DIR__ . '/payment.log', $logEntry, FILE_APPEND);
        if (!$isYookassaIp) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid signature']);
            exit;
        }
    }
}

$event = $input['event'] ?? '';
$payment = $input['object'] ?? [];

$logEntry = date('Y-m-d H:i:s') . " | CALLBACK OK | Event=$event | IP=$clientIp | YK_IP=" . ($isYookassaIp?'yes':'no') . " | HMAC=" . ($signatureHeader?'yes':'no') . "\n";
@file_put_contents(__DIR__ . '/payment.log', $logEntry, FILE_APPEND);

if ($event === 'payment.waiting_for_capture') {
    $paymentId = $payment['id'] ?? '';
    if ($paymentId) {
        $ch = curl_init("https://api.yookassa.ru/v3/payments/$paymentId/capture");
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['amount' => $payment['amount']]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode($SHOP_ID . ':' . $SECRET_KEY),
                'Idempotence-Key: ' . 'capture-' . $paymentId,
            ],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
    echo json_encode(['ok' => true]);
    exit;
}

if ($event === 'payment.succeeded') {
    $paymentId = $payment['id'] ?? '';
    $amount    = $payment['amount']['value'] ?? '';
    $metadata  = $payment['metadata'] ?? [];
    $service   = $metadata['tariff'] ?? '';
    $email     = $metadata['email'] ?? '';
    $name      = $metadata['name'] ?? '';

    $receiptEmail = $payment['receipt']['customer']['email'] ?? '';
    if ($receiptEmail && $email && mb_strtolower(trim($receiptEmail)) !== mb_strtolower(trim($email))) {
        $logEntry = date('Y-m-d H:i:s') . " | YOOKASSA EMAIL_MISMATCH | PaymentId=$paymentId | MetaEmail=$email | ReceiptEmail=$receiptEmail\n";
        @file_put_contents(__DIR__ . '/payment.log', $logEntry, FILE_APPEND);
        $email = $receiptEmail;
    }

    $logEntry = date('Y-m-d H:i:s') . " | YOOKASSA SUCCESS | PaymentId=$paymentId | Service=$service | Amount=$amount\n";
    @file_put_contents(__DIR__ . '/payment.log', $logEntry, FILE_APPEND);

    try {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $userRow = $stmt->fetch();
        $userId = $userRow ? (int)$userRow['id'] : null;

        $isSubscription = 0;
        $servicesDef = [
            'flagman' => ['sub' => true],
            'flagman_year' => ['sub' => true],
            'clinic_map' => ['sub' => false],
        ];
        if (isset($servicesDef[$service]) && $servicesDef[$service]['sub']) $isSubscription = 1;
        $subExpires = null;
        $upgradeFrom = $metadata['upgrade_from'] ?? '';
        $upgradeDays = (int)($metadata['upgrade_days'] ?? 0);
        if ($isSubscription && $userId) {
            if ($upgradeFrom && $upgradeDays > 0) {
                $subExpires = date('Y-m-d H:i:s', time() + $upgradeDays * 86400);
            } elseif ($service === 'flagman_year') {
                $subExpires = date('Y-m-d H:i:s', strtotime('+1 year'));
            } else {
                $subExpires = date('Y-m-d H:i:s', strtotime('+1 month'));
            }
            db()->beginTransaction();
            db()->prepare('UPDATE payments SET subscription_active = 0 WHERE user_id = ? AND subscription_active = 1')->execute([$userId]);
        }

        $stmt = db()->prepare('INSERT INTO payments (user_id, payment_id, gateway, service, amount, status, email, name, is_subscription, subscription_active, subscription_expires) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = VALUES(status), subscription_active = VALUES(subscription_active), subscription_expires = VALUES(subscription_expires)');
        $stmt->execute([$userId, $paymentId, 'yookassa', $service, $amount, 'succeeded', $email, $name, $isSubscription, $isSubscription ? 1 : 0, $subExpires]);
        if ($isSubscription && $userId) {
            db()->commit();
        }
    } catch (Exception $e) {
        if ($isSubscription && $userId) {
            try { db()->rollBack(); } catch (Exception $e2) {}
        }
        @file_put_contents(__DIR__ . '/payment.log', date('Y-m-d H:i:s') . " | DB ERROR | " . $e->getMessage() . "\n", FILE_APPEND);
    }

    if ($email) {
        $ch = curl_init('http://127.0.0.1/notify-telegram.php');
        $n8nPaymentData = [
            'source' => 'yookassa_callback',
            'paymentId' => $paymentId,
            'service' => $service,
            'amount' => $amount,
            'status' => 'succeeded',
            'email' => $email,
            'name' => $name,
        ];
        $notifySecret = env('RV_NOTIFY_SECRET', '');
        $callbackHeaders = ['Content-Type: application/json'];
        if ($notifySecret) $callbackHeaders[] = 'Authorization: Bearer ' . $notifySecret;
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($n8nPaymentData),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $callbackHeaders,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }

    echo json_encode(['ok' => true]);
    exit;
}

if ($event === 'payment.canceled') {
    $paymentId = $payment['id'] ?? '';
    $logEntry = date('Y-m-d H:i:s') . " | YOOKASSA CANCELED | PaymentId=$paymentId\n";
    @file_put_contents(__DIR__ . '/payment.log', $logEntry, FILE_APPEND);
    try {
        db()->prepare('UPDATE payments SET status = ? WHERE payment_id = ?')->execute(['canceled', $paymentId]);
    } catch (Exception $e) {}
    echo json_encode(['ok' => true]);
    exit;
}

if ($event === 'refund.succeeded') {
    $paymentId = $payment['payment_id'] ?? $payment['id'] ?? '';
    $logEntry = date('Y-m-d H:i:s') . " | YOOKASSA REFUND | PaymentId=$paymentId\n";
    @file_put_contents(__DIR__ . '/payment.log', $logEntry, FILE_APPEND);
    try {
        db()->prepare('UPDATE payments SET status = ?, subscription_active = 0 WHERE payment_id = ?')->execute(['refunded', $paymentId]);
    } catch (Exception $e) {}
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => true]);
