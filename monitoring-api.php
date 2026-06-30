<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/vendor/autoload.php';
securityHeaders('application/json; charset=utf-8');
rvSessionStart();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$user = startSession();
if (!$user) jsonOut(['ok' => false, 'error' => 'Не авторизован'], 401);

$uid = (int)$user['id'];
$today = date('Y-m-d');

$action = $_GET['action'] ?? '';
$totpActions = ['totp-setup', 'totp-enable', 'totp-disable'];

if (!in_array($action, $totpActions)) {
    $allowedRoles = ['relative', 'healthy'];
    if (!in_array($user['role'], $allowedRoles, true)) jsonOut(['ok' => false, 'error' => 'Доступ только для подписчиков «Слежу за здоровьем»'], 403);

    $subStmt = db()->prepare("SELECT service, subscription_active, subscription_expires FROM payments WHERE user_id = ? AND service IN ('monitoring','monitoring_year','prevention','flagman') AND subscription_active = 1 AND status = 'succeeded' AND subscription_expires > NOW() ORDER BY created_at DESC LIMIT 1");
    $subStmt->execute([$uid]);
    $sub = $subStmt->fetch();
    if (!$sub) jsonOut(['ok' => false, 'error' => 'subscription_expired', 'redirect' => '/pay.php'], 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

switch ($action) {
    case 'today':       monToday(); break;
    case 'history':     monHistory(); break;
    case 'pressure':    monPressure(); break;
    case 'wellbeing':   monWellbeing(); break;
    case 'activity':    monActivity(); break;
    case 'nutrition':   monNutrition(); break;
    case 'analyses':    monAnalyses(); break;
    case 'analyses-add': monAnalysesAdd(); break;
    case 'risk-map':    monRiskMap(); break;
    case 'me':          monMe(); break;
    case 'save-height': monSaveHeight(); break;
    case 'totp-setup':  monTotpSetup(); break;
    case 'totp-enable': monTotpEnable(); break;
    case 'totp-disable':monTotpDisable(); break;
    default: jsonOut(['ok' => false, 'error' => 'Unknown action'], 400);
}

function monToday(): void {
    global $uid, $today;
    $prSt = db()->prepare('SELECT systolic, diastolic, pulse, measured_at FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? ORDER BY measured_at DESC');
    $prSt->execute([$uid, $today]);
    $pressure = $prSt->fetchAll();

    $wbSt = db()->prepare('SELECT mood, energy, sleep_quality, logged_at FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) = ? ORDER BY logged_at DESC');
    $wbSt->execute([$uid, $today]);
    $wellbeing = $wbSt->fetchAll();

    $actSt = db()->prepare('SELECT walk_min, steps, water_l FROM daily_stats WHERE user_id = ? AND log_date = ?');
    $actSt->execute([$uid, $today]);
    $activity = $actSt->fetch();

    $nutSt = db()->prepare('SELECT calories, proteins_g, fats_g, carbs_g, weight_kg FROM daily_stats WHERE user_id = ? AND log_date = ?');
    $nutSt->execute([$uid, $today]);
    $nutrition = $nutSt->fetch();

    jsonOut([
        'ok' => true,
        'date' => $today,
        'pressure_today' => $pressure,
        'wellbeing_today' => $wellbeing,
        'activity_today' => $activity,
        'nutrition' => $nutrition ?: null,
    ]);
}

function monHistory(): void {
    global $uid;
    $days = min(90, max(7, (int)($_GET['days'] ?? 30)));
    $from = date('Y-m-d', time() - $days * 86400);

    $prSt = db()->prepare('SELECT systolic, diastolic, pulse, measured_at, measurement_type FROM pressure_log WHERE user_id = ? AND DATE(measured_at) >= ? ORDER BY measured_at');
    $prSt->execute([$uid, $from]);
    $pressure = $prSt->fetchAll();

    $wbSt = db()->prepare('SELECT mood, energy, sleep_quality, logged_at FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) >= ? ORDER BY logged_at');
    $wbSt->execute([$uid, $from]);
    $wellbeing = $wbSt->fetchAll();

    $wSt = db()->prepare('SELECT weight_kg, log_date FROM daily_stats WHERE user_id = ? AND log_date >= ? AND weight_kg IS NOT NULL ORDER BY log_date');
    $wSt->execute([$uid, $from]);
    $weight = $wSt->fetchAll();

    $pByDate = [];
    foreach ($pressure as $p) {
        $d = substr($p['measured_at'], 0, 10);
        $after = !empty($p['measurement_type']) && $p['measurement_type'] === 'post_exercise';
        if (!isset($pByDate[$d])) $pByDate[$d] = ['s' => 0, 'd' => 0, 'cnt' => 0, 's_ex' => 0, 'd_ex' => 0, 'cnt_ex' => 0];
        if ($after) {
            $pByDate[$d]['s_ex'] += (int)$p['systolic']; $pByDate[$d]['d_ex'] += (int)$p['diastolic']; $pByDate[$d]['cnt_ex']++;
        } else {
            $pByDate[$d]['s'] += (int)$p['systolic']; $pByDate[$d]['d'] += (int)$p['diastolic']; $pByDate[$d]['cnt']++;
        }
    }
    $pressureChart = [];
    foreach ($pByDate as $d => $v) {
        $item = ['date' => $d];
        if ($v['cnt'] > 0) { $item['systolic'] = round($v['s'] / $v['cnt']); $item['diastolic'] = round($v['d'] / $v['cnt']); $item['after_exercise'] = false; $pressureChart[] = $item; }
        if ($v['cnt_ex'] > 0) { $pressureChart[] = ['date' => $d, 'systolic' => round($v['s_ex'] / $v['cnt_ex']), 'diastolic' => round($v['d_ex'] / $v['cnt_ex']), 'after_exercise' => true]; }
    }

    $wbChart = [];
    foreach ($wellbeing as $w) {
        $wbChart[] = ['date' => substr($w['logged_at'], 0, 10), 'mood' => (int)$w['mood'], 'energy' => (int)$w['energy'], 'sleep' => (int)$w['sleep_quality']];
    }

    $weightChart = [];
    foreach ($weight as $w) {
        $weightChart[] = ['date' => $w['log_date'], 'weight' => (float)$w['weight_kg']];
    }

    jsonOut(['ok' => true, 'pressure' => $pressureChart, 'wellbeing' => $wbChart, 'weight' => $weightChart]);
}

function monPressure(): void {
    global $uid;
    $input = getPostInput();
    $sys = (int)($input['systolic'] ?? 0);
    $dia = (int)($input['diastolic'] ?? 0);
    $pulse = (int)($input['pulse'] ?? 0);
    if ($sys < 70 || $sys > 250 || $dia < 40 || $dia > 150) jsonOut(['ok' => false, 'error' => 'Некорректные значения давления'], 400);
    db()->prepare('INSERT INTO pressure_log (user_id, systolic, diastolic, pulse) VALUES (?, ?, ?, ?)')->execute([$uid, $sys, $dia, $pulse]);
    jsonOut(['ok' => true]);
}

function monWellbeing(): void {
    global $uid;
    $input = getPostInput();
    $mood = (int)($input['mood'] ?? 0);
    $energy = (int)($input['energy'] ?? 0);
    $sleep = (int)($input['sleep_quality'] ?? 0);
    if ($mood < 1 || $mood > 5 || $energy < 1 || $energy > 5 || $sleep < 1 || $sleep > 5) jsonOut(['ok' => false, 'error' => 'Некорректные значения'], 400);
    db()->prepare('INSERT INTO wellbeing_log (user_id, mood, energy, sleep_quality) VALUES (?, ?, ?, ?)')->execute([$uid, $mood, $energy, $sleep]);
    jsonOut(['ok' => true]);
}

function monActivity(): void {
    global $uid, $today;
    $input = getPostInput();
    $walk = (int)($input['walk_min'] ?? 0);
    $steps = (int)($input['steps'] ?? 0);
    $water = (float)($input['water_l'] ?? 0);
    $existSt = db()->prepare('SELECT id FROM daily_stats WHERE user_id = ? AND log_date = ?');
    $existSt->execute([$uid, $today]);
    if ($existSt->fetch()) {
        db()->prepare('UPDATE daily_stats SET walk_min = ?, steps = ?, water_l = ? WHERE user_id = ? AND log_date = ?')->execute([$walk, $steps, $water, $uid, $today]);
    } else {
        db()->prepare('INSERT INTO daily_stats (user_id, log_date, walk_min, steps, water_l) VALUES (?, ?, ?, ?, ?)')->execute([$uid, $today, $walk, $steps, $water]);
    }
    jsonOut(['ok' => true]);
}

function monNutrition(): void {
    global $uid, $today;
    $input = getPostInput();
    $cal = (int)($input['calories'] ?? 0);
    $pro = (float)($input['proteins_g'] ?? 0);
    $fat = (float)($input['fats_g'] ?? 0);
    $carb = (float)($input['carbs_g'] ?? 0);
    $wgt = ($input['weight_kg'] ?? '') !== '' ? (float)$input['weight_kg'] : null;
    db()->prepare('INSERT INTO daily_stats (user_id, log_date, calories, proteins_g, fats_g, carbs_g, weight_kg) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE calories=VALUES(calories), proteins_g=VALUES(proteins_g), fats_g=VALUES(fats_g), carbs_g=VALUES(carbs_g), weight_kg=VALUES(weight_kg)')->execute([$uid, $today, $cal, $pro, $fat, $carb, $wgt]);
    jsonOut(['ok' => true]);
}

function monAnalyses(): void {
    global $uid;
    $st = db()->prepare('SELECT * FROM patient_analyses WHERE user_id = ? ORDER BY analysis_date DESC LIMIT 20');
    $st->execute([$uid]);
    jsonOut(['ok' => true, 'analyses' => $st->fetchAll()]);
}

function monAnalysesAdd(): void {
    global $uid;
    $input = getPostInput();
    $type = trim($input['type'] ?? 'other');
    $name = trim($input['name'] ?? '');
    $date = trim($input['date'] ?? '');
    $next = trim($input['next_date'] ?? '');
    $result = trim($input['result'] ?? '');
    if (!$name || !$date) jsonOut(['ok' => false, 'error' => 'Название и дата обязательны'], 400);
    db()->prepare('INSERT INTO patient_analyses (user_id, analysis_type, analysis_name, analysis_date, next_date, result_text) VALUES (?, ?, ?, ?, ?, ?)')->execute([$uid, $type, $name, $date, $next ?: null, $result ?: null]);
    jsonOut(['ok' => true]);
}

function monRiskMap(): void {
    global $uid, $today;
    $score = 0;
    $factors = [];
    $prSt = db()->prepare('SELECT systolic, diastolic FROM pressure_log WHERE user_id = ? AND DATE(measured_at) >= DATE_SUB(?, INTERVAL 14 DAY) ORDER BY measured_at DESC LIMIT 10');
    $prSt->execute([$uid, $today]);
    $pr = $prSt->fetchAll();
    if (count($pr) > 0) {
        $avgSys = array_sum(array_column($pr, 'systolic')) / count($pr);
        $avgDia = array_sum(array_column($pr, 'diastolic')) / count($pr);
        if ($avgSys > 140 || $avgDia > 90) {
            $score += 30;
            $factors[] = ['key' => 'pressure', 'label' => 'Давление', 'value' => round($avgSys) . '/' . round($avgDia), 'status' => 'attention', 'desc' => 'Повышенное'];
        } elseif ($avgSys >= 130) {
            $score += 15;
            $factors[] = ['key' => 'pressure', 'label' => 'Давление', 'value' => round($avgSys) . '/' . round($avgDia), 'status' => 'attention', 'desc' => 'Норма повышенная'];
        } else {
            $factors[] = ['key' => 'pressure', 'label' => 'Давление', 'value' => round($avgSys) . '/' . round($avgDia), 'status' => 'ok', 'desc' => 'Норма'];
        }
    } else {
        $score += 10;
        $factors[] = ['key' => 'pressure', 'label' => 'Давление', 'value' => '—', 'status' => 'none', 'desc' => 'Нет данных'];
    }

    $wbSt = db()->prepare('SELECT mood, energy FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) >= DATE_SUB(?, INTERVAL 7 DAY) ORDER BY logged_at DESC LIMIT 5');
    $wbSt->execute([$uid, $today]);
    $wb = $wbSt->fetchAll();
    if (count($wb) > 0) {
        $avgMood = array_sum(array_column($wb, 'mood')) / count($wb);
        if ($avgMood < 2.5) { $score += 20; $factors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'value' => round($avgMood, 1) . '/5', 'status' => 'attention', 'desc' => 'Низкое']; }
        elseif ($avgMood < 3.5) { $score += 10; $factors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'value' => round($avgMood, 1) . '/5', 'status' => 'attention', 'desc' => 'Среднее']; }
        else { $factors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'value' => round($avgMood, 1) . '/5', 'status' => 'ok', 'desc' => 'Хорошее']; }
    } else {
        $score += 10;
        $factors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'value' => '—', 'status' => 'none', 'desc' => 'Нет данных'];
    }

    $wSt = db()->prepare('SELECT weight_kg FROM daily_stats WHERE user_id = ? AND weight_kg IS NOT NULL ORDER BY log_date DESC LIMIT 1');
    $wSt->execute([$uid]);
    $w = $wSt->fetch();
    if ($w) { $factors[] = ['key' => 'weight', 'label' => 'Вес', 'value' => $w['weight_kg'] . ' кг', 'status' => 'ok', 'desc' => 'Отслеживается']; }
    else { $score += 5; $factors[] = ['key' => 'weight', 'label' => 'Вес', 'value' => '—', 'status' => 'none', 'desc' => 'Нет данных']; }

    $aSt = db()->prepare('SELECT next_date FROM patient_analyses WHERE user_id = ? AND next_date IS NOT NULL AND next_date < ? LIMIT 1');
    $aSt->execute([$uid, $today]);
    if ($aSt->fetch()) { $score += 15; $factors[] = ['key' => 'analyses', 'label' => 'Анализы', 'value' => 'Просрочены', 'status' => 'attention', 'desc' => 'Пройдите']; }
    else { $factors[] = ['key' => 'analyses', 'label' => 'Анализы', 'value' => 'Актуальны', 'status' => 'ok', 'desc' => 'В норме']; }

    $level = $score <= 20 ? 'low' : ($score <= 50 ? 'medium' : 'high');
    $labels = ['low' => 'Низкий', 'medium' => 'Средний', 'high' => 'Высокий'];
    jsonOut(['ok' => true, 'score' => $score, 'level' => $level, 'label' => $labels[$level], 'factors' => $factors]);
}

function generateBackupCodes(int $count = 8, int $len = 8): array {
    $codes = [];
    for ($i = 0; $i < $count; $i++) {
        $codes[] = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'), 0, $len);
    }
    return $codes;
}

function monTotpSetup(): void {
    global $uid, $user;
    rateLimit('totp_setup', 3, 60);
    $g2fa = new PragmaRX\Google2FA\Google2FA();
    $secret = $g2fa->generateSecretKey();
    $otpauth = $g2fa->getQRCodeUrl('RenovaVia', $user['email'], $secret);
    $qrcode = new chillerlan\QRCode\QRCode;
    $qrDataUri = $qrcode->render($otpauth);
    $_SESSION['totp_temp_secret'] = $secret;
    $backupCodes = generateBackupCodes();
    $_SESSION['totp_backup_codes'] = array_map(fn($c) => password_hash($c, PASSWORD_DEFAULT), $backupCodes);
    jsonOut(['ok' => true, 'secret' => $secret, 'qr_url' => $qrDataUri, 'backup_codes' => $backupCodes, 'warning' => 'Сохраните эти коды. Они не будут показаны повторно.']);
}

function monTotpEnable(): void {
    global $uid;
    if (!totpBackoffCheck('enable')) jsonOut(['ok' => false, 'error' => 'Слишком много попыток. Повторите позже.'], 429);
    rateLimit('totp_enable', 5, 60);
    $input = getPostInput();
    $code = trim($input['code'] ?? '');
    $secret = $_SESSION['totp_temp_secret'] ?? '';
    if (!$secret) jsonOut(['ok' => false, 'error' => 'Начните настройку заново'], 400);
    $g2fa = new PragmaRX\Google2FA\Google2FA();
    if (!$g2fa->verifyKey($secret, $code)) {
        totpBackoffFail('enable');
        jsonOut(['ok' => false, 'error' => 'Неверный код'], 400);
    }
    totpBackoffClear('enable');
    $encrypted = encryptTotpSecret($secret);
    $backupCodesJson = !empty($_SESSION['totp_backup_codes']) ? json_encode($_SESSION['totp_backup_codes']) : 'null';
    $graceExpires = date('Y-m-d H:i:s', time() + 604800);
    db()->prepare('UPDATE users SET totp_secret = ?, totp_enabled = 1, totp_backup_codes = ?, totp_grace_expires = ? WHERE id = ?')
        ->execute([$encrypted, $backupCodesJson, $graceExpires, $uid]);
    unset($_SESSION['totp_temp_secret']);
    unset($_SESSION['totp_backup_codes']);
    jsonOut(['ok' => true]);
}

function monTotpDisable(): void {
    global $uid;
    if (!totpBackoffCheck('disable')) jsonOut(['ok' => false, 'error' => 'Слишком много попыток. Повторите позже.'], 429);
    if (!rateLimit('totp_disable', 5, 60)) jsonOut(['ok' => false, 'error' => 'Слишком много попыток. Повторите через минуту.'], 429);
    $input = getPostInput();
    $code = trim($input['code'] ?? '');
    $st = db()->prepare('SELECT totp_secret FROM users WHERE id = ?');
    $st->execute([$uid]);
    $u = $st->fetch();
    if (!$u || !$u['totp_secret']) jsonOut(['ok' => false, 'error' => '2FA не настроена'], 400);
    if (strlen($code) >= 10) {
        if (verifyBackupCode($code, $uid)) {
            totpBackoffClear('disable');
            db()->prepare('UPDATE users SET totp_secret = NULL, totp_enabled = 0, totp_backup_codes = NULL, totp_grace_expires = NULL WHERE id = ?')->execute([$uid]);
            jsonOut(['ok' => true]);
        }
        totpBackoffFail('disable');
        jsonOut(['ok' => false, 'error' => 'Неверный recovery-код'], 400);
    }
    try {
        $secret = decryptTotpSecret($u['totp_secret']);
    } catch (\RuntimeException $e) {
        totpBackoffFail('disable');
        jsonOut(['ok' => false, 'error' => 'Ошибка расшифровки. Используйте recovery-код (XXXX-XXXX-XXXX).'], 500);
    }
    $g2fa = new PragmaRX\Google2FA\Google2FA();
    if (!$g2fa->verifyKey($secret, $code)) {
        totpBackoffFail('disable');
        jsonOut(['ok' => false, 'error' => 'Неверный код'], 400);
    }
    totpBackoffClear('disable');
    db()->prepare('UPDATE users SET totp_secret = NULL, totp_enabled = 0, totp_backup_codes = NULL, totp_grace_expires = NULL WHERE id = ?')->execute([$uid]);
    jsonOut(['ok' => true]);
}

function monMe(): void {
    global $user, $uid;
    $subStmt = db()->prepare("SELECT service, subscription_expires FROM payments WHERE user_id = ? AND service IN ('monitoring','monitoring_year','prevention') AND subscription_active = 1 AND status = 'succeeded' AND subscription_expires > NOW() ORDER BY created_at DESC LIMIT 1");
    $subStmt->execute([$uid]);
    $sub = $subStmt->fetch();
    $totpSt = db()->prepare('SELECT totp_enabled, totp_grace_expires FROM users WHERE id = ?');
    $totpSt->execute([$uid]);
    $totpRow = $totpSt->fetch();
    $graceExpires = null;
    if ($totpRow && $totpRow['totp_grace_expires']) {
        $graceTs = strtotime($totpRow['totp_grace_expires']);
        if ($graceTs > time()) $graceExpires = $totpRow['totp_grace_expires'];
    }
    jsonOut([
        'ok' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'height_cm' => $user['height_cm'] ? (float)$user['height_cm'] : null,
            'totp_enabled' => $totpRow ? (bool)$totpRow['totp_enabled'] : false,
            'totp_grace_expires' => $graceExpires,
        ],
        'subscription' => $sub ?: null,
    ]);
}


function monSaveHeight(): void {
    global $uid;
    $input = getPostInput();
    $height = ($input['height_cm'] ?? '') !== '' ? (float)$input['height_cm'] : null;
    if ($height !== null && ($height < 100 || $height > 250)) jsonOut(['ok' => false, 'error' => 'Некорректный рост (100-250 см)'], 400);
    db()->prepare('UPDATE users SET height_cm = ? WHERE id = ?')->execute([$height, $uid]);
    jsonOut(['ok' => true, 'height_cm' => $height]);
}

function getPostInput(): array {
    static $input;
    if ($input === null) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        $input = is_array($decoded) ? $decoded : [];
    }
    if (empty($input)) $input = $_POST;
    return $input;
}
