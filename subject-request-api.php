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

$action = $_GET['action'] ?? '';

switch ($action) {

case 'list':
    $user = startSession();
    if (!$user || $user['role'] !== 'admin') jsonOut(['ok' => false, 'error' => 'Доступ запрещён'], 403);
    $stmt = db()->query('SELECT id, reference, name, email, request_type, status, created_at, responded_at FROM subject_requests ORDER BY created_at DESC LIMIT 50');
    jsonOut(['ok' => true, 'requests' => $stmt->fetchAll()]);
    break;

case 'view':
    $user = startSession();
    if (!$user || $user['role'] !== 'admin') jsonOut(['ok' => false, 'error' => 'Доступ запрещён'], 403);
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) jsonOut(['ok' => false, 'error' => 'Неверные данные'], 400);
    $stmt = db()->prepare('SELECT * FROM subject_requests WHERE id = ?');
    $stmt->execute([$id]);
    $request = $stmt->fetch();
    if (!$request) jsonOut(['ok' => false, 'error' => 'Не найдено'], 404);
    $logStmt = db()->prepare('SELECT * FROM subject_request_log WHERE request_id = ? ORDER BY created_at DESC');
    $logStmt->execute([$id]);
    $request['log'] = $logStmt->fetchAll();
    jsonOut(['ok' => true, 'request' => $request]);
    break;

case 'respond':
    $user = startSession();
    if (!$user || $user['role'] !== 'admin') jsonOut(['ok' => false, 'error' => 'Доступ запрещён'], 403);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF'], 403);
    $input = getRequestInput();
    $id = (int)($input['id'] ?? 0);
    $status = trim($input['status'] ?? '');
    $response = trim($input['response'] ?? '');
    if (!$id || !in_array($status, ['in_progress', 'completed', 'rejected'])) jsonOut(['ok' => false, 'error' => 'Неверные данные'], 400);

    $oldStmt = db()->prepare('SELECT status, email, reference FROM subject_requests WHERE id = ?');
    $oldStmt->execute([$id]);
    $old = $oldStmt->fetch();
    if (!$old) jsonOut(['ok' => false, 'error' => 'Запрос не найден'], 404);

    db()->prepare('UPDATE subject_requests SET status = ?, response = ?, responded_at = NOW() WHERE id = ?')->execute([$status, $response, $id]);
    logSubjectRequest($id, 'status_changed', $user['email'] ?? 'admin', $old['status'], $status, $response);
    auditLog('subject_request_responded', null, 'subject_requests', $id, 'self', 'law', ['reference' => $old['reference'], 'new_status' => $status]);
    jsonOut(['ok' => true]);
    break;

default:
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!rateLimit('subject_request', 5, 300)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF'], 403);
    $input = getRequestInput();
    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $requestType = trim($input['request_type'] ?? '');
    $description = trim($input['description'] ?? '');

    if (!$name || !$email || !$requestType || !$description) jsonOut(['ok' => false, 'error' => 'Заполните все поля'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonOut(['ok' => false, 'error' => 'Некорректный email'], 400);
    if (mb_strlen($name) > 255 || mb_strlen($description) > 5000) jsonOut(['ok' => false, 'error' => 'Слишком длинный текст'], 400);
    if (!in_array($requestType, ['access', 'correction', 'deletion', 'withdraw_consent', 'objection', 'other'])) jsonOut(['ok' => false, 'error' => 'Неверный тип запроса'], 400);

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $userId = null;
    $u = startSession();
    if ($u) $userId = (int)$u['id'];

    $ref = 'SR-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    db()->prepare('INSERT INTO subject_requests (user_id, name, email, request_type, description, status, ip, reference) VALUES (?, ?, ?, ?, ?, \'received\', ?, ?)')
        ->execute([$userId, $name, $email, $requestType, $description, $ip, $ref]);

    $requestId = (int)db()->lastInsertId();
    logSubjectRequest($requestId, 'created', $email, '', 'received', '', ['type' => $requestType, 'email' => $email]);
    auditLog('subject_request_created', $userId, 'subject_requests', $requestId, 'self', 'law', ['reference' => $ref, 'request_type' => $requestType]);

    db()->prepare('INSERT INTO notifications (user_id, type, title, body) VALUES (1, \'subject_request\', \'Новый запрос субъекта ПД\', ?)')
        ->execute([$ref . ' от ' . $name . ' (' . $requestType . ')']);

    jsonOut(['ok' => true, 'reference' => $ref]);
}
