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
    $file = sys_get_temp_dir() . '/rv_rate_' . md5($key . $clientIp);
    $now = time();
    $fp = fopen($file, 'c+');
    if (flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $entries = $raw ? array_filter(explode(',', $raw), function($t) use ($now, $windowSec) { return (int)$t > $now - $windowSec; }) : [];
        if (count($entries) >= $maxHits) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }
        $entries[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, implode(',', $entries));
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    return true;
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
                    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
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
    header("Content-Security-Policy: default-src 'self'; script-src $scriptSrc; style-src 'self' 'unsafe-inline' https://unpkg.com https://yastatic.net https://api-maps.yandex.ru; font-src 'self'; img-src 'self' data: blob: https://*.tile.openstreetmap.org https://*.yandex.ru https://*.yandex.net https://*.yastatic.net https://challenges.cloudflare.com; media-src 'self'; connect-src 'self' https://api.renovavia.ru https://stats.renovavia.ru wss://stats.renovavia.ru https://*.tile.openstreetmap.org https://challenges.cloudflare.com https://*.yandex.ru https://*.yandex.net https://yastatic.net https://api-maps.yandex.ru; frame-src 'self' https://challenges.cloudflare.com https://www.openstreetmap.org; frame-ancestors 'none'; object-src 'none'; base-uri 'self'; form-action 'self' https://api.renovavia.ru; manifest-src 'self'; worker-src 'self' blob:");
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
