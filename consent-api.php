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
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && in_array($action, ['grant', 'revoke'], true)) {
    jsonOut(['ok' => false, 'error' => 'Method not allowed'], 405);
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (!rateLimit('consent', 10, 60)) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'Too many requests']);
    exit;
}

switch ($action) {
    case 'grant':
        doGrant();
        break;
    case 'revoke':
        doRevoke();
        break;
    case 'status':
        doStatus();
        break;
    default:
        jsonOut(['ok' => false, 'error' => 'Unknown action'], 400);
}

function ensureTable(): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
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
}

function doGrant(): void {
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Not authenticated'], 401);

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) jsonOut(['ok' => false, 'error' => 'Invalid JSON'], 400);

    $types = $input['types'] ?? [];
    $validTypes = ['personal', 'health', 'analytics', 'functional'];
    $types = array_intersect($types, $validTypes);
    if (empty($types)) jsonOut(['ok' => false, 'error' => 'No valid consent types'], 400);

    ensureTable();
    $ip = preg_replace('/[^0-9a-f.:]/', '', $_SERVER['REMOTE_ADDR']);
    $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
    $pdo = db();

    $stmt = $pdo->prepare("SELECT id, consent_type FROM consents WHERE user_id = ? AND granted = 1 AND revoked_at IS NULL");
    $stmt->execute([$user['id']]);
    $existing = [];
    while ($row = $stmt->fetch()) $existing[$row['consent_type']] = $row['id'];

    $granted = [];
    $ins = $pdo->prepare("INSERT INTO consents (user_id, consent_type, granted, ip, user_agent) VALUES (?, ?, 1, ?, ?)");
    foreach ($types as $type) {
        if (isset($existing[$type])) {
            $granted[] = $type;
            continue;
        }
        $ins->execute([$user['id'], $type, $ip, $ua]);
        $granted[] = $type;
    }

    jsonOut(['ok' => true, 'granted' => $granted]);
}

function doRevoke(): void {
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Not authenticated'], 401);

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) jsonOut(['ok' => false, 'error' => 'Invalid JSON'], 400);

    $types = $input['types'] ?? [];
    $validTypes = ['personal', 'health', 'analytics', 'functional'];
    $types = array_intersect($types, $validTypes);
    if (empty($types)) jsonOut(['ok' => false, 'error' => 'No valid consent types'], 400);

    ensureTable();
    $pdo = db();
    $now = date('Y-m-d H:i:s');

    $rev = $pdo->prepare("UPDATE consents SET granted = 0, revoked_at = ? WHERE user_id = ? AND consent_type = ? AND granted = 1 AND revoked_at IS NULL");
    $revoked = [];
    foreach ($types as $type) {
        $rev->execute([$now, $user['id'], $type]);
        if ($rev->rowCount() > 0) $revoked[] = $type;
    }

    if (in_array('personal', $types)) {
        $del = $pdo->prepare("UPDATE users SET active = 0 WHERE id = ?");
        $del->execute([$user['id']]);
        session_destroy();
    }

    jsonOut(['ok' => true, 'revoked' => $revoked]);
}

function doStatus(): void {
    $user = startSession();
    if (!$user) jsonOut(['ok' => false, 'error' => 'Not authenticated'], 401);

    ensureTable();
    $pdo = db();
    $stmt = $pdo->prepare("SELECT consent_type, granted_at, revoked_at, ip FROM consents WHERE user_id = ? ORDER BY granted_at DESC");
    $stmt->execute([$user['id']]);
    $rows = $stmt->fetchAll();

    $status = [];
    $latest = [];
    foreach ($rows as $row) {
        $type = $row['consent_type'];
        if (!isset($latest[$type])) {
            $latest[$type] = [
                'type' => $type,
                'active' => $row['revoked_at'] === null,
                'granted_at' => $row['granted_at'],
                'revoked_at' => $row['revoked_at'],
                'ip' => $row['ip'],
            ];
        }
    }

    $allTypes = ['personal', 'health', 'analytics', 'functional'];
    foreach ($allTypes as $t) {
        $status[] = $latest[$t] ?? ['type' => $t, 'active' => false, 'granted_at' => null, 'revoked_at' => null, 'ip' => null];
    }

    jsonOut(['ok' => true, 'consents' => $status]);
}
