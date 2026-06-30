<?php
require_once __DIR__ . '/lib.php';
securityHeaders('application/json; charset=utf-8');
rvSessionStart();

header('X-Robots-Tag: noindex, nofollow');

$allowedOrigins = ['https://renovavia.ru', 'https://renovavia.com'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
}
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (!rateLimit('auth', 30, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests. Try again later.']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'register':
        doRegister();
        break;
    case 'verify':
        doVerify();
        break;
    case 'login':
        doLogin();
        break;
    case 'logout':
        doLogout();
        break;
    case 'reset-request':
        doResetRequest();
        break;
    case 'totp-verify':  doTotpVerify(); break;
    case 'reset-confirm':
        doResetConfirm();
        break;
    case 'me':
        doMe();
        break;
    case 'login-form':
        showLoginForm();
        break;
    case 'send-otp':
        doSendOtp();
        break;
    case 'verify-otp':
        doVerifyOtp();
        break;
    case 'update':
        doUpdate();
        break;
    case 'diary-save':
        doDiarySave();
        break;
    case 'diary-load':
        doDiaryLoad();
        break;
    case 'diary-export':
        doDiaryExport();
        break;
    case 'csrf-token':
        doCsrfToken();
        break;
    case 'send-sms':
        doSendSms();
        break;
    default:
        jsonOut(['ok' => false, 'error' => 'Unknown action'], 400);
}

function sendSms(string $phone, string $message): bool {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) < 10) return false;

    $smsLog = __DIR__ . '/data/sms.log';
    $dataDir = dirname($smsLog);
    if (!is_dir($dataDir)) mkdir($dataDir, 0750, true);

    $phoneHash = substr(hash('sha256', $phone), 0, 16);
    $logLine = date('Y-m-d H:i:s') . " | SMS to hash={$phoneHash}\n";
    file_put_contents($smsLog, $logLine, FILE_APPEND | LOCK_EX);

    $smsProvider = env('SMS_PROVIDER', '');
    if ($smsProvider === 'smsaero') {
        $email = env('SMSAERO_EMAIL', '');
        $apiKey = env('SMSAERO_API_KEY', '');
        if ($email && $apiKey) {
            $ch = curl_init('https://api.smsaero.ru/v2/sms/send');
            curl_setopt_array($ch, [
                CURLOPT_USERPWD => $email . ':' . $apiKey,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => ['number' => $phone, 'text' => $message, 'sign' => 'RenovaVia'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
            ]);
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $httpCode === 200;
        }
    }


    $emailTo = $phone . '@sms.renovavia.ru';
    $subject = 'Код RenovaVia';
    $headers = "From: info@renovavia.ru\r\nContent-Type: text/plain; charset=utf-8";
    @mail($emailTo, $subject, $message, $headers);

    return true;
}

function doSendSms(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('sms', 3, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы. Подождите минуту'], 429);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $phone = trim($input['phone'] ?? '');
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) < 10) jsonOut(['ok' => false, 'error' => 'Некорректный номер телефона'], 400);
    if (strlen($phone) > 15) jsonOut(['ok' => false, 'error' => 'Номер телефона слишком длинный'], 400);
    $phone = '+' . $phone;

    $smsMode = $input['mode'] ?? 'register';
    if ($smsMode === 'login') {
        $stmt = db()->prepare('SELECT id FROM users WHERE phone = ? AND active = 1');
        $stmt->execute([$phone]);
        if (!$stmt->fetch()) jsonOut(['ok' => false, 'error' => 'Номер не зарегистрирован'], 404);
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE phone = ? AND active = 1');
        $stmt->execute([$phone]);
        if ($stmt->fetch()) jsonOut(['ok' => false, 'error' => 'Этот номер уже зарегистрирован'], 409);
    }

    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', time() + 600);

    db()->prepare('DELETE FROM sms_codes WHERE phone = ? AND verified = 0')->execute([$phone]);
    db()->prepare('INSERT INTO sms_codes (phone, code, ip, expires) VALUES (?, ?, ?, ?)')->execute([$phone, $code, $_SERVER['REMOTE_ADDR'] ?? '', $expires]);

    $sent = sendSms($phone, "RenovaVia: ваш код $code. Действителен 15 мин.");

    if (defined('STDIN') || php_sapi_name() === 'cli') {
        echo "[SMS] Code: {$code}\n";
    }

    jsonOut(['ok' => true, 'sent' => $sent]);
}

function doCsrfToken(): void {
    try {
        $csrf = generateStatelessCsrf();
        jsonOut(['ok' => true, 'csrf_token' => $csrf['token']]);
    } catch (Exception $e) {
        jsonOut(['ok' => false, 'error' => 'CSRF generation failed'], 500);
    }
}

function doRegister(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 8192) jsonOut(['ok' => false, 'error' => 'Request too large'], 413);
    if (!rateLimit('reg', 3, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $honeypot = ($input['website'] ?? '');
    if ($honeypot !== '') { jsonOut(['ok' => true]); }

    $clientIp = preg_replace('/[^0-9a-f.:]/', '', $_SERVER['REMOTE_ADDR']);

    $mode = trim($input['mode'] ?? '');
    if (!in_array($mode, ['recovery', 'healthy'], true)) jsonOut(['ok' => false, 'error' => 'Выберите вашу ситуацию'], 400);
    $role = ($mode === 'recovery') ? 'patient' : 'healthy';

    $phone = trim($input['phone'] ?? '');
    $phone = preg_replace('/[^0-9]/', '', $phone);
    $hasPhone = strlen($phone) >= 10;
    $phoneFormatted = $hasPhone ? '+' . $phone : null;

    $smsCode = preg_replace('/[^0-9]/', '', trim($input['sms_code'] ?? ''));
    $smsVerified = 0;
    if ($hasPhone && strlen($smsCode) === 6) {
        $smsStmt = db()->prepare('SELECT id FROM sms_codes WHERE phone = ? AND code = ? AND verified = 1 AND expires > NOW() ORDER BY created_at DESC LIMIT 1');
        $smsStmt->execute([$phoneFormatted, $smsCode]);
        if ($smsStmt->fetch()) { $smsVerified = 1; }
    } elseif (!$hasPhone) {
        $smsVerified = 0;
    }

    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $ref = trim($input['ref'] ?? '');

    if ($name === '' || $password === '' || $email === '') jsonOut(['ok' => false, 'error' => 'Имя, email и пароль обязательны'], 400);
    if (mb_strlen($password) < 8) jsonOut(['ok' => false, 'error' => 'Пароль минимум 8 символов'], 400);
    if (mb_strlen($password) > 72) jsonOut(['ok' => false, 'error' => 'Пароль слишком длинный'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['ok' => false, 'error' => 'Некорректный email'], 400);

    if ($hasPhone) {
        $phoneCheck = db()->prepare('SELECT id FROM users WHERE phone = ? AND active = 1');
        $phoneCheck->execute([$phoneFormatted]);
        if ($phoneCheck->fetch()) jsonOut(['ok' => false, 'error' => 'Этот номер уже зарегистрирован'], 409);
    }

    if ($email !== '') {
        $emailCheck = db()->prepare('SELECT id FROM users WHERE email = ? AND active = 1');
        $emailCheck->execute([$email]);
        if ($emailCheck->fetch()) jsonOut(['ok' => false, 'error' => 'Этот email уже используется'], 409);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $verifyToken = generateToken(32);
    $refCode = strtoupper(bin2hex(random_bytes(4)));

    $stmt = db()->prepare('INSERT INTO users (email, password_hash, name, phone, role, mode, sms_verified, verify_token, ref_code, referred_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$email, $hash, $name, $phoneFormatted, $role, $mode, $smsVerified, hash('sha256', $verifyToken), $refCode, $ref ?: null]);

    $userId = (int)db()->lastInsertId();

    // 152-FZ: write consent records at registration
    $consentTypes = ['personal', 'health'];
    $consentIp = preg_replace('/[^0-9a-f.:]/', '', $_SERVER['REMOTE_ADDR']);
    $consentUa = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
    db()->exec("CREATE TABLE IF NOT EXISTS consents (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        consent_type ENUM('personal','health','analytics','functional') NOT NULL,
        granted TINYINT(1) NOT NULL DEFAULT 1,
        ip VARCHAR(45) NOT NULL DEFAULT '',
        user_agent VARCHAR(500) NOT NULL DEFAULT '',
        granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        revoked_at DATETIME DEFAULT NULL,
        INDEX idx_user_type (user_id, consent_type),
        INDEX idx_granted (granted),
        INDEX idx_revoked_at (revoked_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $consIns = db()->prepare('INSERT INTO consents (user_id, consent_type, granted, ip, user_agent) VALUES (?, ?, 1, ?, ?)');
    foreach ($consentTypes as $ct) {
        $consIns->execute([$userId, $ct, $consentIp, $consentUa]);
    }

    $mailSent = false;
    if ($email !== '') {
        $verifyUrl = 'https://renovavia.ru/auth.php?action=verify&token=' . $verifyToken;
        $subject = 'Подтверждение регистрации — RenovaVia';
        $body = "Здравствуйте, $name!\n\nВы зарегистрировались на RenovaVia.\n\nДля подтверждения email перейдите по ссылке:\n$verifyUrl\n\nСсылка действительна 24 часа.\n\nЕсли вы не регистрировались — просто проигнорируйте это письмо.\n\nС уважением,\nRenovaVia\nhttps://renovavia.ru";

        $headers = [];
        $headers[] = 'From: RenovaVia <info@renovavia.ru>';
        $headers[] = 'Reply-To: info@renovavia.ru';
        $headers[] = 'Content-Type: text/plain; charset=utf-8';
        $mailSent = mail($email, $subject, $body, implode("\r\n", $headers), '-f info@renovavia.ru');

        if (!$mailSent) {
            $mailApiUrl = 'http://127.0.0.1:8899/';
            $mailData = [
                'key'      => env('RV_SECRET_KEY', ''),
                'to'       => $email,
                'subject'  => $subject,
                'body'     => $body,
                'reply_to' => 'info@renovavia.ru',
            ];
            $mailCh = curl_init($mailApiUrl);
            curl_setopt_array($mailCh, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query($mailData),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            curl_exec($mailCh);
            curl_close($mailCh);
        }
    }

    $webhookData = [
        'userId'   => $userId,
        'name'     => $name,
        'email'    => $email,
        'phone'    => $phone,
        'role'     => $role,
        'mode'     => $mode,
        'refCode'  => $refCode,
        'ref'      => $ref,
        'date'     => date('Y-m-d H:i:s'),
        'source'   => 'auth_register',
        'ip'       => $clientIp,
        'mailSent' => $mailSent,
    ];

     $ch = curl_init('https://renovavia.ru/notify-telegram.php');
     curl_setopt_array($ch, [
         CURLOPT_POST           => true,
         CURLOPT_POSTFIELDS     => json_encode($webhookData),
         CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . env('RV_NOTIFY_SECRET', '')],
         CURLOPT_RETURNTRANSFER => true,
         CURLOPT_TIMEOUT        => 10,
         CURLOPT_CONNECTTIMEOUT => 5,
     ]);
     curl_exec($ch);
     curl_close($ch);

    rvSessionStart();
    $_SESSION['uid'] = $userId;
    session_regenerate_id(true);

    jsonOut(['ok' => true, 'refCode' => $refCode, 'verifyNeeded' => true]);
}

function doVerify(): void {
    $token = trim($_GET['token'] ?? '');
    if ($token === '' || strlen($token) < 16) jsonOut(['ok' => false, 'error' => 'Неверный токен'], 400);
    $tokenHash = hash('sha256', $token);

    $stmt = db()->prepare('SELECT id, name, email FROM users WHERE verify_token = ? AND verified = 0 AND active = 1 AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)');
    $stmt->execute([$tokenHash]);
    $user = $stmt->fetch();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Токен не найден или уже подтверждён'], 404);

    db()->prepare('UPDATE users SET verified = 1, verify_token = \'\' WHERE id = ?')->execute([$user['id']]);
    cspHeader(true);
    header('Content-Type: text/html; charset=utf-8');
    $n = cspNonce();
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Email подтверждён — RenovaVia</title><style nonce="'.htmlspecialchars($n, ENT_QUOTES, 'UTF-8').'">body{display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#0d1b2a;color:#e0e1dd;font-family:PT Sans,sans-serif}div{text-align:center;max-width:460px;padding:40px 20px}h1{color:#1b998b;font-size:28px}p{line-height:1.6;color:#6b7c8d}a{display:inline-block;margin-top:20px;padding:12px 32px;background:#1b998b;color:#fff;text-decoration:none;border-radius:8px;font-weight:600}</style></head><body><div><h1>Email подтверждён!</h1><p>Ваш аккаунт на RenovaVia активирован. Теперь вы можете войти в личный кабинет.</p><a href="/auth.php?action=login-form">Войти</a></div></body></html>';
    exit;
}

function doLogin(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('login', 5, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $login = trim($input['email'] ?? $input['login'] ?? $input['phone'] ?? '');
    $password = $input['password'] ?? '';

    if ($login === '' || $password === '') jsonOut(['ok' => false, 'error' => 'Телефон/email и пароль обязательны'], 400);

    $loginField = (strpos($login, '@') !== false) ? 'email' : 'phone';
    $allowedFields = ['email', 'phone'];
    if (!in_array($loginField, $allowedFields, true)) jsonOut(['ok' => false, 'error' => 'Invalid login field'], 400);
    $stmt = db()->prepare("SELECT id, name, email, phone, role, mode, password_hash, verified, badges, ref_code FROM users WHERE $loginField = ? AND active = 1");
    $stmt->execute([$login]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonOut(['ok' => false, 'error' => 'Неверный логин или пароль'], 401);
    }

    rvSessionStart();
    $_SESSION['uid'] = (int)$user['id'];
    session_regenerate_id(true);

    // очищаем старые куки без domain
    setcookie('PHPSESSID', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('PHPSESSID', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); // без domain — сброс cookie без домена
    setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);

    issueAuthToken($user['id']);

    jsonOut([
        'ok' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? '',
            'role' => $user['role'],
            'mode' => $user['mode'] ?? 'recovery',
            'verified' => (int)$user['verified'],
            'badges' => $user['badges'] ? json_decode($user['badges'], true) : [],
            'ref_code' => $user['ref_code'] ?? '',
        ]
    ]);
}

function doTotpVerify(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $email = trim($input['email'] ?? '');
    $code = trim($input['code'] ?? '');
    if (!$email || !$code) jsonOut(['ok' => false, 'error' => 'Email и код обязательны'], 400);
    if (!totpBackoffCheck('login_' . md5($email))) jsonOut(['ok' => false, 'error' => 'Слишком много попыток. Повторите позже.'], 429);
    if (!rateLimit('totp_verify_' . md5($email), 5, 300)) jsonOut(['ok' => false, 'error' => 'Слишком много попыток. Попробуйте через 5 минут.'], 429);
    $userSt = db()->prepare('SELECT id, name, role, phone, totp_secret, totp_enabled FROM users WHERE email = ? AND active = 1');
    $userSt->execute([$email]);
    $user = $userSt->fetch();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Пользователь не найден'], 404);
    if (empty($user['totp_enabled']) || !$user['totp_secret']) jsonOut(['ok' => false, 'error' => '2FA не включена'], 400);
    $secret = decryptTotpSecret($user['totp_secret']);
    if (!$secret) jsonOut(['ok' => false, 'error' => 'Ошибка расшифровки TOTP'], 500);
    $g2fa = new PragmaRX\Google2FA\Google2FA();
    if (!$g2fa->verifyKey($secret, $code)) {
        if (strlen($code) >= 10 && verifyBackupCode($code, (int)$user['id'])) {
            totpBackoffClear('login_' . md5($email));
            rvSessionStart();
            $_SESSION['uid'] = (int)$user['id'];
            issueAuthToken($user['id']);
            $role = $user['role'] ?? 'patient';
            $cabinet = $role === 'healthy' ? '/health.php' : ($role === 'relative' ? '/monitoring.php' : '/me.php');
            jsonOut(['ok' => true, 'redirect' => $cabinet, 'email' => $email, 'backup_used' => true]);
        }
        totpBackoffFail('login_' . md5($email));
        jsonOut(['ok' => false, 'error' => 'Неверный код', 'hint' => 'Если потеряли телефон — используйте recovery-код (XXXX-XXXX-XXXX)'], 403);
    }
    totpBackoffClear('login_' . md5($email));
    rvSessionStart();
    $_SESSION['uid'] = (int)$user['id'];
    issueAuthToken($user['id']);
    $loginToken = issueLoginToken($user['id']);
    $_SESSION['pending_rvt'] = $loginToken;
    $_SESSION['pending_rvt_uid'] = (int)$user['id'];
    $_SESSION['pending_rvt_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
    $_SESSION['pending_rvt_ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $role = $user['role'] ?? 'patient';
    $cabinet = $role === 'healthy' ? '/health.php' : ($role === 'relative' ? '/monitoring.php' : '/me.php');
    jsonOut(['ok' => true, 'redirect' => $cabinet, 'email' => $email]);
}

function doLogout(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    rvSessionStart();
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (empty($_SESSION['uid'])) {
        $tokenUid = verifyAuthToken();
        if ($tokenUid) {
            $_SESSION['uid'] = $tokenUid;
        }
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); // без domain — сброс cookie без домена
    setcookie('PHPSESSID', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('PHPSESSID', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    if (isset($_COOKIE['rv_auth'])) {
        $parts = explode(':', $_COOKIE['rv_auth'], 2);
        if (count($parts) === 2 && is_numeric($parts[0])) {
            $rawToken = hash('sha256', $parts[1]);
            revokeAuthToken($rawToken);
        }
    }
    header('Location: /login.html', true, 303);
    exit;
}

function doResetRequest(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('reset', 3, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $email = trim($input['email'] ?? '');
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['ok' => false, 'error' => 'Укажите корректный email'], 400);

    $stmt = db()->prepare('SELECT id, name FROM users WHERE email = ? AND active = 1 AND verified = 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $token = generateToken(32);
        $expires = date('Y-m-d H:i:s', time() + 3600);
        db()->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?')->execute([hash('sha256', $token), $expires, $user['id']]);

        $resetUrl = 'https://renovavia.ru/reset.html?token=' . $token;
        $subject = 'Сброс пароля — RenovaVia';
        $body = "Здравствуйте, {$user['name']}!\n\nВы запросили сброс пароля на RenovaVia.\n\nПерейдите по ссылке, чтобы установить новый пароль:\n$resetUrl\n\nСсылка действительна 1 час.\n\nЕсли вы не запрашивали сброс — проигнорируйте это письмо.\n\nRenovaVia\nhttps://renovavia.ru";

        $headers = [];
        $headers[] = 'From: RenovaVia <info@renovavia.ru>';
        $headers[] = 'Reply-To: info@renovavia.ru';
        $headers[] = 'Content-Type: text/plain; charset=utf-8';
        $mailSent = mail($email, $subject, $body, implode("\r\n", $headers), '-f info@renovavia.ru');

        if (!$mailSent) {
            $mailApiUrl = 'http://127.0.0.1:8899/';
            $mailData = [
                'key'      => env('RV_SECRET_KEY', ''),
                'to'       => $email,
                'subject'  => $subject,
                'body'     => $body,
                'reply_to' => 'info@renovavia.ru',
            ];
            $mailCh = curl_init($mailApiUrl);
            curl_setopt_array($mailCh, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query($mailData),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            curl_exec($mailCh);
            curl_close($mailCh);
        }
    }

    jsonOut(['ok' => true]);
}

function doResetConfirm(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('reset_confirm', 5, 300)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $token = trim($input['token'] ?? '');
    $password = $input['password'] ?? '';

    if ($token === '' || $password === '') jsonOut(['ok' => false, 'error' => 'Токен и новый пароль обязательны'], 400);
    if (mb_strlen($password) < 8) jsonOut(['ok' => false, 'error' => 'Пароль минимум 8 символов'], 400);
    if (mb_strlen($password) > 72) jsonOut(['ok' => false, 'error' => 'Пароль слишком длинный'], 400);

    $stmt = db()->prepare('SELECT id, name FROM users WHERE reset_token = ? AND reset_expires > NOW() AND active = 1');
    $stmt->execute([hash('sha256', $token)]);
    $user = $stmt->fetch();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Токен устарел или не найден'], 404);

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    db()->prepare('UPDATE users SET password_hash = ?, reset_token = \'\', reset_expires = NULL WHERE id = ?')->execute([$hash, $user['id']]);

    jsonOut(['ok' => true]);
}

function doMe(): void {
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Не авторизован'], 401);

    $stmt = db()->prepare('SELECT p.service, p.amount, p.status, p.gateway, p.is_subscription, p.subscription_active, p.subscription_expires, p.created_at FROM payments p WHERE p.user_id = ? ORDER BY p.created_at DESC LIMIT 20');
    $stmt->execute([$user['id']]);
    $payments = $stmt->fetchAll();

    $subStmt = db()->prepare('SELECT service, subscription_active, subscription_expires FROM payments WHERE user_id = ? AND service IN (\'flagman\',\'flagman_year\') AND subscription_active = 1 AND status = \'succeeded\' AND subscription_expires > NOW() ORDER BY created_at DESC LIMIT 1');
    $subStmt->execute([$user['id']]);
    $sub = $subStmt->fetch();

    jsonOut([
        'ok' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? '',
            'role' => $user['role'],
            'mode' => $user['mode'] ?? 'recovery',
            'verified' => (int)$user['verified'],
            'badges' => $user['badges'] ? json_decode($user['badges'], true) : [],
            'ref_code' => $user['ref_code'] ?? '',
            'ref_count' => (function() use ($user) { $s = db()->prepare('SELECT COUNT(*) FROM users WHERE referred_by=?'); $s->execute([$user['ref_code'] ?? '']); return (int)$s->fetchColumn(); })(),
            'kinship_confirmed' => (int)($user['kinship_confirmed'] ?? 0),
        ],
        'payments' => $payments,
        'subscription' => $sub ? [
            'service' => $sub['service'],
            'active' => (int)$sub['subscription_active'],
            'expires' => $sub['subscription_expires'],
        ] : null,
        'csrf_token' => csrfToken(),
    ]);
}
function doSendOtp(): void {
    rvSessionStart();
    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $redirect = trim($input['redirect'] ?? '');
    $hasRedirect = ($redirect !== '');
    $redirect = validateRedirect($redirect, '/auth.php?action=login-form');
    $email = trim($input['email'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        cspHeader(true);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $url = $redirect . (strpos($redirect, '?') !== false ? '&' : '?') . 'error=' . urlencode('CSRF token missing');
        if ($email) $url .= '&email=' . urlencode($email);
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"></head><body style="background:#0d1b2a;color:#e0e1dd;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0"><div style="text-align:center"><p style="color:#5eead4">Код отправлен, загрузка...</p><p><a href="' . htmlspecialchars($url) . '" style="color:#1b998b">Далее</a></p></div></body></html>';
        exit;
    }
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['ok' => false, 'error' => 'Некорректный email'], 400);
    $email = mb_substr($email, 0, 200);
    $clientIp = $_SERVER['REMOTE_ADDR'];
    $clientIp = preg_replace('/[^0-9a-f.:]/', '', $clientIp);
    $userSt = db()->prepare('SELECT totp_enabled, totp_secret, totp_grace_expires FROM users WHERE email = ? AND active = 1');
    $userSt->execute([$email]);
    $userRow = $userSt->fetch();
    if ($userRow && !empty($userRow['totp_enabled']) && $userRow['totp_secret']) {
        $graceActive = $userRow['totp_grace_expires'] && strtotime($userRow['totp_grace_expires']) > time();
        if (!$graceActive) {
            $_SESSION['totp_email'] = $email;
            jsonOut(['ok' => true, 'totp_required' => true, 'email' => $email]);
        }
    }
    if (!rateLimit('otp_send_' . md5($email), 4, 900)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы для этого адреса. Попробуйте через 15 минут.'], 429);
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', time() + 600);
    db()->prepare('DELETE FROM otp_codes WHERE email = ? AND verified = 0')->execute([$email]);
    db()->prepare('INSERT INTO otp_codes (email, code, ip, expires) VALUES (?, ?, ?, ?)')->execute([$email, $code, $clientIp, $expires]);
    $_SESSION['otp'] = ['hash' => password_hash($code, PASSWORD_DEFAULT), 'email' => $email, 'expires' => time() + 600, 'attempts' => 0];
    $subject = 'Код подтверждения — RenovaVia';
    $body = "Ваш код подтверждения: $code\n\nКод действителен 15 минут.\n\nЕсли вы не запрашивали код — проигнорируйте это письмо.\n\nRenovaVia\nhttps://renovavia.ru";
    $headers = "From: RenovaVia <info@renovavia.ru>\r\nReply-To: info@renovavia.ru\r\nContent-Type: text/plain; charset=utf-8";
    $sent = mail($email, $subject, $body, $headers, '-f info@renovavia.ru');
    if (!$sent) {
        $mailApiUrl = 'http://127.0.0.1:8899/';
        $mailData = ['key' => env('RV_SECRET_KEY', ''), 'to' => $email, 'subject' => $subject, 'body' => $body, 'reply_to' => 'info@renovavia.ru'];
        $mailCh = curl_init($mailApiUrl);
        curl_setopt_array($mailCh, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($mailData), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5]);
        $sent = curl_exec($mailCh) !== false;
        curl_close($mailCh);
    }
    if ($hasRedirect) {
        $_SESSION['otp_email'] = $email;
        $url = $redirect . (strpos($redirect, '?') !== false ? '&' : '?') . 'otp=sent&email=' . urlencode($email);
        cspHeader(true);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url) . '"></head><body style="background:#0d1b2a;color:#e0e1dd;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0"><div style="text-align:center"><p style="color:#5eead4">Код отправлен, загрузка...</p><p><a href="' . htmlspecialchars($url) . '" style="color:#1b998b">Далее</a></p></div></body></html>';
        exit;
    }
    jsonOut(['ok' => true, 'sent' => $sent]);
}

function doVerifyOtp(): void {
    rvSessionStart();
    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $email = trim($input['email'] ?? '');
    $code = trim($input['code'] ?? '');
    $redirect = trim($input['redirect'] ?? '');
    $isForm = empty($_SERVER['HTTP_X_CSRF_TOKEN']) && empty($_SERVER['HTTP_X_RV_TOKEN']);
    $loginFormUrl = '/auth.php?action=login-form';
    $errorRedirect = ($isForm && $redirect !== '') ? $loginFormUrl : null;

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if ($errorRedirect !== null) {
            $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
            $params = 'error=' . urlencode('Ошибка безопасности. Попробуйте снова.');
            if ($email) $params .= '&email=' . urlencode($email) . '&otp=sent';
            header('Location: ' . $loginFormUrl . $sep . $params);
            exit;
        }
        jsonOut(['ok' => false, 'error' => 'CSRF token missing'], 403);
    }
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    if (!rateLimit('verify_otp', 10, 300)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);
    if (!$email || !$code) {
        if ($errorRedirect !== null) {
            $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
            $params = 'error=' . urlencode('Email и код обязательны');
            if ($email) $params .= '&email=' . urlencode($email) . '&otp=sent';
            header('Location: ' . $loginFormUrl . $sep . $params);
            exit;
        }
        jsonOut(['ok' => false, 'error' => 'Email и код обязательны'], 400);
    }
    $email = mb_substr($email, 0, 200);
    $code = preg_replace('/[^0-9]/', '', $code);
    if (strlen($code) !== 6) {
        if ($errorRedirect !== null) {
            $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
            $params = 'error=' . urlencode('Код должен быть 6 цифр') . '&email=' . urlencode($email) . '&otp=sent';
            header('Location: ' . $loginFormUrl . $sep . $params);
            exit;
        }
        jsonOut(['ok' => false, 'error' => 'Код должен быть 6 цифр'], 400);
    }
    if (!empty($_SESSION['otp']) && $_SESSION['otp']['email'] === $email) {
        $otpData = $_SESSION['otp'];
        if (time() > $otpData['expires']) {
            unset($_SESSION['otp']);
        } elseif ($otpData['attempts'] >= 5) {
            unset($_SESSION['otp']);
            if ($errorRedirect !== null) {
                $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
                header('Location: ' . $loginFormUrl . $sep . 'error=' . urlencode('Слишком много попыток. Запросите новый код'));
                exit;
            }
            jsonOut(['ok' => false, 'error' => 'Слишком много попыток. Запросите новый код'], 429);
        } elseif (!password_verify($code, $otpData['hash'])) {
            $_SESSION['otp']['attempts']++;
            if ($errorRedirect !== null) {
                $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
                $params = 'error=' . urlencode('Неверный код') . '&email=' . urlencode($email) . '&otp=sent';
                header('Location: ' . $loginFormUrl . $sep . $params);
                exit;
            }
            jsonOut(['ok' => false, 'error' => 'Неверный код'], 400);
        } else {
            unset($_SESSION['otp']);
            $stmt2 = db()->prepare('SELECT id FROM users WHERE email = ? AND active = 1 AND verified = 1');
            $stmt2->execute([$email]);
            $user = $stmt2->fetch();
            if ($user) {
                rvSessionStart();
                $_SESSION['uid'] = (int)$user['id'];
                session_regenerate_id(true);
                generateCsrf();
                issueAuthToken($user['id']);
                $loginToken = issueLoginToken($user['id']);
                $_SESSION['pending_rvt'] = $loginToken;
                $_SESSION['pending_rvt_uid'] = (int)$user['id'];
                $_SESSION['pending_rvt_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
                $_SESSION['pending_rvt_ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $userRoleSt = db()->prepare('SELECT role FROM users WHERE id = ? AND active = 1');
                $userRoleSt->execute([$user['id']]);
                $ur = $userRoleSt->fetch();
                $userRole = $ur ? $ur['role'] : 'patient';
                $cabinetRedirect = $userRole === 'healthy' ? '/health.php?v=62' : ($userRole === 'relative' ? '/monitoring.php?v=62' : '/me.php');
                $successRedirect = ($redirect !== '') ? $cabinetRedirect : null;
                if ($successRedirect !== null) {
                    cspHeader(true);
                    header('Content-Type: text/html; charset=utf-8');
                    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Вход выполнен</title></head><body style="background:#0d1b2a;color:#e0e1dd;font-family:PT Sans,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0"><div style="text-align:center"><h2 style="color:#1b998b">Вход выполнен!</h2><p>Перенаправление...</p><p><a href="' . htmlspecialchars($cabinetRedirect) . '" style="color:#1b998b">Перейти</a></p></div><script nonce="' . cspNonce() . '">window.location.href=' . json_encode($cabinetRedirect) . ';</script></body></html>';
                    exit;
                }
                jsonOut(['ok' => true, 'user' => ['id' => $user['id']]]);
            }
            if ($errorRedirect !== null) {
                $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
                header('Location: ' . $loginFormUrl . $sep . 'otp=no_user');
                exit;
            }
            jsonOut(['ok' => false, 'error' => 'Пользователь не найден или не подтверждён'], 404);
        }
    }
    $stmt = db()->prepare('SELECT id, code, attempts, verified, expires FROM otp_codes WHERE email = ? AND verified = 0 ORDER BY created_at DESC LIMIT 1');
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if (!$row) {
        $totpSt = db()->prepare('SELECT id, totp_secret, totp_enabled FROM users WHERE email = ? AND active = 1');
        $totpSt->execute([$email]);
        $totpUser = $totpSt->fetch();
        if ($totpUser && !empty($totpUser['totp_enabled']) && $totpUser['totp_secret']) {
            $tSecret = decryptTotpSecret($totpUser['totp_secret']);
            if ($tSecret) {
            totpBackoffClear('login_' . md5($email));
            $g2fa = new PragmaRX\Google2FA\Google2FA();
            if ($g2fa->verifyKey($tSecret, $code)) {
                $stmt2 = db()->prepare('SELECT id FROM users WHERE email = ? AND active = 1 AND verified = 1');
                $stmt2->execute([$email]);
                $user = $stmt2->fetch();
                if ($user) {
                    rvSessionStart();
                    $_SESSION['uid'] = (int)$user['id'];
                    session_regenerate_id(true);
                    generateCsrf();
    issueAuthToken($user['id']);
                    $loginToken = issueLoginToken($user['id']);
                    $_SESSION['pending_rvt'] = $loginToken;
                    $_SESSION['pending_rvt_uid'] = (int)$user['id'];
                    $_SESSION['pending_rvt_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
                    $_SESSION['pending_rvt_ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    $userRoleSt = db()->prepare('SELECT role FROM users WHERE id = ? AND active = 1');
                    $userRoleSt->execute([$user['id']]);
                    $ur = $userRoleSt->fetch();
                    $userRole = $ur ? $ur['role'] : 'patient';
                    $cabinetRedirect = $userRole === 'healthy' ? '/health.php?v=62' : ($userRole === 'relative' ? '/monitoring.php?v=62' : '/me.php');
                    $successRedirect = ($redirect !== '') ? $cabinetRedirect : null;
                    if ($successRedirect !== null) {
                        cspHeader(true);
                        header('Content-Type: text/html; charset=utf-8');
                        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Вход выполнен</title></head><body style="background:#0d1b2a;color:#e0e1dd;font-family:PT Sans,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0"><div style="text-align:center"><h2 style="color:#1b998b">Вход выполнен!</h2><p>Перенаправление...</p><p><a href="' . htmlspecialchars($cabinetRedirect) . '" style="color:#1b998b">Перейти</a></p></div><script nonce="' . cspNonce() . '">window.location.href=' . json_encode($cabinetRedirect) . ';</script></body></html>';
                        exit;
                    }
                    jsonOut(['ok' => true, 'user' => ['id' => $user['id']]]);
                }
                jsonOut(['ok' => false, 'error' => 'Пользователь не найден или не подтверждён'], 404);
            }
            jsonOut(['ok' => false, 'error' => 'Неверный код'], 403);
            }
            jsonOut(['ok' => false, 'error' => 'Ошибка 2FA'], 500);
        }
        if ($errorRedirect !== null) {
            $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
            $params = 'error=' . urlencode('Код не найден. Запросите новый') . '&email=' . urlencode($email) . '&otp=sent';
            header('Location: ' . $loginFormUrl . $sep . $params);
            exit;
        }
        jsonOut(['ok' => false, 'error' => 'Код не найден. Запросите новый'], 404);
    }
    if ($row['attempts'] >= 5) {
        if ($errorRedirect !== null) {
            $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
            header('Location: ' . $loginFormUrl . $sep . 'error=' . urlencode('Слишком много попыток. Запросите новый код'));
            exit;
        }
        jsonOut(['ok' => false, 'error' => 'Слишком много попыток. Запросите новый код'], 429);
    }
    if (strtotime($row['expires']) < time()) {
        if ($errorRedirect !== null) {
            $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
            header('Location: ' . $loginFormUrl . $sep . 'error=' . urlencode('Код истёк. Запросите новый'));
            exit;
        }
        jsonOut(['ok' => false, 'error' => 'Код истёк. Запросите новый'], 410);
    }
    db()->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
    if (!hash_equals($row['code'], $code)) {
        if ($errorRedirect !== null) {
            $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
            $params = 'error=' . urlencode('Неверный код') . '&email=' . urlencode($email) . '&otp=sent';
            header('Location: ' . $loginFormUrl . $sep . $params);
            exit;
        }
        jsonOut(['ok' => false, 'error' => 'Неверный код'], 400);
    }
    db()->prepare('UPDATE otp_codes SET verified = 1 WHERE id = ?')->execute([$row['id']]);
    $stmt2 = db()->prepare('SELECT id FROM users WHERE email = ? AND active = 1 AND verified = 1');
    $stmt2->execute([$email]);
    $user = $stmt2->fetch();
    if ($user) {
        rvSessionStart();
        $_SESSION['uid'] = (int)$user['id'];
        session_regenerate_id(true);
        generateCsrf();
        issueAuthToken($user['id']);
        $loginToken = issueLoginToken($user['id']);
        $_SESSION['pending_rvt'] = $loginToken;
        $_SESSION['pending_rvt_uid'] = (int)$user['id'];
        $_SESSION['pending_rvt_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['pending_rvt_ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $userRoleSt = db()->prepare('SELECT role FROM users WHERE id = ? AND active = 1');
        $userRoleSt->execute([$user['id']]);
        $ur = $userRoleSt->fetch();
        $userRole = $ur ? $ur['role'] : 'patient';
        $cabinetRedirect = $userRole === 'healthy' ? '/health.php?v=62' : ($userRole === 'relative' ? '/monitoring.php?v=62' : '/me.php');
        $successRedirect = ($redirect !== '') ? $cabinetRedirect : null;
        if ($successRedirect !== null) {
            cspHeader(true);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Вход выполнен</title></head><body style="background:#0d1b2a;color:#e0e1dd;font-family:PT Sans,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0"><div style="text-align:center"><h2 style="color:#1b998b">Вход выполнен!</h2><p>Перенаправление...</p><p><a href="' . htmlspecialchars($cabinetRedirect) . '" style="color:#1b998b">Перейти</a></p></div><script nonce="' . cspNonce() . '">window.location.href=' . json_encode($cabinetRedirect) . ';</script></body></html>';
            exit;
        }
        jsonOut(['ok' => true, 'user' => ['id' => $user['id']]]);
    }
    $noUserRedirect = ($isForm && $redirect !== '') ? $loginFormUrl : (($redirect !== '') ? validateRedirect($redirect, '/login.html') : null);
    if ($noUserRedirect !== null && $noUserRedirect === $loginFormUrl) {
        $sep = (strpos($loginFormUrl, '?') !== false) ? '&' : '?';
        header('Location: ' . $loginFormUrl . $sep . 'otp=no_user');
        exit;
    } elseif ($noUserRedirect !== null) {
        $sep = (strpos($noUserRedirect, '?') !== false) ? '&' : '?';
        header('Location: ' . $noUserRedirect . $sep . 'otp=no_user');
        exit;
    }
    jsonOut(['ok' => true]);
}
function doUpdate(): void {
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Не авторизован'], 401);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (!rateLimit('update', 10, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $phone = trim($input['phone'] ?? '');
    if (!$name || mb_strlen($name) < 2) jsonOut(['ok' => false, 'error' => 'Имя обязательно'], 400);
    if (!$email || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email)) jsonOut(['ok' => false, 'error' => 'Некорректный email'], 400);
    if ($phone && !preg_match('/^[\d\s\+\-\(\)]+$/', $phone)) jsonOut(['ok' => false, 'error' => 'Некорректный телефон'], 400);
    $name = mb_substr($name, 0, 100);
    $email = mb_substr($email, 0, 200);
    $phone = mb_substr($phone, 0, 30);
    $emailCheck = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ? AND active = 1');
    $emailCheck->execute([$email, $user['id']]);
    if ($emailCheck->fetch()) jsonOut(['ok' => false, 'error' => 'Этот email занят'], 409);
    $oldEmail = $user['email'];
    if ($email !== $oldEmail) {
        db()->prepare('UPDATE users SET name = ?, email = ?, phone = ?, verified = 0 WHERE id = ?')->execute([$name, $email, $phone ?: null, $user['id']]);
        $verifyToken = generateToken(32);
        db()->prepare('UPDATE users SET verify_token = ? WHERE id = ?')->execute([hash('sha256', $verifyToken), $user['id']]);
        $verifyUrl = 'https://renovavia.ru/auth.php?action=verify&token=' . $verifyToken;
        $body = "Здравствуйте, $name!\n\nВы изменили email на RenovaVia.\n\nПодтвердите новый email:\n$verifyUrl\n\nRenovaVia";
        mail($email, 'Подтверждение email — RenovaVia', $body, "From: RenovaVia <info@renovavia.ru>\r\nContent-Type: text/plain; charset=utf-8", '-f info@renovavia.ru');
    } else {
        db()->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone ?: null, $user['id']]);
    }
    jsonOut(['ok' => true]);
}

function doDiarySave(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('diary', 30, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Not authorized'], 401);
    $input = getRequestInput();
    if (!$input) jsonOut(['ok' => false, 'error' => 'No data'], 400);
    $date = $input['date'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) jsonOut(['ok' => false, 'error' => 'Invalid date'], 400);
    $data = $input['data'] ?? [];
    if (!is_array($data)) jsonOut(['ok' => false, 'error' => 'Invalid data'], 400);
    // Merge with existing data instead of overwriting
    $type = $input['type'] ?? 'diary';
    $existing = [];
    $exStmt = db()->prepare('SELECT data FROM diary WHERE user_id = ? AND entry_date = ?');
    $exStmt->execute([$user['id'], $date]);
    $exRow = $exStmt->fetch();
    if ($exRow) { $existing = json_decode($exRow['data'], true) ?: []; }
    if ($type === 'lab') {
        $existing['_lab'] = $data;
    } else {
        foreach ($data as $k => $v) { $existing[$k] = $v; }
    }
    $json = json_encode($existing, JSON_UNESCAPED_UNICODE);
    if (strlen($json) > 65535) jsonOut(['ok' => false, 'error' => 'Data too large'], 413);
    $stmt = db()->prepare('INSERT INTO diary (user_id, entry_date, data) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)');
    $stmt->execute([$user['id'], $date, $json]);
    jsonOut(['ok' => true, 'date' => $date]);
}

function doDiaryLoad(): void {
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Not authorized'], 401);
    $from = $_GET['from'] ?? '';
    $to = $_GET['to'] ?? '';
    if ($from && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) jsonOut(['ok' => false, 'error' => 'Invalid from'], 400);
    if ($to && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) jsonOut(['ok' => false, 'error' => 'Invalid to'], 400);
    if (!$from) $from = date('Y-m-d', strtotime('-14 days'));
    if (!$to) $to = date('Y-m-d');
    $stmt = db()->prepare('SELECT entry_date, data FROM diary WHERE user_id = ? AND entry_date BETWEEN ? AND ? ORDER BY entry_date');
    $stmt->execute([$user['id'], $from, $to]);
    $rows = $stmt->fetchAll();
    $entries = [];
    foreach ($rows as $r) {
        $entries[$r['entry_date']] = json_decode($r['data'], true);
    }
    jsonOut(['ok' => true, 'entries' => $entries]);
}
function doDiaryExport(): void {
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Not authorized'], 401);
    $from = $_GET['from'] ?? '';
    $to = $_GET['to'] ?? '';
    if (!$from) $from = date('Y-m-d', strtotime('-90 days'));
    if (!$to) $to = date('Y-m-d');

    $headers = ['Дата','Калории','Белки(г)','Жиры(г)','Углеводы(г)','Вес(кг)','Давл.сист','Давл.диаст','Пульс','Тип','Настроение','Энергия','Сон','Миссий','Миссий_сделано'];
    $csv = "\xEF\xBB\xBF" . implode(';', $headers) . "\n";

    $date = $from;
    while ($date <= $to) {
        $line = [$date];

        $ds = db()->prepare('SELECT calories, proteins_g, fats_g, carbs_g, weight_kg FROM daily_stats WHERE user_id = ? AND log_date = ?');
        $ds->execute([$user['id'], $date]);
        $d = $ds->fetch();
        $line[] = $d ? (int)$d['calories'] : '';
        $line[] = $d ? (float)$d['proteins_g'] : '';
        $line[] = $d ? (float)$d['fats_g'] : '';
        $line[] = $d ? (float)$d['carbs_g'] : '';
        $line[] = ($d && $d['weight_kg'] !== null) ? (float)$d['weight_kg'] : '';

        $pr = db()->prepare("SELECT systolic, diastolic, pulse, measurement_type FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? ORDER BY FIELD(measurement_type,'rest','post_exercise'), measured_at DESC LIMIT 1");
        $pr->execute([$user['id'], $date]);
        $p = $pr->fetch();
        $line[] = $p ? (int)$p['systolic'] : '';
        $line[] = $p ? (int)$p['diastolic'] : '';
        $line[] = ($p && $p['pulse']) ? (int)$p['pulse'] : '';
        $line[] = $p ? ($p['measurement_type'] === 'post_exercise' ? 'после_нагрузки' : 'покой') : '';

        $wb = db()->prepare('SELECT mood, energy, sleep_quality FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) = ? ORDER BY logged_at DESC LIMIT 1');
        $wb->execute([$user['id'], $date]);
        $w = $wb->fetch();
        $line[] = $w ? (int)$w['mood'] : '';
        $line[] = $w ? (int)$w['energy'] : '';
        $line[] = $w ? (int)$w['sleep_quality'] : '';

        $ms = db()->prepare('SELECT COUNT(*) as total, SUM(is_done) as done FROM daily_missions WHERE user_id = ? AND date = ?');
        $ms->execute([$user['id'], $date]);
        $m = $ms->fetch();
        $line[] = $m ? (int)$m['total'] : 0;
        $line[] = $m ? (int)$m['done'] : 0;

        $csv .= implode(';', $line) . "\n";
        $date = date('Y-m-d', strtotime($date . ' +1 day'));
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="diary_' . $user['id'] . '_' . $from . '_' . $to . '.csv"');
    header('Content-Length: ' . strlen($csv));
    echo $csv;
    exit;
}

function showLoginForm(): void {
    rvSessionStart();
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    $otp = $_GET['otp'] ?? '';
    $email = $_GET['email'] ?? ($_SESSION['otp_email'] ?? '');
    $error = $_GET['error'] ?? '';
    $showVerify = ($otp === 'sent' && $email);
    cspHeader(true);
    header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Вход — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg" sizes="any">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&display=swap">
<link rel="stylesheet" href="style.css?v=52">
</head>
<body style="background:#0d1b2a;color:#e0e1dd;font-family:'PT Sans',sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0">
<div style="width:100%;max-width:400px;padding:32px;background:rgba(13,27,43,0.9);border-radius:16px;border:1px solid rgba(255,255,255,0.12)">

<?php if ($error): ?>
<div style="padding:10px 14px;border-radius:8px;font-size:0.95rem;background:rgba(231,111,81,0.25);color:#f4a261;margin-bottom:16px"><?php echo htmlspecialchars(urldecode($error)); ?></div>
<?php endif; ?>

<?php if ($otp === 'no_user'): ?>
<div style="padding:10px 14px;border-radius:8px;font-size:0.95rem;background:rgba(233,196,106,0.25);color:#e9c46a;margin-bottom:16px">Аккаунт не найден. <a href="register.html" style="color:#e9c46a">Зарегистрируйтесь</a></div>
<?php endif; ?>

<?php if ($showVerify): ?>
<form class="no-auto-submit" action="/auth.php?action=verify-otp" method="POST">
<input type="hidden" name="csrf" value="<?php echo csrfToken(); ?>">
<input type="hidden" name="redirect" value="https://renovavia.ru/me.php">
<input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
<p style="color:#5eead4;margin:0 0 16px;font-size:0.95rem">Код отправлен на <?php echo htmlspecialchars($email); ?></p>
<div style="margin-bottom:16px">
<label style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Код подтверждения</label>
<input type="text" name="code" style="width:100%;padding:14px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1.6rem;letter-spacing:8px;text-align:center;box-sizing:border-box" placeholder="123456" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
</div>
<button type="submit" style="width:100%;padding:14px;border-radius:10px;background:#1b998b;color:#fff;border:none;font-size:1rem;cursor:pointer">Войти</button>
<p style="text-align:center;margin-top:12px"><a href="auth.php?action=login-form" style="color:rgba(255,255,255,0.5);font-size:0.85rem">Отправить код заново</a></p>
</form>
<?php else: ?>
<form class="no-auto-submit" action="/auth.php?action=send-otp" method="POST">
<input type="hidden" name="csrf" value="<?php echo csrfToken(); ?>">
<input type="hidden" name="redirect" value="https://renovavia.ru/auth.php?action=login-form">
<div style="margin-bottom:16px">
<label style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Электронная почта</label>
<input type="email" name="email" style="width:100%;padding:12px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1rem;box-sizing:border-box" placeholder="ivan@example.com" value="<?php echo htmlspecialchars($email); ?>" autocomplete="email" required autofocus>
</div>
<button type="submit" style="width:100%;padding:14px;border-radius:10px;background:#1b998b;color:#fff;border:none;font-size:1rem;cursor:pointer">Отправить код</button>
</form>
<?php endif; ?>

<div style="text-align:center;font-size:14px;color:rgba(255,255,255,0.6);margin-top:16px">
<a href="index.html" style="color:rgba(255,255,255,0.5)">На главную</a> &middot; <a href="reset.html" style="color:#1b998b">Забыли пароль?</a> &middot; <a href="register.html" style="color:#1b998b">Регистрация</a>
</div>
</div>
</body>
</html>
<?php
}