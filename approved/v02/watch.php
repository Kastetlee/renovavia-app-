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

$user = startSession();
if (!$user) jsonOut(['ok' => false, 'error' => 'Не авторизован'], 401);
if ($user['role'] !== 'patient') jsonOut(['ok' => false, 'error' => 'Только для пациентов'], 403);

$uid = (int)$user['id'];
$today = date('Y-m-d');
$action = $_GET['action'] ?? '';

switch ($action) {
case 'sync':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF'], 403);
    if (!rateLimit('watch_sync', 60, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);
    $input = getRequestInput();
    if (!$input) jsonOut(['ok' => false, 'error' => 'No data'], 400);

    $device = trim($input['device'] ?? 'unknown');
    $steps = (int)($input['steps'] ?? 0);
    $hr = (int)($input['heart_rate'] ?? 0);
    $sys = (int)($input['systolic'] ?? 0);
    $dia = (int)($input['diastolic'] ?? 0);

    if ($device !== '' && mb_strlen($device) > 50) jsonOut(['ok' => false, 'error' => 'Invalid device'], 400);

    if ($steps > 0) {
        $chk = db()->prepare('SELECT id FROM watch_data WHERE user_id = ? AND log_date = ? AND device = ?');
        $chk->execute([$uid, $today, $device]);
        if ($chk->fetch()) {
            db()->prepare('UPDATE watch_data SET steps = ?, heart_rate = ?, updated_at = NOW() WHERE user_id = ? AND log_date = ? AND device = ?')
                ->execute([$steps, $hr, $uid, $today, $device]);
        } else {
            db()->prepare('INSERT INTO watch_data (user_id, log_date, device, steps, heart_rate, created_at) VALUES (?, ?, ?, ?, ?, NOW())')
                ->execute([$uid, $today, $device, $steps, $hr]);
        }
    }

    if ($sys > 0 && $dia > 0 && $sys < 300 && $dia < 200) {
        $pchk = db()->prepare('SELECT id FROM pressure_log WHERE user_id = ? AND log_date = ? AND source = ?');
        $pchk->execute([$uid, $today, 'watch']);
        if (!$pchk->fetch()) {
            db()->prepare('INSERT INTO pressure_log (user_id, log_date, systolic, dia, pulse, source, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())')
                ->execute([$uid, $today, $sys, $dia, $hr, 'watch']);
        }
    }

    jsonOut(['ok' => true, 'date' => $today]);
    break;

case 'status':
    if (!rateLimit('watch_status', 30, 60)) jsonOut(['ok' => false, 'error' => 'Слишком частые запросы'], 429);
    $last = db()->prepare('SELECT * FROM watch_data WHERE user_id = ? ORDER BY log_date DESC LIMIT 7');
    $last->execute([$uid]);
    jsonOut(['ok' => true, 'data' => $last->fetchAll()]);
    break;

default:
    jsonOut(['ok' => false, 'error' => 'Unknown action'], 400);
}
