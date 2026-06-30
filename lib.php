<?php
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $host = env('DB_HOST', '');
        $name = env('DB_NAME', '');
        $user = env('DB_USER', '');
        $pass = env('DB_PASS', '');
        $dsn = 'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function env(string $key, string $default = ''): string {
    static $env;
    if ($env === null) {
        $env = [];
        $f = '/etc/renovavia/.env';
    if (!file_exists($f)) $f = __DIR__ . '/.env';
        if (file_exists($f)) {
            foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (strpos(trim($line), '#') === 0) continue;
                $parts = explode('=', $line, 2);
                if (count($parts) === 2) $env[trim($parts[0])] = trim(trim($parts[1]), '"\'');
            }
        }
    }
    return $env[$key] ?? $default;
}

function jsonOut(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function rateLimit(string $key, int $maxHits = 3, int $windowSec = 60): bool {
    $clientIp = $_SERVER['REMOTE_ADDR'];
    $clientIp = preg_replace('/[^0-9a-f.:]/', '', $clientIp);
    $redisKey = 'rl:' . md5($key . $clientIp);
    try {
        $r = new \Redis();
        if (!$r->connect('127.0.0.1', 6379, 0.5)) return true;
        $now = time();
        $windowStart = $now - $windowSec;
        $r->multi();
        $r->zRemRangeByScore($redisKey, 0, $windowStart);
        $r->zCard($redisKey);
        $r->zAdd($redisKey, $now, (string)$now . '_' . bin2hex(random_bytes(4)));
        $r->expire($redisKey, $windowSec);
        $result = $r->exec();
        if (!$result || count($result) < 2) { $r->close(); return true; }
        $count = (int)$result[1];
        $r->close();
        return $count < $maxHits;
    } catch (\Throwable $e) {
        error_log('rateLimit(redis) failed: ' . $e->getMessage());
        return true;
    }
}

function totpBackoffCheck(string $key): bool {
    $uid = $_SESSION['uid'] ?? 0;
    if (!$uid) return true;
    $redisKey = 'totp_bf:' . $uid . ':' . $key;
    try {
        $r = new \Redis();
        if (!$r->connect('127.0.0.1', 6379, 0.5)) return true;
        $failCount = (int)$r->get($redisKey);
        if ($failCount <= 2) { $r->close(); return true; }
        $delay = [3 => 30, 4 => 60, 5 => 120];
        $wait = $delay[$failCount] ?? 300;
        $ttl = $r->ttl($redisKey);
        $r->close();
        if ($ttl > 0 && $ttl > $wait) return false;
        return true;
    } catch (\Throwable $e) {
        error_log('totpBackoffCheck failed: ' . $e->getMessage());
        return true;
    }
}

function totpBackoffFail(string $key): void {
    $uid = $_SESSION['uid'] ?? 0;
    if (!$uid) return;
    $redisKey = 'totp_bf:' . $uid . ':' . $key;
    try {
        $r = new \Redis();
        if (!$r->connect('127.0.0.1', 6379, 0.5)) return;
        $count = (int)$r->get($redisKey);
        $count++;
        $ttl = [1 => 30, 2 => 30, 3 => 60, 4 => 120, 5 => 240];
        $r->setex($redisKey, $ttl[$count] ?? 600, $count);
        $r->close();
    } catch (\Throwable $e) {
        error_log('totpBackoffFail failed: ' . $e->getMessage());
    }
}

function totpBackoffClear(string $key): void {
    $uid = $_SESSION['uid'] ?? 0;
    if (!$uid) return;
    $redisKey = 'totp_bf:' . $uid . ':' . $key;
    try {
        $r = new \Redis();
        if (!$r->connect('127.0.0.1', 6379, 0.5)) return;
        $r->del($redisKey);
        $r->close();
    } catch (\Throwable $e) {
        error_log('totpBackoffClear failed: ' . $e->getMessage());
    }
}

function rvSessionStart(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '.renovavia.ru',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => true,
        ]);
        session_start();
    }
}

function startSession(): array {
    try {
        rvSessionStart();
        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) { session_destroy(); return []; }
        $_SESSION['last_activity'] = time();
        $uid = $_SESSION['uid'] ?? 0;
        if (!$uid) {
            $rvAuth = $_COOKIE['rv_auth'] ?? '';
            if ($rvAuth) {
                $parts = explode(':', $rvAuth, 2);
                if (count($parts) === 2 && is_numeric($parts[0])) {
                    $cookieUid = (int)$parts[0];
                    $cookieHash = hash('sha256', $parts[1]);
                    $cs = db()->prepare('SELECT id FROM users WHERE id = ? AND auth_cookie = ? AND active = 1');
                    $cs->execute([$cookieUid, $cookieHash]);
                    if ($cs->fetch()) {
                        $uid = $cookieUid;
                        $_SESSION['uid'] = $uid;
                    } else {
                        setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
                        setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']); // без domain — чтобы сбросить cookie, установленную без указания домена (на точный host, а не .renovavia.ru)
                        setcookie('PHPSESSID', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
                        setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
                    }
                }
            }
        }
        if ($uid) {
            $stmt = db()->prepare('SELECT id, name, email, phone, role, mode, verified, badges, ref_code, kinship_confirmed, height_cm FROM users WHERE id = ? AND active = 1');
            $stmt->execute([$uid]);
            $user = $stmt->fetch();
            if (!$user) {
                session_destroy();
                return [];
            }
            return $user;
        }
        return [];
    } catch (Throwable $e) {
        error_log('startSession failed: ' . $e->getMessage());
        return [];
    }
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function cspNonce(): string {
    static $nonce;
    if ($nonce === null) {
        $nonce = bin2hex(random_bytes(16));
    }
    return $nonce;
}

function cspHeader(bool $withNonce = true): void {
    $scriptSrc = $withNonce
        ? "'self' 'nonce-" . cspNonce() . "' https://stats.renovavia.ru https://api-maps.yandex.ru https://yastatic.net https://unpkg.com https://challenges.cloudflare.com"
        : "'self' 'unsafe-inline' https://stats.renovavia.ru https://api-maps.yandex.ru https://yastatic.net https://unpkg.com https://challenges.cloudflare.com";
    $styleNonce = cspNonce();
    $styleSrc = "'self' 'unsafe-inline' https://unpkg.com https://yastatic.net https://api-maps.yandex.ru";
    $styleElemSrc = "'self' 'nonce-" . $styleNonce . "' https://unpkg.com https://yastatic.net https://api-maps.yandex.ru";
    $policy = "default-src 'self'; script-src $scriptSrc; style-src $styleSrc; style-src-elem $styleElemSrc; style-src-attr 'unsafe-inline'; font-src 'self'; img-src 'self' data: blob: https://*.tile.openstreetmap.org https://*.yandex.ru https://*.yandex.net https://*.yastatic.net https://challenges.cloudflare.com; media-src 'self'; connect-src 'self' https://api.renovavia.ru https://stats.renovavia.ru wss://stats.renovavia.ru https://*.tile.openstreetmap.org https://challenges.cloudflare.com https://*.yandex.ru https://*.yandex.net https://yastatic.net https://api-maps.yandex.ru; frame-src 'self' https://challenges.cloudflare.com https://www.openstreetmap.org; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self' https://api.renovavia.ru; manifest-src 'self'; worker-src 'self' blob:";
    header("Content-Security-Policy: $policy");
}

function csrfToken(): string {
    rvSessionStart();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    setcookie('rv_csrf', $_SESSION['csrf_token'], ['expires' => time() + 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    // очищаем старую куку без domain
    setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    return $_SESSION['csrf_token'];
}

function getRequestInput(): array {
    static $input;
    if ($input === null) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        $input = is_array($decoded) ? $decoded : [];
    }
    return $input;
}

function verifyCsrf(): bool {
    rvSessionStart();
    $token = $_SESSION['csrf_token'] ?? '';
    if (!$token && isset($_COOKIE['rv_csrf'])) {
        $token = $_COOKIE['rv_csrf'];
    }
    $provided = $_SERVER['HTTP_X_RV_TOKEN'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if ($provided === '') $provided = $_POST['csrf'] ?? '';
    if ($provided === '') {
        $input = getRequestInput();
        if (isset($input['csrf'])) $provided = $input['csrf'];
    }
    if ($token === '' || $provided === '') return false;
    return hash_equals($token, $provided);
}

function validateRedirect(string $url, string $default): string {
    $url = trim($url);
    $allowedExact = ['/me.php', '/pay.php', '/index.html', '/login.html', '/login.php', '/auth.php?action=login-form', '/auth.php?action=login'];
    if (in_array($url, $allowedExact, true)) return $url;
    if (strpos($url, 'https://renovavia.ru/') === 0 || strpos($url, 'https://renovavia.com/') === 0) {
        if (preg_match('/[\r\n\x00]/', $url)) return $default;
        return $url;
    }
    return $default;
}

function securityHeaders(string $contentType = 'text/html; charset=utf-8'): void {
    header('Content-Type: ' . $contentType);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
}

function generateStatelessCsrf(): array {
    return ['token' => csrfToken(), 'expires' => time() + 3600];
}

function generateCsrf(): void {
    csrfToken();
}

function decryptTotpSecret(string $encrypted): string {
    $key = env('TOTP_ENCRYPTION_KEY', '');
    if ($key === '') throw new \RuntimeException('TOTP_ENCRYPTION_KEY not set');
    $data = base64_decode($encrypted);
    if ($data === false) throw new \RuntimeException('Invalid TOTP secret encoding');
    $ivLen = openssl_cipher_iv_length('aes-256-gcm');
    $tagLen = 16;
    $iv = substr($data, 0, $ivLen);
    $tag = substr($data, $ivLen, $tagLen);
    $ciphertext = substr($data, $ivLen + $tagLen);
    $decrypted = openssl_decrypt($ciphertext, 'aes-256-gcm', hex2bin($key), OPENSSL_RAW_DATA, $iv, $tag);
    if ($decrypted === false) throw new \RuntimeException('TOTP decryption failed');
    return $decrypted;
}

function encryptTotpSecret(string $plaintext): ?string {
    $key = env('TOTP_ENCRYPTION_KEY', '');
    if ($key === '') return null;
    $ivLen = openssl_cipher_iv_length('aes-256-gcm');
    $iv = random_bytes($ivLen);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', hex2bin($key), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ciphertext);
}

function revokeAuthToken(string $tokenHash): void {
    db()->prepare('UPDATE users SET auth_cookie = NULL WHERE auth_cookie = ?')->execute([$tokenHash]);
}

function verifyBackupCode(string $code, int $userId): bool {
    $stmt = db()->prepare('SELECT id FROM users WHERE id = ? AND active = 1');
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) return false;
    $stmt2 = db()->prepare('SELECT backup_codes FROM users WHERE id = ?');
    $stmt2->execute([$userId]);
    $row = $stmt2->fetch();
    if (!$row || !$row['backup_codes']) return false;
    $codes = explode(',', $row['backup_codes']);
    $hash = hash('sha256', $code);
    foreach ($codes as $stored) {
        if (hash_equals(trim($stored), $hash)) {
            $remaining = array_diff($codes, [$stored]);
            db()->prepare('UPDATE users SET backup_codes = ? WHERE id = ?')->execute([implode(',', $remaining), $userId]);
            return true;
        }
    }
    return false;
}

function issueAuthToken(int $userId): void {
    try {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        db()->prepare('UPDATE users SET auth_cookie = ? WHERE id = ?')->execute([$hash, $userId]);
        setcookie('rv_auth', $userId . ':' . $token, ['expires' => time() + 86400 * 30, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
        setcookie('rv_auth', $userId . ':' . $token, ['expires' => time() + 86400 * 30, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    } catch (Throwable $e) {
        error_log('issueAuthToken failed: ' . $e->getMessage());
    }
}

function verifyAuthToken(): int {
    try {
        $cookie = $_COOKIE['rv_auth'] ?? '';
        if (!$cookie) return 0;
        $parts = explode(':', $cookie, 2);
        if (count($parts) !== 2 || !is_numeric($parts[0])) return 0;
        $uid = (int)$parts[0];
        $hash = hash('sha256', $parts[1]);
        $stmt = db()->prepare('SELECT id FROM users WHERE id = ? AND auth_cookie = ? AND active = 1');
        $stmt->execute([$uid, $hash]);
        return $stmt->fetch() ? $uid : 0;
    } catch (Throwable $e) {
        error_log('verifyAuthToken failed: ' . $e->getMessage());
        return 0;
    }
}

function issueLoginToken(int $userId): string {
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    db()->prepare('UPDATE users SET login_token = ?, login_token_expires = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = ?')->execute([$hash, $userId]);
    return $token;
}

function consumeLoginToken(int $userId, string $rawToken): bool {
    try {
        $hash = hash('sha256', $rawToken);
        $stmt = db()->prepare('UPDATE users SET login_token = NULL, login_token_expires = NULL WHERE id = ? AND login_token = ? AND login_token_expires > NOW()');
        $stmt->execute([$userId, $hash]);
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        error_log('consumeLoginToken failed: ' . $e->getMessage());
        return false;
    }
}



/**
 * Универсальный журнал операций с персональными данными (ст. 11 152-ФЗ).
 */
function auditLog(string $action, ?int $userId = null, string $objectType = '', ?int $objectId = null, string $processor = 'self', string $legalBasis = 'consent', ?array $details = null): void {
    try {
        $db = db();
        $stmt = $db->prepare('INSERT INTO data_processing_log (user_id, action, object_type, object_id, processor, legal_basis, ip, user_agent, details) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $userId,
            $action,
            $objectType,
            $objectId,
            $processor,
            $legalBasis,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
        ]);
    } catch (Throwable $e) {
        error_log('auditLog failed: ' . $e->getMessage());
    }
}

/**
 * Журнал изменений статуса запроса субъекта ПД (ст. 14 152-ФЗ).
 */
function logSubjectRequest(int $requestId, string $action, string $actor = 'system', string $oldStatus = '', string $newStatus = '', string $response = '', ?array $details = null): void {
    try {
        $db = db();
        $stmt = $db->prepare('INSERT INTO subject_request_log (request_id, actor, action, old_status, new_status, response, ip, user_agent, details) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $requestId,
            $actor,
            $action,
            $oldStatus,
            $newStatus,
            $response,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
        ]);
    } catch (Throwable $e) {
        error_log('logSubjectRequest failed: ' . $e->getMessage());
    }
}
