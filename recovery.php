<?php
require_once __DIR__ . '/lib.php';
securityHeaders('application/json; charset=utf-8');
rvSessionStart();
$isIframeGlobal = isset($_GET['ifr']);
if ($isIframeGlobal) {
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: SAMEORIGIN');
} else {
        }
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$user = startSession();
if (!$user) jsonOut(['ok' => false, 'error' => 'Не авторизован'], 401);
if (!in_array($user['role'], ['patient', 'healthy'], true)) jsonOut(['ok' => false, 'error' => 'Доступ запрещён'], 403);

$uid = (int)$user['id'];

$userFull = db()->prepare('SELECT route, stroke_date, current_level, day_number, streak_days, height_cm, mode FROM users WHERE id = ?');
$userFull->execute([$uid]);
$u = $userFull->fetch();
$isHealthy = ($user['role'] === 'healthy' || ($u && $u['mode'] === 'healthy'));
if (!$u) jsonOut(['ok' => false, 'error' => 'Пользователь не найден'], 403);
if (!$isHealthy && $u['route'] === null) jsonOut(['ok' => false, 'error' => 'Маршрут не определён'], 403);

$route = $u['route'];
$strokeDate = $u['stroke_date'];
$level = (int)$u['current_level'];
$streakDays = (int)$u['streak_days'];

// День пути считается от даты инсульта, если она задана
if ($strokeDate) {
    $dayNumber = max(1, (int)floor((time() - strtotime($strokeDate)) / 86400) + 1);
} else {
    $dayNumber = (int)$u['day_number'];
}

// Синхронизируем day_number в БД, если он изменился
if ($strokeDate && $dayNumber !== (int)$u['day_number']) {
    db()->prepare('UPDATE users SET day_number = ? WHERE id = ?')->execute([$dayNumber, $uid]);
}
$today = date('Y-m-d');

$routeNames = [
    'A_light' => 'А Лёгкое', 'B_motor' => 'Б Двигательное',
    'C_speech' => 'В Речевое', 'D_cognitive' => 'Г Когнитивное',
    'E_complex' => 'Д Комплексное',
];
$routeIcons = [
    'A_light' => '🪶', 'B_motor' => '🦵', 'C_speech' => '🗣',
    'D_cognitive' => '🧠', 'E_complex' => '🔄',
];
$levelNames = [
    1 => '1 Первые шаги 🌱', 2 => '2 Стабильность 🌿',
    3 => '3 Возвращение активности 🌳', 4 => '4 Независимость 🌳',
    5 => '5 Новый маршрут 🌲', 6 => '6 Новая жизнь 🌍',
];

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'today':       doToday(); break;
    case 'history':     doHistory(); break;
    case 'path':        doPath(); break;
    case 'goals':       doGoals(); break;
    case 'goal-add':    doGoalAdd(); break;
    case 'goal-delete': doGoalDelete(); break;
    case 'goal-progress': doGoalProgress(); break;
    case 'life-map':        doLifeMap(); break;
    case 'life-map-check':  doLifeMapCheck(); break;
    case 'life-map-add':    doLifeMapAdd(); break;
    case 'story':           doStory(); break;
    case 'story-add':   doStoryAdd(); break;
    case 'weekly':      doWeekly(); break;
    case 'mission-done': doMissionDone(); break;
    case 'pressure':    doPressure(); break;
    case 'wellbeing':   doWellbeing(); break;
    case 'activity':    doActivity(); break;
    case 'index':       doIndex(); break;
    case 'recalc':      doRecalc(); break;
    case 'setup':       doSetup(); break;
    case 'risk-map':    doRiskMap(); break;
    case 'family-index': doFamilyIndex(); break;
    case 'passport':    doPassport(); break;
    case 'notifications': doNotifications(); break;
    case 'notif-read':  doNotifRead(); break;
    case 'level-up':         doLevelUp(); break;
    case 'milestones':       doMilestones(); break;
    case 'nutrition':        doNutrition(); break;
    case 'unlock-milestone': doUnlockMilestone(); break;
    case 'analyses':         doAnalyses(); break;
    case 'analyses-add':     doAnalysesAdd(); break;
    case 'update-height':   doUpdateHeight(); break;
    case 'new-life':        doNewLife(); break;
    case 'diary':           doDiary(); break;
    case 'diary-add':       doDiaryAdd(); break;
    case 'user':            doUser(); break;
    default: jsonOut(['ok' => false, 'error' => 'Unknown action'], 400);
}

function doDiary(): void {
    global $uid;
    if (!rateLimit('diary', 30, 60)) jsonOut(['ok' => false, 'error' => 'Too many requests'], 429);
    $s = db()->prepare("SELECT id, title AS entry_text, created_at, DATE_FORMAT(created_at, '%H:%i') AS time FROM my_story WHERE user_id = ? AND entry_type = 'diary' ORDER BY created_at DESC LIMIT 50");
    $s->execute([$uid]);
    $entries = array_map(fn($r) => ['id'=>(int)$r['id'], 'entry_text'=>$r['entry_text'], 'created_at'=>$r['created_at'], 'time'=>$r['time']], $s->fetchAll(PDO::FETCH_ASSOC));
    jsonOut(['ok' => true, 'entries' => $entries]);
}

function doDiaryAdd(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('diary_add', 30, 60)) jsonOut(['ok' => false, 'error' => 'Too many requests'], 429);
    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $text = trim($input['text'] ?? '');
    if ($text === '') jsonOut(['ok' => false, 'error' => 'Текст не может быть пустым'], 400);
    db()->prepare("INSERT INTO my_story (user_id, entry_type, icon, title) VALUES (?, 'diary', '📓', ?)")->execute([$uid, $text]);
    jsonOut(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

function doUser(): void {
    global $uid;
    $s = db()->prepare("SELECT id, name, email, role, mode, height_cm, birth_year, gender, created_at FROM users WHERE id = ?");
    $s->execute([$uid]);
    $u = $s->fetch(PDO::FETCH_ASSOC);
    if (!$u) jsonOut(['ok' => false, 'error' => 'User not found'], 404);
    auditLog('read', $uid, 'users', $uid, 'self', 'consent', ['fields' => 'name,email,role,mode,height,birth_year,gender']);
    jsonOut(['ok' => true, 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'], 'mode' => $u['mode'], 'height' => $u['height_cm'] ? (float)$u['height_cm'] : null, 'birth_year' => $u['birth_year'] ? (int)$u['birth_year'] : null, 'gender' => $u['gender'] ?? null]);
}

function doToday(): void {
    global $uid, $u, $route, $level, $dayNumber, $streakDays, $today, $routeNames, $routeIcons, $levelNames, $strokeDate;

    $missions = getMissionsToday($uid, $today);
    $index = getIndexToday($uid, $today);
    $micro = getMicroVictory($uid, $today);
    $nextStep = getNextStep($uid, $level, $route ?? '');
    seedMilestones($uid);
    checkMilestones($uid);
    $msCnt = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND is_unlocked = 1');
    $msCnt->execute([$uid]);
    $milestonesUnlocked = (int)$msCnt->fetchColumn();
    $calcLevel = min(6, max(1, (int)floor($milestonesUnlocked / 20) + 1));
    if ($calcLevel !== $level) {
        db()->prepare('UPDATE users SET current_level = ? WHERE id = ?')->execute([$calcLevel, $uid]);
        $level = $calcLevel;
        $GLOBALS['user']['current_level'] = $calcLevel;
    }
    $msLevelLocked = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND level_num = ? AND is_unlocked = 0');
    $msLevelLocked->execute([$uid, $level]);
    $milestonesLevelLocked = (int)$msLevelLocked->fetchColumn();
    $nextMsSt = db()->prepare('SELECT milestone_num, title, icon FROM user_milestones WHERE user_id = ? AND is_unlocked = 0 ORDER BY milestone_num LIMIT 1');
    $nextMsSt->execute([$uid]);
    $nextMs = $nextMsSt->fetch();
    $nextMilestone = $nextMs ? ['num' => (int)$nextMs['milestone_num'], 'title' => $nextMs['title'], 'icon' => $nextMs['icon']] : null;
    $weekly = getWeeklyCurrent($uid);
    $riskFlag = getRiskFlag($uid);

    $prSt = db()->prepare("SELECT id, systolic, diastolic, pulse, measurement_type, measured_at FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? ORDER BY FIELD(measurement_type,'rest','post_exercise'), measured_at DESC");
    $prSt->execute([$uid, $today]);
    $pressureToday = $prSt->fetchAll(PDO::FETCH_ASSOC);

    $wbSt = db()->prepare('SELECT id, mood, energy, sleep_quality, logged_at FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) = ? ORDER BY logged_at DESC');
    $wbSt->execute([$uid, $today]);
    $wellbeingToday = $wbSt->fetchAll(PDO::FETCH_ASSOC);

    $actSt = db()->prepare('SELECT walk_min, steps, water_l FROM daily_stats WHERE user_id = ? AND log_date = ?');
    $actSt->execute([$uid, $today]);
    $actRow = $actSt->fetch();
    $activityToday = $actRow ? ['walk_min'=>(int)$actRow['walk_min'],'steps'=>(int)$actRow['steps'],'water_l'=>(float)$actRow['water_l']] : ['walk_min'=>0,'steps'=>0,'water_l'=>0];

    $ihSt = db()->prepare('SELECT date, total FROM recovery_index WHERE user_id = ? AND date >= DATE_SUB(?, INTERVAL 6 DAY) ORDER BY date ASC');
    $ihSt->execute([$uid, $today]);
    $indexHistory = array_map(fn($r) => ['date'=>$r['date'],'total'=>(int)$r['total']], $ihSt->fetchAll(PDO::FETCH_ASSOC));

    auditLog('read', $uid, 'health_data', null, 'self', 'consent', ['scope' => 'doToday', 'includes' => 'pressure,wellbeing,activity,missions,milestones,index']);
    jsonOut([
        'ok' => true,
        'user' => [
            'name' => $GLOBALS['user']['name'],
            'route' => $route,
            'route_name' => $routeNames[$route] ?? $route,
            'route_icon' => $routeIcons[$route] ?? '🌿',
            'level' => $level,
            'level_name' => $levelNames[$level] ?? "Уровень $level",
            'day_number' => $dayNumber,
            'stroke_date' => $strokeDate,
            'streak_days' => $streakDays,
            'height_cm' => $u['height_cm'] ? (float)$u['height_cm'] : null,
        ],
        'index' => $index,
        'index_history' => $indexHistory,
        'risk_flag' => $riskFlag,
        'micro_victory' => $micro,
        'next_step' => $nextStep,
        'missions' => $missions,
        'weekly' => $weekly,
        'milestones_unlocked' => $milestonesUnlocked,
        'milestones_level_locked' => $milestonesLevelLocked,
        'next_milestone' => $nextMilestone,
        'is_graduate' => $milestonesUnlocked >= 100,
        'nutrition' => getTodayNutrition($uid, $today, $u['height_cm'] ? (float)$u['height_cm'] : null),
        'pressure_today' => array_map(fn($r) => ['id'=>(int)$r['id'],'systolic'=>(int)$r['systolic'],'diastolic'=>(int)$r['diastolic'],'pulse'=>$r['pulse']?(int)$r['pulse']:null,'after_exercise'=>($r['measurement_type']??'')==='post_exercise'?1:0,'time'=>date('H:i', strtotime($r['measured_at']))], $pressureToday),
        'wellbeing_today' => array_map(fn($r) => ['id'=>(int)$r['id'],'mood'=>(int)$r['mood'],'energy'=>(int)$r['energy'],'sleep'=>(int)$r['sleep_quality'],'time'=>date('H:i', strtotime($r['logged_at']))], $wellbeingToday),
        'activity_today' => $activityToday,
        'disclaimer' => 'RenovaVia не заменяет консультацию врача и не оказывает медицинские услуги',
    ]);
}

function doHistory(): void {
    global $uid;
    $days = min(30, max(7, (int)($_GET['days'] ?? 30)));
    $since = date('Y-m-d', strtotime("-$days days"));

    $prSt = db()->prepare("SELECT systolic, diastolic, pulse, measurement_type, DATE(measured_at) as d, measured_at FROM pressure_log WHERE user_id = ? AND measured_at >= ? ORDER BY measured_at ASC");
    $prSt->execute([$uid, $since]);
    $pressure = [];
    foreach ($prSt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $pressure[] = [
            'date' => $r['d'],
            'systolic' => (int)$r['systolic'],
            'diastolic' => (int)$r['diastolic'],
            'pulse' => $r['pulse'] ? (int)$r['pulse'] : null,
            'after_exercise' => ($r['measurement_type'] ?? '') === 'post_exercise' ? 1 : 0,
        ];
    }

    $wbSt = db()->prepare('SELECT mood, energy, sleep_quality, DATE(logged_at) as d, logged_at FROM wellbeing_log WHERE user_id = ? AND logged_at >= ? ORDER BY logged_at ASC');
    $wbSt->execute([$uid, $since]);
    $wellbeing = [];
    $wbByDate = [];
    foreach ($wbSt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $d = $r['d'];
        if (!isset($wbByDate[$d]) || $r['logged_at'] > $wbByDate[$d]['logged_at']) {
            $wbByDate[$d] = $r;
        }
    }
    foreach ($wbByDate as $d => $r) {
        $wellbeing[] = ['date'=>$d, 'mood'=>(int)$r['mood'], 'energy'=>(int)$r['energy'], 'sleep'=>(int)$r['sleep_quality']];
    }

    $wtSt = db()->prepare('SELECT log_date as d, weight_kg FROM daily_stats WHERE user_id = ? AND log_date >= ? AND weight_kg IS NOT NULL ORDER BY log_date ASC');
    $wtSt->execute([$uid, $since]);
    $weight = array_map(fn($r) => ['date' => $r['d'], 'weight' => (float)$r['weight_kg']], $wtSt->fetchAll(PDO::FETCH_ASSOC));
    if (!$weight) {
        $hw = db()->prepare("SELECT value FROM health_habits WHERE user_id = ? AND habit_key = 'weight' ORDER BY recorded_at DESC LIMIT 1");
        $hw->execute([$uid]);
        $wv = $hw->fetchColumn();
        if ($wv) { $weight[] = ['date' => date('Y-m-d'), 'weight' => (float)$wv]; }
    }

    jsonOut(['ok'=>true, 'pressure'=>$pressure, 'wellbeing'=>$wellbeing, 'weight'=>$weight, 'days'=>$days]);
}

function doPath(): void {
    global $uid, $route, $strokeDate, $dayNumber, $level, $routeNames, $routeIcons, $levelNames;

    $levels = [];
    for ($i = 1; $i <= 5; $i++) {
        $st = $i < $level ? 'done' : ($i === $level ? 'current' : 'locked');
        $levels[] = [
            'level' => $i,
            'name' => $levelNames[$i] ?? "Уровень $i",
            'status' => $st,
        ];
    }

    // Примерные вехи жизни для каждого уровня
    $milestones = [
        ['level' => 1, 'title' => 'Понял свой маршрут', 'description' => 'Определены цели и первые шаги'],
        ['level' => 2, 'title' => 'Первая прогулка', 'description' => 'Началась регулярная активность'],
        ['level' => 3, 'title' => 'Первый магазин', 'description' => 'Возвращение повседневной самостоятельности'],
        ['level' => 4, 'title' => 'Вернулся к работе', 'description' => 'Восстановление социальной активности'],
        ['level' => 5, 'title' => 'Помог другому пациенту', 'description' => 'Опыт восстановления делится с другими'],
    ];

    $daysToNext = max(0, 14 - ($dayNumber % 14)); // примерно: уровень каждые 14 дней активности

    auditLog('read', $uid, 'recovery_history', null, 'self', 'consent', ['scope' => 'doHistory', 'days' => $days]);
    jsonOut([
        'ok' => true,
        'route' => $route,
        'route_name' => $routeNames[$route] ?? $route,
        'route_icon' => $routeIcons[$route] ?? '🌿',
        'current_level' => $level,
        'day_number' => $dayNumber,
        'stroke_date' => $strokeDate,
        'days_to_next' => $daysToNext,
        'levels' => $levels,
        'milestones' => $milestones,
    ]);
}

function doGoals(): void {
    global $uid;

    $lifeMap = db()->prepare('SELECT id, item_text, is_checked, checked_at FROM life_map WHERE user_id = ? ORDER BY sort_order, id');
    $lifeMap->execute([$uid]);
    $lifeMapList = $lifeMap->fetchAll();

    $micro = getMicroVictory($uid, date('Y-m-d'));

    jsonOut([
        'ok' => true,
        'goals' => $lifeMapList,
        'micro_victory' => $micro,
    ]);
}

function doGoalAdd(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $icon = trim($input['icon'] ?? '🎯');
    $title = trim($input['title'] ?? '');
    $target = (int)($input['target_value'] ?? 30);
    $unit = trim($input['unit'] ?? 'дней');

    if ($title === '') jsonOut(['ok' => false, 'error' => 'Название обязательно'], 400);
    if ($target < 1) $target = 30;

    $stmt = db()->prepare('INSERT INTO personal_goals (user_id, icon, title, target_value, unit) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$uid, $icon, $title, $target, $unit]);

    jsonOut(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

function doGoalDelete(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $goalId = (int)($input['goal_id'] ?? 0);
    if (!$goalId) jsonOut(['ok' => false, 'error' => 'ID обязателен'], 400);

    db()->prepare('UPDATE personal_goals SET is_active = 0 WHERE id = ? AND user_id = ?')->execute([$goalId, $uid]);
    jsonOut(['ok' => true]);
}

function doGoalProgress(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('goal', 30, 60)) jsonOut(['ok' => false, 'error' => 'Too many requests'], 429);

    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $goalId = (int)($input['goal_id'] ?? 0);
    if (!$goalId) jsonOut(['ok' => false, 'error' => 'ID обязателен'], 400);

    $cv = $input['current_value'] ?? null;
    if ($cv !== null && $cv !== -1) {
        $cv = (int)$cv;
        db()->prepare('UPDATE personal_goals SET current_value = LEAST(GREATEST(?, 0), target_value) WHERE id = ? AND user_id = ? AND is_active = 1')->execute([$cv, $goalId, $uid]);
    } else {
        db()->prepare('UPDATE personal_goals SET current_value = LEAST(current_value + 1, target_value) WHERE id = ? AND user_id = ? AND is_active = 1')->execute([$goalId, $uid]);
    }
    jsonOut(['ok' => true]);
}

function doLifeMap(): void {
    global $uid;
    $lifeMap = db()->prepare('SELECT id, item_text, is_checked, checked_at FROM life_map WHERE user_id = ? ORDER BY sort_order, id');
    $lifeMap->execute([$uid]);
    jsonOut(['ok' => true, 'items' => $lifeMap->fetchAll()]);
}

function doLifeMapCheck(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $itemId = (int)($input['item_id'] ?? 0);
    $checked = (int)($input['is_checked'] ?? 1);
    if (!$itemId) jsonOut(['ok' => false, 'error' => 'ID обязателен'], 400);

    $now = $checked ? date('Y-m-d H:i:s') : null;
    db()->prepare('UPDATE life_map SET is_checked = ?, checked_at = ? WHERE id = ? AND user_id = ?')->execute([$checked, $now, $itemId, $uid]);

    if ($checked) {
        $item = db()->prepare('SELECT item_text FROM life_map WHERE id = ? AND user_id = ?');
        $item->execute([$itemId, $uid]);
        $row = $item->fetch();
        if ($row) {
            addAutoStory($uid, 'auto_milestone', 'Карта жизни: ' . $row['item_text'] . ' ☑', '☑');
        }
    }

    jsonOut(['ok' => true]);
}

function doLifeMapAdd(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $text = trim($input['text'] ?? '');
    if ($text === '') jsonOut(['ok' => false, 'error' => 'Текст обязателен'], 400);

    $maxSort = db()->prepare('SELECT MAX(sort_order) FROM life_map WHERE user_id = ?');
    $maxSort->execute([$uid]);
    $nextSort = ((int)$maxSort->fetchColumn()) + 1;

    $stmt = db()->prepare('INSERT INTO life_map (user_id, item_text, sort_order) VALUES (?, ?, ?)');
    $stmt->execute([$uid, $text, $nextSort]);

    jsonOut(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

function doStory(): void {
    global $uid;
    $entries = db()->prepare('SELECT id, entry_type, title, description, icon, day_number, created_at FROM my_story WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
    $entries->execute([$uid]);
    jsonOut(['ok' => true, 'entries' => $entries->fetchAll()]);
}

function doStoryAdd(): void {
    global $uid, $dayNumber;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $title = trim($input['title'] ?? '');
    $icon = trim($input['icon'] ?? '✨');
    if ($title === '') jsonOut(['ok' => false, 'error' => 'Запись не может быть пустой'], 400);

    db()->prepare('INSERT INTO my_story (user_id, entry_type, title, icon, day_number) VALUES (?, \'manual\', ?, ?, ?)')
        ->execute([$uid, $title, $icon, $dayNumber]);

    jsonOut(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

function doWeekly(): void {
    global $uid;
    $weekly = getWeeklyCurrent($uid);
    jsonOut(['ok' => true, 'weekly' => $weekly]);
}

function doMissionDone(): void {
    global $uid, $today;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if (!rateLimit('mission', 60, 60)) jsonOut(['ok' => false, 'error' => 'Too many requests'], 429);

    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $missionId = (int)($input['mission_id'] ?? 0);
    if (!$missionId) jsonOut(['ok' => false, 'error' => 'mission_id обязателен'], 400);

    $stmt = db()->prepare('SELECT id, mission_type, is_done FROM daily_missions WHERE id = ? AND user_id = ? AND date = ?');
    $stmt->execute([$missionId, $uid, $today]);
    $mission = $stmt->fetch();
    if (!$mission) jsonOut(['ok' => false, 'error' => 'Миссия не найдена'], 404);

    if ($mission['is_done']) {
        db()->prepare('UPDATE daily_missions SET is_done = 0, done_at = NULL WHERE id = ?')->execute([$missionId]);
    } else {
        db()->prepare('UPDATE daily_missions SET is_done = 1, done_at = NOW() WHERE id = ?')->execute([$missionId]);
    }

    recalcStreak($uid);
    recalcIndex($uid, $today);
    updateWeeklyActuals($uid, $today);

    $missions = getMissionsToday($uid, $today);
    $allDone = count(array_filter($missions, function($m) { return $m['is_done']; })) === count($missions);
    if ($allDone && count($missions) > 0) {
        ensureMissionDay($uid, $today);
    }

    jsonOut([
        'ok' => true,
        'mission_done' => !$mission['is_done'],
        'missions_remaining' => count(array_filter($missions, function($m) { return !$m['is_done']; })),
    ]);
}

function doPressure(): void {
    global $uid, $today;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    $isIframe = isset($_GET['ifr']);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if ($isIframe && !rateLimit('pressure-ifr', 10, 60)) {
        echo '<html><body><script>alert(\'Слишком часто\');parent.loadToday();</script></body></html>'; exit;
    }

    $sys = (int)($_POST['systolic'] ?? 0);
    $dia = (int)($_POST['diastolic'] ?? 0);
    $pulse = (int)($_POST['pulse'] ?? 0) ?: null;

    if ($sys < 70 || $sys > 250) { if ($isIframe) { echo '<html><body><script>alert(\'Систолическое: 70-250\');parent.loadToday();</script></body></html>'; exit; } jsonOut(['ok' => false, 'error' => 'Систолическое: 70-250'], 400); }
    if ($dia < 40 || $dia > 150) { if ($isIframe) { echo '<html><body><script>alert(\'Диастолическое: 40-150\');parent.loadToday();</script></body></html>'; exit; } jsonOut(['ok' => false, 'error' => 'Диастолическое: 40-150'], 400); }

    $measType = (int)($_POST['after_exercise'] ?? 0) ? 'post_exercise' : 'rest';
    $st = db()->prepare('INSERT INTO pressure_log (user_id, systolic, diastolic, pulse, measurement_type, note) VALUES (?, ?, ?, ?, ?, NULL)');
    $st->execute([$uid, $sys, $dia, $pulse, $measType]);

    autoCompleteMission($uid, $today, 'pressure');
    recalcIndex($uid, $today);
    updateWeeklyActuals($uid, $today);

    if ($isIframe) { echo '<html><body><script>parent.loadToday();</script></body></html>'; exit; }
    jsonOut(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

function doWellbeing(): void {
    global $uid, $today;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    $isIframe = isset($_GET['ifr']);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    if ($isIframe && !rateLimit('wellbeing-ifr', 10, 60)) {
        echo '<html><body><script>alert(\'Слишком часто\');parent.loadToday();</script></body></html>'; exit;
    }

    $mood = (int)($_POST['mood'] ?? 0);
    $energy = (int)($_POST['energy'] ?? 0);
    $sleep = (int)($_POST['sleep_quality'] ?? 0);

    if ($mood < 1 || $mood > 5) { if ($isIframe) { echo '<html><body><script>alert(\'Настроение: 1-5\');parent.loadToday();</script></body></html>'; exit; } jsonOut(['ok' => false, 'error' => 'Настроение: 1-5'], 400); }
    if ($energy < 1 || $energy > 5) { if ($isIframe) { echo '<html><body><script>alert(\'Энергия: 1-5\');parent.loadToday();</script></body></html>'; exit; } jsonOut(['ok' => false, 'error' => 'Энергия: 1-5'], 400); }
    if ($sleep < 1 || $sleep > 5) { if ($isIframe) { echo '<html><body><script>alert(\'Сон: 1-5\');parent.loadToday();</script></body></html>'; exit; } jsonOut(['ok' => false, 'error' => 'Сон: 1-5'], 400); }

    $st = db()->prepare('INSERT INTO wellbeing_log (user_id, mood, energy, sleep_quality, note) VALUES (?, ?, ?, ?, NULL)');
    $st->execute([$uid, $mood, $energy, $sleep]);

    autoCompleteMission($uid, $today, 'wellbeing');
    recalcIndex($uid, $today);
    updateWeeklyActuals($uid, $today);

    if ($isIframe) { echo '<html><body><script>parent.loadToday();</script></body></html>'; exit; }
    jsonOut(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

function doActivity(): void {
    global $uid, $today;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
        $input = getRequestInput();
        if (!$input) $input = $_POST;
        $walkMin = (int)($input['walk_min'] ?? 0);
        $steps = (int)($input['steps'] ?? 0);
        $waterL = (float)($input['water_l'] ?? 0);
        db()->prepare('INSERT INTO daily_stats (user_id, log_date, walk_min, steps, water_l) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE walk_min = VALUES(walk_min), steps = VALUES(steps), water_l = VALUES(water_l)')
            ->execute([$uid, $today, $walkMin, $steps, $waterL]);
        if ($walkMin > 0 || $steps > 0) autoCompleteMission($uid, $today, 'walk');
        if ($waterL > 0) autoCompleteMission($uid, $today, 'water');
        recalcIndex($uid, $today);
        updateWeeklyActuals($uid, $today);
        jsonOut(['ok' => true]);
    } else {
        $st = db()->prepare('SELECT walk_min, steps, water_l FROM daily_stats WHERE user_id = ? AND log_date = ?');
        $st->execute([$uid, $today]);
        $row = $st->fetch();
        jsonOut(['ok' => true, 'walk_min' => $row ? (int)$row['walk_min'] : 0, 'steps' => $row ? (int)$row['steps'] : 0, 'water_l' => $row ? (float)$row['water_l'] : 0]);
    }
}

function doSetup(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $strokeDate = trim($input['stroke_date'] ?? '');
    if (!$strokeDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $strokeDate)) {
        jsonOut(['ok' => false, 'error' => 'Некорректная дата'], 400);
    }
    if (strtotime($strokeDate) > time()) {
        jsonOut(['ok' => false, 'error' => 'Дата инсульта не может быть в будущем'], 400);
    }

    $dayNumber = max(1, (int)floor((time() - strtotime($strokeDate)) / 86400) + 1);
    db()->prepare('UPDATE users SET stroke_date = ?, day_number = ? WHERE id = ?')
        ->execute([$strokeDate, $dayNumber, $uid]);

    jsonOut(['ok' => true, 'stroke_date' => $strokeDate, 'day_number' => $dayNumber]);
}

function doIndex(): void {
    global $uid, $today;
    $index = getIndexToday($uid, $today);
    jsonOut(['ok' => true, 'index' => $index]);
}

function doLevelUp(): void {
    global $uid;
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $u = db()->prepare('SELECT current_level FROM users WHERE id = ?');
    $u->execute([$uid]);
    $user = $u->fetch();
    if (!$user) jsonOut(['ok' => false, 'error' => 'User not found'], 404);

    $curLevel = (int)$user['current_level'];
    if ($curLevel >= 6) jsonOut(['ok' => false, 'error' => 'Максимальный уровень уже достигнут'], 400);

    // Gating: all milestones in current level must be unlocked
    seedMilestones($uid);
    $msSt = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND level_num = ? AND is_unlocked = 0');
    $msSt->execute([$uid, $curLevel]);
    $lockedInLevel = (int)$msSt->fetchColumn();
    if ($lockedInLevel > 0) {
        jsonOut(['ok' => false, 'error' => "Сначала завершите все вехи текущего уровня ($lockedInLevel осталось)"], 400);
    }

    $newLevel = $curLevel + 1;
    db()->prepare('UPDATE users SET current_level = ? WHERE id = ?')->execute([$newLevel, $uid]);

    jsonOut(['ok' => true, 'level' => $newLevel]);
}

function doUnlockMilestone(): void {
    global $uid;
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);

    $num = (int)($_POST['milestone_num'] ?? 0);
    if ($num < 1 || $num > 100) jsonOut(['ok' => false, 'error' => 'Неверный номер вехи'], 400);
    if ($num === 100) jsonOut(['ok' => false, 'error' => 'Веха 100 открывается автоматически после всех 99'], 400);

    seedMilestones($uid);
    $ms = db()->prepare('SELECT is_unlocked FROM user_milestones WHERE user_id = ? AND milestone_num = ?');
    $ms->execute([$uid, $num]);
    $row = $ms->fetch();
    if (!$row) jsonOut(['ok' => false, 'error' => 'Веха не найдена'], 404);
    if ($row['is_unlocked']) jsonOut(['ok' => false, 'error' => 'Веха уже открыта'], 400);

    db()->prepare('UPDATE user_milestones SET is_unlocked = 1, unlocked_at = NOW() WHERE user_id = ? AND milestone_num = ?')->execute([$uid, $num]);
    jsonOut(['ok' => true]);
}

function doAnalyses(): void {
    global $uid;
    $st = db()->prepare('SELECT id, analysis_type, analysis_name, result_text, analysis_date, next_date FROM patient_analyses WHERE user_id = ? ORDER BY analysis_date DESC');
    $st->execute([$uid]);
    jsonOut(['ok' => true, 'analyses' => $st->fetchAll()]);
}

function doAnalysesAdd(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    $input = getRequestInput();
    if (!$input) $input = $_POST;

    $type = trim($input['type'] ?? 'other');
    $name = trim($input['name'] ?? '');
    $result = trim($input['result'] ?? '');
    $date = trim($input['date'] ?? '');
    $nextDate = trim($input['next_date'] ?? '');
    if (!$name || !$date) jsonOut(['ok' => false, 'error' => 'Название и дата обязательны'], 400);

    // Auto-suggest next date if not provided
    if (!$nextDate) {
        $intervals = ['blood' => '+3 months', 'mri' => '+12 months', 'ct' => '+12 months', 'ecg' => '+6 months', 'ultrasound' => '+6 months', 'analysis' => '+6 months'];
        $interval = $intervals[$type] ?? '+6 months';
        $nextDate = date('Y-m-d', strtotime($date . ' ' . $interval));
    }

    $st = db()->prepare('INSERT INTO patient_analyses (user_id, analysis_type, analysis_name, result_text, analysis_date, next_date) VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([$uid, $type, $name, $result, $date, $nextDate ?: null]);
    jsonOut(['ok' => true, 'id' => (int)db()->lastInsertId()]);
}

function doUpdateHeight(): void {
    global $uid, $today;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $height = isset($input['height_cm']) && $input['height_cm'] !== '' ? (float)$input['height_cm'] : null;
    if ($height !== null && ($height < 50 || $height > 250)) jsonOut(['ok' => false, 'error' => 'Рост от 50 до 250 см'], 400);
    db()->prepare('UPDATE users SET height_cm = ? WHERE id = ?')->execute([$height, $uid]);
    $GLOBALS['user']['height_cm'] = $height;
    recalcIndex($uid, $today);
    jsonOut(['ok' => true, 'height_cm' => $height]);
}

function doNewLife(): void {
    global $uid;
    $msCnt = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND is_unlocked = 1');
    $msCnt->execute([$uid]);
    $unlocked = (int)$msCnt->fetchColumn();
    if ($unlocked < 100) jsonOut(['ok' => false, 'error' => 'Завершите все 100 вех восстановления', 'milestones_unlocked' => $unlocked], 403);
    $u = db()->prepare('SELECT name, current_level, streak_days, day_number FROM users WHERE id = ?');
    $u->execute([$uid]);
    $user = $u->fetch();
    jsonOut([
        'ok' => true,
        'message' => 'Добро пожаловать в новую жизнь! 🌍',
        'user' => $user,
        'milestones_unlocked' => $unlocked,
    ]);
}

function doMilestones(): void {
    global $uid, $dayNumber, $streakDays, $level, $today;
    seedMilestones($uid);
    checkMilestones($uid);

    $ms = db()->prepare('SELECT milestone_num, stage_num, level_num, title, description, icon, is_unlocked, unlocked_at FROM user_milestones WHERE user_id = ? ORDER BY milestone_num');
    $ms->execute([$uid]);
    $milestones = $ms->fetchAll();

    $manualNums = [55, 65, 70, 75, 85, 90, 95, 99];
    $totalUnlocked = 0;
    foreach ($milestones as $k => $m) {
        if ($m['is_unlocked']) $totalUnlocked++;
        $milestones[$k]['is_auto'] = !in_array((int)$m['milestone_num'], $manualNums);
    }

    $stages = [];
    for ($s = 1; $s <= 20; $s++) {
        $stageMs = array_values(array_filter($milestones, fn($m) => (int)$m['stage_num'] === $s));
        if (empty($stageMs)) continue;
        $unlockedInStage = count(array_filter($stageMs, fn($m) => $m['is_unlocked']));
        $stages[] = [
            'stage_num' => $s,
            'level_num' => (int)$stageMs[0]['level_num'],
            'title' => getStageTitle($s),
            'total' => count($stageMs),
            'unlocked' => $unlockedInStage,
        ];
    }

    // Calculate stats for display
    $pSt = db()->prepare('SELECT COUNT(*) FROM pressure_log WHERE user_id = ?');
    $pSt->execute([$uid]);
    $pressureCount = (int)$pSt->fetchColumn();
    $mSt = db()->prepare('SELECT COUNT(*) FROM daily_missions WHERE user_id = ? AND is_done = 1');
    $mSt->execute([$uid]);
    $missionsDone = (int)$mSt->fetchColumn();

    jsonOut([
        'ok' => true,
        'milestones' => $milestones,
        'stages' => $stages,
        'total_unlocked' => $totalUnlocked,
        'total' => 100,
        'day_number' => $dayNumber,
        'streak' => $streakDays,
        'level' => $level,
        'pressure_count' => $pressureCount,
        'missions_done' => $missionsDone,
    ]);
}

function seedMilestones(int $uid): void {
    $existing = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ?');
    $existing->execute([$uid]);
    if ((int)$existing->fetchColumn() > 0) return;

    // All 100 milestones: [num, stage, level, title, description, icon]
    $data = [
        // Level 1: Первые шаги — Stages 1-4 (milestones 1-20)
        // Stage 1: Основа
        [1, 1, 1, 'Зарегистрировался на платформе', 'Вы сделали первый шаг к восстановлению', '📋'],
        [2, 1, 1, 'Указал дату инсульта', 'Точка отсчёта вашего пути определена', '📅'],
        [3, 1, 1, 'Прошёл определение маршрута', 'Маршрут восстановления построен', '🧭'],
        [4, 1, 1, 'Открыл личный кабинет', 'Ваше пространство для восстановления', '🚪'],
        [5, 1, 1, 'Познакомился с разделами', 'Вы знаете, где что находится', '👁'],
        // Stage 2: Первые измерения
        [6, 2, 1, 'Измерил давление впервые', 'Первый шаг к контролю здоровья', '❤️'],
        [7, 2, 1, 'Отметил самочувствие', 'Вы начали следить за своим состоянием', '😊'],
        [8, 2, 1, 'Записал давление после нагрузки', 'Важно знать, как тело реагирует на активность', '🏃'],
        [9, 2, 1, 'Выполнил первую миссию', 'Маленькое действие — большой шаг', '✅'],
        [10, 2, 1, '3 дня подряд', 'Первая мини-победа над непостоянством', '🔥'],
        // Stage 3: Маленькие привычки
        [11, 3, 1, 'Неделя на платформе', 'Целая неделя заботы о себе', '📆'],
        [12, 3, 1, 'Поставил первую цель', 'У вас есть направление для роста', '🎯'],
        [13, 3, 1, 'Отметил пункт карты жизни', 'Вы приближаетесь к своей цели', '☑'],
        [14, 3, 1, 'Выполнил все миссии дня', 'Дисциплина — ключ к восстановлению', '⭐'],
        [15, 3, 1, '7 дней стрика', 'Неделя без пропусков — вы молодец', '🔥'],
        // Stage 4: Первая высота
        [16, 4, 1, '10 дней на платформе', 'Привычка формируется', '📆'],
        [17, 4, 1, '15 замеров давления', 'Регулярный контроль входит в привычку', '📊'],
        [18, 4, 1, 'Заполнил дневник за неделю', 'Стабильность — признак мастерства', '📓'],
        [19, 4, 1, 'Написал первую запись в историю', 'Ваша история восстановления началась', '✍️'],
        [20, 4, 1, 'Завершил уровень «Первые шаги»', 'Первый уровень пройден!', '🌱'],

        // Level 2: Стабильность — Stages 5-8 (milestones 21-40)
        // Stage 5: Уверенный ритм
        [21, 5, 2, '2 недели на платформе', 'Две недели заботы о себе', '📆'],
        [22, 5, 2, '7 дней стрика подряд', 'Полноценная неделя без перерывов', '🔥'],
        [23, 5, 2, '20 замеров давления', 'Контроль становится привычкой', '📊'],
        [24, 5, 2, '5 выполненных миссий', 'Вы активно работаете над восстановлением', '🎯'],
        [25, 5, 2, 'Неделя с давлением после нагрузки', 'Вы изучаете реакцию своего тела', '🏃'],
        // Stage 6: Внимание к себе
        [26, 6, 2, '3 недели на платформе', 'Три недели — серьёзный срок', '📆'],
        [27, 6, 2, '25 замеров давления', 'Четверть сотни измерений', '📊'],
        [28, 6, 2, '10 миссий выполнено', 'Двузначное число выполненных задач', '🎯'],
        [29, 6, 2, '14 дней стрика', 'Две недели без перерыва', '🔥'],
        [30, 6, 2, 'Проверил карту рисков', 'Вы контролируете факторы риска', '🛡'],
        // Stage 7: Новые горизонты
        [31, 7, 2, 'Месяц на платформе', '30 дней регулярной работы над собой', '🎯'],
        [32, 7, 2, '30 замеров давления', 'Месяц регулярных измерений', '📊'],
        [33, 7, 2, '15 миссий выполнено', 'Половина пути на уровне', '🎯'],
        [34, 7, 2, '21 день стрика', 'Три недели без перерыва', '🔥'],
        [35, 7, 2, 'Выполнил все цели карты жизни', 'Карта жизни пройдена', '☑'],
        // Stage 8: К высоте
        [36, 8, 2, '5 недель на платформе', 'Больше месяца работы над собой', '📆'],
        [37, 8, 2, '40 замеров давления', '40 измерений — отличная статистика', '📊'],
        [38, 8, 2, 'Установил личный рекорд стрика', 'Ваш рекорд — новая планка', '🏆'],
        [39, 8, 2, '30 дней стрика', 'Месяц без единого пропуска', '🔥'],
        [40, 8, 2, 'Завершил уровень «Стабильность»', 'Второй уровень пройден!', '🌿'],

        // Level 3: Возвращение активности — Stages 9-12 (milestones 41-60)
        // Stage 9: Активное восстановление
        [41, 9, 3, '6 недель на платформе', 'Полтора месяца пути', '📆'],
        [42, 9, 3, '50 замеров давления', 'Полсотни измерений — серьёзная база', '📊'],
        [43, 9, 3, '25 миссий выполнено', '25 задач позади', '🎯'],
        [44, 9, 3, 'Неделя с идеальным индексом', 'Идеальная неделя восстановления', '⭐'],
        [45, 9, 3, '45 дней стрика', 'Полтора месяца без пропусков', '🔥'],
        // Stage 10: Лидер привычек
        [46, 10, 3, '2 месяца на платформе', 'Два месяца регулярной работы', '📆'],
        [47, 10, 3, '60 замеров давления', 'Шестьдесят измерений', '📊'],
        [48, 10, 3, '30 миссий выполнено', '30 выполненных задач', '🎯'],
        [49, 10, 3, 'Выполнил личную цель на 100%', 'Цель достигнута полностью', '🎯'],
        [50, 10, 3, '60 дней стрика', 'Два месяца без перерыва', '🔥'],
        // Stage 11: Синхронизация
        [51, 11, 3, '10 недель на платформе', 'Больше двух месяцев', '📆'],
        [52, 11, 3, '70 замеров давления', '70 измерений — вы на высоте', '📊'],
        [53, 11, 3, 'Все миссии выполнены неделю', 'Идеальная неделя без пропусков', '⭐'],
        [54, 11, 3, '75 дней стрика', 'Два с половиной месяца', '🔥'],
        [55, 11, 3, 'Отметил встречу с врачом', 'Врач в курсе вашего прогресса', '👨‍⚕️'],
        // Stage 12: Рубеж
        [56, 12, 3, '3 месяца на платформе', 'Квартал восстановления', '📆'],
        [57, 12, 3, '80 замеров давления', '80 измерений — отличная статистика', '📊'],
        [58, 12, 3, '50 миссий выполнено', 'Полсотни выполненных задач', '🎯'],
        [59, 12, 3, '90 дней стрика', 'Три месяца без пропусков', '🔥'],
        [60, 12, 3, 'Завершил уровень «Возвращение активности»', 'Третий уровень пройден!', '🌳'],

        // Level 4: Независимость — Stages 13-16 (milestones 61-80)
        // Stage 13: Самостоятельность
        [61, 13, 4, '100 замеров давления', 'Сотня измерений — юбилей!', '🎉'],
        [62, 13, 4, '14 недель на платформе', 'Больше трёх месяцев', '📆'],
        [63, 13, 4, 'Месяц идеальных дней', 'Целый месяц без пропусков миссий', '⭐'],
        [64, 13, 4, '120 дней стрика', 'Четыре месяца непрерывной работы', '🔥'],
        [65, 13, 4, 'Вернулся к любимому хобби', 'Жизнь возвращается в привычное русло', '🎨'],
        // Stage 14: Свобода движения
        [66, 14, 4, '4 месяца на платформе', 'Треть года восстановления', '📆'],
        [67, 14, 4, 'Давление в норме месяц', 'Месяц стабильных показателей', '❤️'],
        [68, 14, 4, '75 миссий выполнено', '75 задач позади', '🎯'],
        [69, 14, 4, '150 дней стрика', 'Пять месяцев без пропусков', '🔥'],
        [70, 14, 4, 'Самостоятельно спланировал день', 'Вы управляете своим временем', '📋'],
        // Stage 15: Сила опыта
        [71, 15, 4, '5 месяцев на платформе', 'Пять месяцев работы над собой', '📆'],
        [72, 15, 4, '150 замеров давления', 'Полторы сотни измерений', '📊'],
        [73, 15, 4, '100 миссий выполнено', 'Сотня выполненных задач', '🎯'],
        [74, 15, 4, '180 дней стрика', 'Полгода без пропусков', '🔥'],
        [75, 15, 4, 'Поделился опытом с другим', 'Вы помогаете другим на пути', '🤝'],
        // Stage 16: Полёт
        [76, 16, 4, 'Полгода на платформе', '6 месяцев — серьёзная дата', '📆'],
        [77, 16, 4, '200 замеров давления', 'Двести измерений — впечатляет', '📊'],
        [78, 16, 4, 'Все миссии за месяц выполнены', 'Идеальный месяц', '⭐'],
        [79, 16, 4, '210 дней стрика', 'Семь месяцев без перерыва', '🔥'],
        [80, 16, 4, 'Завершил уровень «Независимость»', 'Четвёртый уровень пройден!', '🌳'],

        // Level 5: Новый маршрут — Stages 17-20 (milestones 81-100)
        // Stage 17: Возвращение к жизни
        [81, 17, 5, '8 месяцев на платформе', 'Восемь месяцев восстановления', '📆'],
        [82, 17, 5, 'Давление в норме 3 месяца', 'Три месяца стабильных показателей', '❤️'],
        [83, 17, 5, '150 миссий выполнено', 'Полторы сотни выполненных задач', '🎯'],
        [84, 17, 5, '270 дней стрика', 'Девять месяцев без пропусков', '🔥'],
        [85, 17, 5, 'Вернулся к работе', 'Профессиональная жизнь восстановлена', '💼'],
        // Stage 18: Новая высота
        [86, 18, 5, '9 месяцев на платформе', 'Девять месяцев работы', '📆'],
        [87, 18, 5, '300 замеров давления', 'Триста измерений — феноменально', '📊'],
        [88, 18, 5, '300 дней стрика', 'Десять месяцев без пропусков', '🔥'],
        [89, 18, 5, 'Поставил новую большую цель', 'Впереди новые горизонты', '🎯'],
        [90, 18, 5, 'Помог 3 пациентам советом', 'Ваш опыт вдохновляет других', '🤝'],
        // Stage 19: Мастер восстановления
        [91, 19, 5, '10 месяцев на платформе', 'Десять месяцев пути', '📆'],
        [92, 19, 5, '350 замеров давления', '350 измерений — вы чемпион', '📊'],
        [93, 19, 5, '200 миссий выполнено', 'Двести выполненных задач', '🎯'],
        [94, 19, 5, '330 дней стрика', 'Одиннадцать месяцев без пропусков', '🔥'],
        [95, 19, 5, 'Живёт полноценной жизнью', 'Восстановление — это новая норма', '🌟'],
        // Stage 20: ФИНАЛ
        [96, 20, 5, 'Год на платформе', '365 дней заботы о себе', '🏆'],
        [97, 20, 5, '365 дней стрика', 'Год без единого пропуска', '🔥'],
        [98, 20, 5, '500 замеров давления', 'Пятьсот измерений — вы легенда', '📊'],
        [99, 20, 5, 'Стал наставником для новичков', 'Ваш опыт — путеводная звезда', '🌟'],
        [100, 20, 5, 'ПРОЙДЕН ВЕСЬ ПУТЬ!', 'Все 100 жизненных вех позади!', '🎉'],
    ];

    $ins = db()->prepare('INSERT INTO user_milestones (user_id, milestone_num, stage_num, level_num, title, description, icon) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($data as $m) {
        $ins->execute([$uid, $m[0], $m[1], $m[2], $m[3], $m[4], $m[5]]);
    }
}

function checkMilestones(int $uid): void {
    // Get locked milestones
    $locked = db()->prepare('SELECT milestone_num FROM user_milestones WHERE user_id = ? AND is_unlocked = 0 ORDER BY milestone_num');
    $locked->execute([$uid]);
    $lockedNums = $locked->fetchAll(PDO::FETCH_COLUMN);
    if (empty($lockedNums)) return;

    // User stats
    $uSt = db()->prepare('SELECT current_level, day_number, streak_days, stroke_date, created_at FROM users WHERE id = ?');
    $uSt->execute([$uid]);
    $u = $uSt->fetch();
    if (!$u) return;

    $level = (int)$u['current_level'];
    $dayNumber = (int)$u['day_number'];
    $streak = (int)$u['streak_days'];
    $daysSinceCreated = $u['created_at'] ? max(1, (int)floor((time() - strtotime($u['created_at'])) / 86400) + 1) : $dayNumber;

    $pSt = db()->prepare('SELECT COUNT(*) FROM pressure_log WHERE user_id = ?');
    $pSt->execute([$uid]);
    $pCount = (int)$pSt->fetchColumn();

    $peSt = db()->prepare("SELECT COUNT(*) FROM pressure_log WHERE user_id = ? AND measurement_type = 'post_exercise'");
    $peSt->execute([$uid]);
    $peCount = (int)$peSt->fetchColumn();

    $wbSt = db()->prepare('SELECT COUNT(*) FROM wellbeing_log WHERE user_id = ?');
    $wbSt->execute([$uid]);
    $wbCount = (int)$wbSt->fetchColumn();

    $mSt = db()->prepare('SELECT COUNT(*) FROM daily_missions WHERE user_id = ? AND is_done = 1');
    $mSt->execute([$uid]);
    $mDone = (int)$mSt->fetchColumn();

    $lmSt = db()->prepare('SELECT COUNT(*) FROM life_map WHERE user_id = ? AND is_checked = 1');
    $lmSt->execute([$uid]);
    $lmChecked = (int)$lmSt->fetchColumn();

    $lmTotalSt = db()->prepare('SELECT COUNT(*) FROM life_map WHERE user_id = ?');
    $lmTotalSt->execute([$uid]);
    $lmTotal = (int)$lmTotalSt->fetchColumn();

    $gSt = db()->prepare("SELECT COUNT(*) FROM personal_goals WHERE user_id = ? AND is_active = 1 AND current_value >= target_value");
    $gSt->execute([$uid]);
    $gDone = (int)$gSt->fetchColumn();

    $sSt = db()->prepare("SELECT COUNT(*) FROM my_story WHERE user_id = ? AND entry_type = 'manual'");
    $sSt->execute([$uid]);
    $sCount = (int)$sSt->fetchColumn();

    // Check all-missions-today
    $allMissionsToday = false;
    $amtSt = db()->prepare("SELECT COUNT(*) = SUM(is_done) as all_done FROM daily_missions WHERE user_id = ? AND date = CURDATE()");
    $amtSt->execute([$uid]);
    $amtRow = $amtSt->fetch();
    $allMissionsToday = $amtRow && $amtRow['all_done'];

    // Check perfect week
    $perfectWeek = false;
    $pwSt = db()->prepare("SELECT COUNT(DISTINCT date) = 7 as pw FROM daily_missions WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND is_done = 1 GROUP BY user_id HAVING COUNT(DISTINCT date) = 7");
    $pwSt->execute([$uid]);
    $perfectWeek = (bool)$pwSt->fetch();

    // Check ideal index week
    $idealIndexWeek = false;
    $iiSt = db()->prepare("SELECT COUNT(*) FROM recovery_index WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND total >= 90");
    $iiSt->execute([$uid]);
    $idealIndexWeek = (int)$iiSt->fetchColumn() >= 7;

    // Check pressure in norm month
    $normMonth = false;
    $nmSt = db()->prepare("SELECT COUNT(DISTINCT DATE(measured_at)) FROM pressure_log WHERE user_id = ? AND DATE(measured_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND systolic BETWEEN 90 AND 140 AND diastolic BETWEEN 60 AND 90");
    $nmSt->execute([$uid]);
    $normDays = (int)$nmSt->fetchColumn();
    $nmTotalSt = db()->prepare("SELECT COUNT(DISTINCT DATE(measured_at)) FROM pressure_log WHERE user_id = ? AND DATE(measured_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
    $nmTotalSt->execute([$uid]);
    $normTotalDays = (int)$nmTotalSt->fetchColumn();
    $normMonth = $normTotalDays > 0 && $normDays >= $normTotalDays * 0.8;

    // Perfect month (all missions done for 30 days)
    $perfectMonth = false;
    $pmSt = db()->prepare("SELECT COUNT(DISTINCT date) as cnt FROM daily_missions WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY) AND is_done = 1 GROUP BY user_id HAVING cnt = (SELECT COUNT(DISTINCT d2.date) FROM daily_missions d2 WHERE d2.user_id = ? AND d2.date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY))");
    $pmSt->execute([$uid, $uid]);
    $pmRow = $pmSt->fetch();
    if ($pmRow) {
        $pmTotalSt = db()->prepare("SELECT COUNT(DISTINCT date) FROM daily_missions WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)");
        $pmTotalSt->execute([$uid]);
        $pmTotal = (int)$pmTotalSt->fetchColumn();
        $perfectMonth = (int)$pmRow['cnt'] >= min(30, $pmTotal);
    }

    // Pressure in norm for 3 months (milestone 82)
    $nm3St = db()->prepare("SELECT COUNT(DISTINCT DATE(measured_at)) FROM pressure_log WHERE user_id = ? AND DATE(measured_at) >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) AND systolic BETWEEN 90 AND 140 AND diastolic BETWEEN 60 AND 90");
    $nm3St->execute([$uid]);
    $normDays3 = (int)$nm3St->fetchColumn();
    $nm3TotalSt = db()->prepare("SELECT COUNT(DISTINCT DATE(measured_at)) FROM pressure_log WHERE user_id = ? AND DATE(measured_at) >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)");
    $nm3TotalSt->execute([$uid]);
    $normTotalDays3 = (int)$nm3TotalSt->fetchColumn();
    $norm3Months = $normTotalDays3 > 0 && $normDays3 >= $normTotalDays3 * 0.8;

    // Diary week (milestone 18)
    $diaryWeekDays = 0;
    $dwSt = db()->prepare("SELECT COUNT(DISTINCT DATE(measured_at)) FROM pressure_log WHERE user_id = ? AND DATE(measured_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)");
    $dwSt->execute([$uid]);
    $diaryWeekDays = (int)$dwSt->fetchColumn();

    $now = date('Y-m-d H:i:s');
    $unlockSt = db()->prepare('UPDATE user_milestones SET is_unlocked = 1, unlocked_at = ? WHERE user_id = ? AND milestone_num = ? AND is_unlocked = 0');

    foreach ($lockedNums as $mnum) {
        $mnum = (int)$mnum;
        $unlock = false;

        if ($mnum <= 5) { $unlock = true; } // auto-unlock basics
        elseif ($mnum === 6) { $unlock = $pCount >= 1; }
        elseif ($mnum === 7) { $unlock = $wbCount >= 1; }
        elseif ($mnum === 8) { $unlock = $peCount >= 1; }
        elseif ($mnum === 9) { $unlock = $mDone >= 1; }
        elseif ($mnum === 10) { $unlock = $streak >= 3; }
        elseif ($mnum === 11) { $unlock = $daysSinceCreated >= 7; }
        elseif ($mnum === 12) { $unlock = $gDone >= 1; }
        elseif ($mnum === 13) { $unlock = $lmChecked >= 1; }
        elseif ($mnum === 14) { $unlock = $allMissionsToday; }
        elseif ($mnum === 15) { $unlock = $streak >= 7; }
        elseif ($mnum === 16) { $unlock = $daysSinceCreated >= 10; }
        elseif ($mnum === 17) { $unlock = $pCount >= 15; }
        elseif ($mnum === 18) { $unlock = $diaryWeekDays >= 5; }
        elseif ($mnum === 19) { $unlock = $sCount >= 1; }
        elseif ($mnum === 20) { $unlock = $level >= 2; }
        // Level 2
        elseif ($mnum === 21) { $unlock = $daysSinceCreated >= 14; }
        elseif ($mnum === 22) { $unlock = $streak >= 7; }
        elseif ($mnum === 23) { $unlock = $pCount >= 20; }
        elseif ($mnum === 24) { $unlock = $mDone >= 5; }
        elseif ($mnum === 25) { $unlock = $peCount >= 7; }
        elseif ($mnum === 26) { $unlock = $daysSinceCreated >= 21; }
        elseif ($mnum === 27) { $unlock = $pCount >= 25; }
        elseif ($mnum === 28) { $unlock = $mDone >= 10; }
        elseif ($mnum === 29) { $unlock = $streak >= 14; }
        elseif ($mnum === 30) { $unlock = true; } // risk map viewed - always can be
        elseif ($mnum === 31) { $unlock = $daysSinceCreated >= 30; }
        elseif ($mnum === 32) { $unlock = $pCount >= 30; }
        elseif ($mnum === 33) { $unlock = $mDone >= 15; }
        elseif ($mnum === 34) { $unlock = $streak >= 21; }
        elseif ($mnum === 35) { $unlock = $lmTotal > 0 && $lmChecked >= $lmTotal; }
        elseif ($mnum === 36) { $unlock = $daysSinceCreated >= 35; }
        elseif ($mnum === 37) { $unlock = $pCount >= 40; }
        elseif ($mnum === 38) { $unlock = $streak >= 7; }
        elseif ($mnum === 39) { $unlock = $streak >= 30; }
        elseif ($mnum === 40) { $unlock = $level >= 3; }
        // Level 3
        elseif ($mnum === 41) { $unlock = $daysSinceCreated >= 42; }
        elseif ($mnum === 42) { $unlock = $pCount >= 50; }
        elseif ($mnum === 43) { $unlock = $mDone >= 25; }
        elseif ($mnum === 44) { $unlock = $idealIndexWeek; }
        elseif ($mnum === 45) { $unlock = $streak >= 45; }
        elseif ($mnum === 46) { $unlock = $daysSinceCreated >= 60; }
        elseif ($mnum === 47) { $unlock = $pCount >= 60; }
        elseif ($mnum === 48) { $unlock = $mDone >= 30; }
        elseif ($mnum === 49) { $unlock = $gDone >= 1; }
        elseif ($mnum === 50) { $unlock = $streak >= 60; }
        elseif ($mnum === 51) { $unlock = $daysSinceCreated >= 70; }
        elseif ($mnum === 52) { $unlock = $pCount >= 70; }
        elseif ($mnum === 53) { $unlock = $perfectWeek; }
        elseif ($mnum === 54) { $unlock = $streak >= 75; }
        elseif ($mnum === 55) { $unlock = false; } // doctor visit - manual trigger
        elseif ($mnum === 56) { $unlock = $daysSinceCreated >= 90; }
        elseif ($mnum === 57) { $unlock = $pCount >= 80; }
        elseif ($mnum === 58) { $unlock = $mDone >= 50; }
        elseif ($mnum === 59) { $unlock = $streak >= 90; }
        elseif ($mnum === 60) { $unlock = $level >= 4; }
        // Level 4
        elseif ($mnum === 61) { $unlock = $pCount >= 100; }
        elseif ($mnum === 62) { $unlock = $daysSinceCreated >= 98; }
        elseif ($mnum === 63) { $unlock = $perfectMonth; }
        elseif ($mnum === 64) { $unlock = $streak >= 120; }
        elseif ($mnum === 65) { $unlock = false; } // hobby - manual
        elseif ($mnum === 66) { $unlock = $daysSinceCreated >= 120; }
        elseif ($mnum === 67) { $unlock = $normMonth; }
        elseif ($mnum === 68) { $unlock = $mDone >= 75; }
        elseif ($mnum === 69) { $unlock = $streak >= 150; }
        elseif ($mnum === 70) { $unlock = false; } // planned day - manual
        elseif ($mnum === 71) { $unlock = $daysSinceCreated >= 150; }
        elseif ($mnum === 72) { $unlock = $pCount >= 150; }
        elseif ($mnum === 73) { $unlock = $mDone >= 100; }
        elseif ($mnum === 74) { $unlock = $streak >= 180; }
        elseif ($mnum === 75) { $unlock = false; } // shared experience - manual
        elseif ($mnum === 76) { $unlock = $daysSinceCreated >= 180; }
        elseif ($mnum === 77) { $unlock = $pCount >= 200; }
        elseif ($mnum === 78) { $unlock = $perfectMonth; }
        elseif ($mnum === 79) { $unlock = $streak >= 210; }
        elseif ($mnum === 80) { $unlock = $level >= 5; }
        // Level 5
        elseif ($mnum === 81) { $unlock = $daysSinceCreated >= 240; }
        elseif ($mnum === 82) { $unlock = $norm3Months; }
        elseif ($mnum === 83) { $unlock = $mDone >= 150; }
        elseif ($mnum === 84) { $unlock = $streak >= 270; }
        elseif ($mnum === 85) { $unlock = false; } // returned to work - manual
        elseif ($mnum === 86) { $unlock = $daysSinceCreated >= 270; }
        elseif ($mnum === 87) { $unlock = $pCount >= 300; }
        elseif ($mnum === 88) { $unlock = $streak >= 300; }
        elseif ($mnum === 89) { $unlock = $gDone >= 2; } // new big goal
        elseif ($mnum === 90) { $unlock = false; } // helped 3 patients - manual
        elseif ($mnum === 91) { $unlock = $daysSinceCreated >= 300; }
        elseif ($mnum === 92) { $unlock = $pCount >= 350; }
        elseif ($mnum === 93) { $unlock = $mDone >= 200; }
        elseif ($mnum === 94) { $unlock = $streak >= 330; }
        elseif ($mnum === 95) { $unlock = false; } // full life - manual/check
        elseif ($mnum === 96) { $unlock = $daysSinceCreated >= 365; }
        elseif ($mnum === 97) { $unlock = $streak >= 365; }
        elseif ($mnum === 98) { $unlock = $pCount >= 500; }
        elseif ($mnum === 99) { $unlock = false; } // mentor - manual
        elseif ($mnum === 100) {
            $ms99St = db()->prepare("SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND is_unlocked = 1 AND milestone_num BETWEEN 1 AND 99");
            $ms99St->execute([$uid]);
            $unlock = (int)$ms99St->fetchColumn() >= 99;
        }

        if ($unlock) {
            $unlockSt->execute([$now, $uid, $mnum]);
        }
    }

    // Special: milestone 100 - all 99 others must be unlocked
    if (in_array(100, $lockedNums)) {
        $unlockedCount = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND is_unlocked = 1 AND milestone_num < 100');
        $unlockedCount->execute([$uid]);
        if ((int)$unlockedCount->fetchColumn() >= 99) {
            $unlockSt->execute([$now, $uid, 100]);
        }
    }
}

function getTodayNutrition(int $uid, string $date, ?float $heightCm = null): array {
    $st = db()->prepare('SELECT calories, carbs_g, fats_g, proteins_g, weight_kg FROM daily_stats WHERE user_id = ? AND log_date = ?');
    $st->execute([$uid, $date]);
    $row = $st->fetch();
    if (!$row) return ['has_data' => false, 'calories' => 0, 'carbs_g' => 0, 'fats_g' => 0, 'proteins_g' => 0, 'weight_kg' => null];
    $weight = $row['weight_kg'] !== null ? (float)$row['weight_kg'] : null;
    $bmi = null;
    $bmiLabel = null;
    if ($weight !== null && $heightCm !== null && $heightCm > 0) {
        $bmi = round($weight / (($heightCm / 100) ** 2), 1);
        $bmiLabel = $bmi < 16 ? 'Выраженный дефицит' : ($bmi < 18.5 ? 'Недостаточный вес' : ($bmi < 25 ? 'Норма' : ($bmi < 30 ? 'Избыточный вес' : ($bmi < 35 ? 'Ожирение I ст.' : 'Ожирение II+ ст.'))));
    }
    return ['has_data' => true, 'calories' => (int)$row['calories'], 'carbs_g' => (float)$row['carbs_g'], 'fats_g' => (float)$row['fats_g'], 'proteins_g' => (float)$row['proteins_g'], 'weight_kg' => $weight, 'bmi' => $bmi, 'bmi_label' => $bmiLabel];
}

function doNutrition(): void {
    global $uid, $today;
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

    if ($isPost) {
        if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
        $input = getRequestInput();
        if (!$input) $input = $_POST;

        $calories = (int)($input['calories'] ?? 0);
        $carbs = (float)($input['carbs_g'] ?? 0);
        $fats = (float)($input['fats_g'] ?? 0);
        $proteins = (float)($input['proteins_g'] ?? 0);
        $weight = isset($input['weight_kg']) && $input['weight_kg'] !== '' ? (float)$input['weight_kg'] : null;

        db()->prepare('INSERT INTO daily_stats (user_id, log_date, calories, carbs_g, fats_g, proteins_g, weight_kg) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE calories = VALUES(calories), carbs_g = VALUES(carbs_g), fats_g = VALUES(fats_g), proteins_g = VALUES(proteins_g), weight_kg = VALUES(weight_kg)')
            ->execute([$uid, $today, $calories, $carbs, $fats, $proteins, $weight]);

        jsonOut(['ok' => true]);
    } else {
        $st = db()->prepare('SELECT calories, carbs_g, fats_g, proteins_g, weight_kg FROM daily_stats WHERE user_id = ? AND log_date = ?');
        $st->execute([$uid, $today]);
        $row = $st->fetch();
        if (!$row) {
            jsonOut(['ok' => true, 'has_data' => false, 'calories' => 0, 'carbs_g' => 0, 'fats_g' => 0, 'proteins_g' => 0, 'weight_kg' => null]);
        } else {
            jsonOut(['ok' => true, 'has_data' => true, 'calories' => (int)$row['calories'], 'carbs_g' => (float)$row['carbs_g'], 'fats_g' => (float)$row['fats_g'], 'proteins_g' => (float)$row['proteins_g'], 'weight_kg' => $row['weight_kg'] !== null ? (float)$row['weight_kg'] : null]);
        }
    }
}

function getStageTitle(int $stageNum): string {
    $titles = [
        1 => 'Основа', 2 => 'Первые измерения', 3 => 'Маленькие привычки', 4 => 'Первая высота',
        5 => 'Уверенный ритм', 6 => 'Внимание к себе', 7 => 'Новые горизонты', 8 => 'К высоте',
        9 => 'Активное восстановление', 10 => 'Лидер привычек', 11 => 'Синхронизация', 12 => 'Рубеж',
        13 => 'Самостоятельность', 14 => 'Свобода движения', 15 => 'Сила опыта', 16 => 'Полёт',
        17 => 'Возвращение к жизни', 18 => 'Новая высота', 19 => 'Мастер восстановления', 20 => 'ФИНАЛ',
    ];
    return $titles[$stageNum] ?? "Этап $stageNum";
}

function doRecalc(): void {
    global $uid, $today;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    recalcIndex($uid, $today);
    recalcStreak($uid);
    $index = getIndexToday($uid, $today);
    jsonOut(['ok' => true, 'index' => $index]);
}

function doRiskMap(): void {
    global $uid, $today;
    $score = 0;
    $factors = [];

    // --- Давление ---
    $pSt = db()->prepare('SELECT systolic, diastolic, pulse FROM pressure_log WHERE user_id = ? ORDER BY measured_at DESC LIMIT 1');
    $pSt->execute([$uid]);
    $p = $pSt->fetch();
    if ($p) {
        if ($p['systolic'] > 140 || $p['diastolic'] > 90) {
            $score += 20;
            $factors[] = ['key' => 'pressure', 'label' => 'Давление', 'status' => 'attention', 'value' => $p['systolic'] . '/' . $p['diastolic'], 'desc' => 'Выше нормы'];
        } else {
            $factors[] = ['key' => 'pressure', 'label' => 'Давление', 'status' => 'ok', 'value' => $p['systolic'] . '/' . $p['diastolic'], 'desc' => 'В норме'];
        }
    } else {
        $score += 15;
        $factors[] = ['key' => 'pressure', 'label' => 'Давление', 'status' => 'missing', 'value' => '—', 'desc' => 'Нет измерений'];
    }

    // --- Самочувствие (mood + energy за последние 7 дней) ---
    $wbSt = db()->prepare("SELECT ROUND(AVG(mood),1) as avg_mood, ROUND(AVG(energy),1) as avg_energy, ROUND(AVG(sleep_quality),1) as avg_sleep FROM wellbeing_log WHERE user_id = ? AND logged_at >= DATE_SUB(?, INTERVAL 7 DAY)");
    $wbSt->execute([$uid, $today]);
    $wbAvg = $wbSt->fetch();
    if ($wbAvg && $wbAvg['avg_mood'] !== null) {
        $avgWellbeing = ((float)$wbAvg['avg_mood'] + (float)$wbAvg['avg_energy'] + (float)$wbAvg['avg_sleep']) / 3;
        if ($avgWellbeing < 3) {
            $score += 15;
            $factors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'status' => 'attention', 'value' => $avgWellbeing . '/5', 'desc' => 'Ниже нормы'];
        } else {
            $factors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'status' => 'ok', 'value' => $avgWellbeing . '/5', 'desc' => 'Стабильно'];
        }
    } else {
        $score += 10;
        $factors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'status' => 'missing', 'value' => '—', 'desc' => 'Нет данных'];
    }

    // --- Вес (последние 2 замера для тренда) ---
    $wtSt = db()->prepare('SELECT log_date, weight_kg FROM daily_stats WHERE user_id = ? AND weight_kg IS NOT NULL ORDER BY log_date DESC LIMIT 2');
    $wtSt->execute([$uid]);
    $weights = $wtSt->fetchAll();
    if (count($weights) >= 1) {
        $lastWt = (float)$weights[0]['weight_kg'];
        $trend = '';
        if (count($weights) >= 2) {
            $prevWt = (float)$weights[1]['weight_kg'];
            $diff = abs($lastWt - $prevWt);
            if ($diff > 3) {
                $score += 12;
                $trend = 'Резкое изменение';
                $factors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'attention', 'value' => $lastWt . ' кг', 'desc' => $trend];
            } else {
                $trend = 'Стабильно';
                $factors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'ok', 'value' => $lastWt . ' кг', 'desc' => $trend];
            }
        } else {
            $factors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'ok', 'value' => $lastWt . ' кг', 'desc' => 'Первый замер'];
        }
    } else {
        $score += 8;
        $factors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'missing', 'value' => '—', 'desc' => 'Нет данных'];
    }

    // --- Активность за последние 7 дней ---
    $actSt = db()->prepare("SELECT COUNT(DISTINCT date) as active_days FROM daily_missions WHERE user_id = ? AND date >= DATE_SUB(?, INTERVAL 7 DAY) AND is_done = 1");
    $actSt->execute([$uid, $today]);
    $activeDays = (int)($actSt->fetch()['active_days'] ?? 0);
    if ($activeDays < 3) {
        $score += 18;
        $factors[] = ['key' => 'activity', 'label' => 'Активность', 'status' => 'attention', 'value' => $activeDays . ' дн./нед.', 'desc' => 'Мало'];
    } else {
        $factors[] = ['key' => 'activity', 'label' => 'Активность', 'status' => 'ok', 'value' => $activeDays . ' дн./нед.', 'desc' => 'Достаточно'];
    }

    // --- Своевременность анализов ---
    $anSt = db()->prepare("SELECT COUNT(*) as cnt FROM patient_analyses WHERE user_id = ? AND next_date IS NOT NULL AND next_date < ?");
    $anSt->execute([$uid, $today]);
    $overdue = (int)($anSt->fetch()['cnt'] ?? 0);
    if ($overdue > 0) {
        $score += min(15, $overdue * 5);
        $factors[] = ['key' => 'analyses', 'label' => 'Анализы', 'status' => 'attention', 'value' => $overdue . ' просрочено', 'desc' => 'Требуется сдача'];
    } else {
        $hasAny = db()->prepare('SELECT COUNT(*) FROM patient_analyses WHERE user_id = ?');
        $hasAny->execute([$uid]);
        $any = (int)$hasAny->fetchColumn();
        if ($any > 0) {
            $factors[] = ['key' => 'analyses', 'label' => 'Анализы', 'status' => 'ok', 'value' => 'В срок', 'desc' => 'Хорошо'];
        } else {
            $score += 5;
            $factors[] = ['key' => 'analyses', 'label' => 'Анализы', 'status' => 'missing', 'value' => '—', 'desc' => 'Не добавлены'];
        }
    }

    $score = min(100, $score);
    $level = $score < 30 ? 'low' : ($score < 60 ? 'medium' : 'high');
    $label = ['low' => 'Низкий риск', 'medium' => 'Средний риск', 'high' => 'Высокий риск'][$level];

    jsonOut(['ok' => true, 'score' => $score, 'level' => $level, 'label' => $label, 'factors' => $factors]);
}

function doFamilyIndex(): void {
    global $uid;
    // Пациент смотрит на активность своих родственников
    $stmt = db()->prepare('SELECT family_user_id FROM family_links WHERE patient_user_id = ? AND is_active = 1');
    $stmt->execute([$uid]);
    $links = $stmt->fetchAll();
    $totalScore = 0;
    $count = 0;
    foreach ($links as $link) {
        $fid = (int)$link['family_user_id'];
        // Простая метрика: активность родственника (входы, просмотры)
        $log = db()->prepare('SELECT COUNT(*) as cnt FROM data_processing_log WHERE user_id = ? AND action = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $log->execute([$fid, 'family_view']);
        $cnt = (int)($log->fetch()['cnt'] ?? 0);
        $score = min(100, $cnt * 20 + 50); // 50 база + 20 за просмотр
        $totalScore += $score;
        $count++;
    }
    $index = $count > 0 ? round($totalScore / $count) : 0;
    jsonOut(['ok' => true, 'index' => $index, 'members' => $count]);
}

function doPassport(): void {
    global $uid, $route, $strokeDate, $dayNumber, $level, $streakDays, $routeNames, $levelNames, $today;

    // --- 1. User info ---
    $userSt = db()->prepare('SELECT name, email, phone, created_at, verified, height_cm, birth_year, gender FROM users WHERE id = ?');
    $userSt->execute([$uid]);
    $u = $userSt->fetch();

    // --- 2. Recovery index today ---
    seedMilestones($uid);
    checkMilestones($uid);
    $index = getIndexToday($uid, $today);

    // --- 3. Index history (7 days) ---
    $ihSt = db()->prepare('SELECT date, total FROM recovery_index WHERE user_id = ? AND date >= DATE_SUB(?, INTERVAL 6 DAY) ORDER BY date ASC');
    $ihSt->execute([$uid, $today]);
    $indexHistory = array_map(fn($r) => ['date' => $r['date'], 'total' => (int)$r['total']], $ihSt->fetchAll());

    // --- 4. Milestones progress ---
    $msCnt = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND is_unlocked = 1');
    $msCnt->execute([$uid]);
    $milestonesUnlocked = (int)$msCnt->fetchColumn();
    $msTotal = 100;
    $msLevelLocked = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND level_num = ? AND is_unlocked = 0');
    $msLevelLocked->execute([$uid, $level]);
    $milestonesLevelLocked = (int)$msLevelLocked->fetchColumn();
    $msLevelTotal = db()->prepare('SELECT COUNT(*) FROM user_milestones WHERE user_id = ? AND level_num = ?');
    $msLevelTotal->execute([$uid, $level]);
    $levelMsTotal = (int)$msLevelTotal->fetchColumn();
    $nextMsSt = db()->prepare('SELECT milestone_num, title, icon FROM user_milestones WHERE user_id = ? AND is_unlocked = 0 ORDER BY milestone_num LIMIT 1');
    $nextMsSt->execute([$uid]);
    $nextMs = $nextMsSt->fetch();
    $nextMilestone = $nextMs ? ['num' => (int)$nextMs['milestone_num'], 'title' => $nextMs['title'], 'icon' => $nextMs['icon']] : null;

    // --- 5. Key metrics today ---
    $missions = getMissionsToday($uid, $today);
    $missionsDone = count(array_filter($missions, fn($m) => $m['is_done']));
    $missionsTotal = count($missions);

    $prSt = db()->prepare("SELECT id, systolic, diastolic, pulse, measurement_type, measured_at FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? ORDER BY FIELD(measurement_type,'rest','post_exercise'), measured_at DESC");
    $prSt->execute([$uid, $today]);
    $pressureToday = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'systolic' => (int)$r['systolic'],
        'diastolic' => (int)$r['diastolic'],
        'pulse' => $r['pulse'] ? (int)$r['pulse'] : null,
        'after_exercise' => ($r['measurement_type'] ?? '') === 'post_exercise' ? 1 : 0,
        'time' => date('H:i', strtotime($r['measured_at']))
    ], $prSt->fetchAll());

    $wbSt = db()->prepare('SELECT id, mood, energy, sleep_quality, logged_at FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) = ? ORDER BY logged_at DESC');
    $wbSt->execute([$uid, $today]);
    $wellbeingToday = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'mood' => (int)$r['mood'],
        'energy' => (int)$r['energy'],
        'sleep' => (int)$r['sleep_quality'],
        'time' => date('H:i', strtotime($r['logged_at']))
    ], $wbSt->fetchAll());

    $actSt = db()->prepare('SELECT walk_min, steps, water_l FROM daily_stats WHERE user_id = ? AND log_date = ?');
    $actSt->execute([$uid, $today]);
    $actRow = $actSt->fetch();
    $activityToday = $actRow ? ['walk_min' => (int)$actRow['walk_min'], 'steps' => (int)$actRow['steps'], 'water_l' => (float)$actRow['water_l']] : ['walk_min' => 0, 'steps' => 0, 'water_l' => 0];

    // --- 6. Achievements (top 8) ---
    $achSt = db()->prepare('SELECT milestone_num, title, icon, unlocked_at FROM user_milestones WHERE user_id = ? AND is_unlocked = 1 ORDER BY milestone_num DESC LIMIT 8');
    $achSt->execute([$uid]);
    $achievements = array_map(fn($r) => [
        'num' => (int)$r['milestone_num'],
        'title' => $r['title'],
        'icon' => $r['icon'],
        'unlocked_at' => $r['unlocked_at']
    ], array_reverse($achSt->fetchAll()));

    // --- 7. Life map ---
    $lmSt = db()->prepare('SELECT id, item_text, is_checked, checked_at FROM life_map WHERE user_id = ? ORDER BY sort_order, id');
    $lmSt->execute([$uid]);
    $lifeMapItems = $lmSt->fetchAll();
    $lifeMapChecked = count(array_filter($lifeMapItems, fn($r) => $r['is_checked']));
    $lifeMapTotal = count($lifeMapItems);

    // --- 8. Personal goals ---
    $goalSt = db()->prepare('SELECT id, icon, title, target_value, current_value, unit, created_at FROM personal_goals WHERE user_id = ? AND is_active = 1 ORDER BY created_at DESC');
    $goalSt->execute([$uid]);
    $goals = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'icon' => $r['icon'],
        'title' => $r['title'],
        'target' => (int)$r['target_value'],
        'current' => (int)$r['current_value'],
        'unit' => $r['unit'],
        'progress_pct' => (int)$r['target_value'] > 0 ? min(100, round((int)$r['current_value'] / (int)$r['target_value'] * 100)) : 0
    ], $goalSt->fetchAll());

    // --- 9. Risk map ---
    $riskScore = 0;
    $riskFactors = [];

    $pSt = db()->prepare('SELECT systolic, diastolic, pulse FROM pressure_log WHERE user_id = ? ORDER BY measured_at DESC LIMIT 1');
    $pSt->execute([$uid]);
    $p = $pSt->fetch();
    if ($p) {
        if ($p['systolic'] > 140 || $p['diastolic'] > 90) {
            $riskScore += 20;
            $riskFactors[] = ['key' => 'pressure', 'label' => 'Давление', 'status' => 'attention', 'value' => $p['systolic'] . '/' . $p['diastolic'], 'desc' => 'Выше нормы'];
        } else {
            $riskFactors[] = ['key' => 'pressure', 'label' => 'Давление', 'status' => 'ok', 'value' => $p['systolic'] . '/' . $p['diastolic'], 'desc' => 'В норме'];
        }
    } else {
        $riskScore += 15;
        $riskFactors[] = ['key' => 'pressure', 'label' => 'Давление', 'status' => 'missing', 'value' => '—', 'desc' => 'Нет измерений'];
    }

    $wbSt2 = db()->prepare("SELECT ROUND(AVG(mood),1) as avg_mood, ROUND(AVG(energy),1) as avg_energy, ROUND(AVG(sleep_quality),1) as avg_sleep FROM wellbeing_log WHERE user_id = ? AND logged_at >= DATE_SUB(?, INTERVAL 7 DAY)");
    $wbSt2->execute([$uid, $today]);
    $wbAvg = $wbSt2->fetch();
    if ($wbAvg && $wbAvg['avg_mood'] !== null) {
        $avgWellbeing = ((float)$wbAvg['avg_mood'] + (float)$wbAvg['avg_energy'] + (float)$wbAvg['avg_sleep']) / 3;
        if ($avgWellbeing < 3) {
            $riskScore += 15;
            $riskFactors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'status' => 'attention', 'value' => number_format($avgWellbeing, 1) . '/5', 'desc' => 'Ниже нормы'];
        } else {
            $riskFactors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'status' => 'ok', 'value' => number_format($avgWellbeing, 1) . '/5', 'desc' => 'Стабильно'];
        }
    } else {
        $riskScore += 10;
        $riskFactors[] = ['key' => 'wellbeing', 'label' => 'Самочувствие', 'status' => 'missing', 'value' => '—', 'desc' => 'Нет данных'];
    }

    $wtSt = db()->prepare('SELECT log_date, weight_kg FROM daily_stats WHERE user_id = ? AND weight_kg IS NOT NULL ORDER BY log_date DESC LIMIT 2');
    $wtSt->execute([$uid]);
    $weights = $wtSt->fetchAll();
    if (count($weights) >= 1) {
        $lastWt = (float)$weights[0]['weight_kg'];
        if (count($weights) >= 2) {
            $prevWt = (float)$weights[1]['weight_kg'];
            $diff = abs($lastWt - $prevWt);
            if ($diff > 3) {
                $riskScore += 12;
                $riskFactors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'attention', 'value' => $lastWt . ' кг', 'desc' => 'Резкое изменение'];
            } else {
                $riskFactors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'ok', 'value' => $lastWt . ' кг', 'desc' => 'Стабильно'];
            }
        } else {
            $riskFactors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'ok', 'value' => $lastWt . ' кг', 'desc' => 'Первый замер'];
        }
    } else {
        $riskScore += 8;
        $riskFactors[] = ['key' => 'weight', 'label' => 'Вес', 'status' => 'missing', 'value' => '—', 'desc' => 'Нет данных'];
    }

    $actSt2 = db()->prepare("SELECT COUNT(DISTINCT date) as active_days FROM daily_missions WHERE user_id = ? AND date >= DATE_SUB(?, INTERVAL 7 DAY) AND is_done = 1");
    $actSt2->execute([$uid, $today]);
    $activeDays = (int)($actSt2->fetch()['active_days'] ?? 0);
    if ($activeDays < 3) {
        $riskScore += 18;
        $riskFactors[] = ['key' => 'activity', 'label' => 'Активность', 'status' => 'attention', 'value' => $activeDays . ' дн./нед.', 'desc' => 'Мало'];
    } else {
        $riskFactors[] = ['key' => 'activity', 'label' => 'Активность', 'status' => 'ok', 'value' => $activeDays . ' дн./нед.', 'desc' => 'Достаточно'];
    }

    $riskScore = min(100, $riskScore);
    $riskLevel = $riskScore < 30 ? 'low' : ($riskScore < 60 ? 'medium' : 'high');
    $riskLabel = ['low' => 'Низкий риск', 'medium' => 'Средний риск', 'high' => 'Высокий риск'][$riskLevel];

    // --- 10. Route details (route-specific summary) ---
    $routeDetails = getRouteDetails($uid, $route);

    // --- 11. Family index ---
    $famSt = db()->prepare('SELECT family_user_id FROM family_links WHERE patient_user_id = ? AND is_active = 1');
    $famSt->execute([$uid]);
    $famLinks = $famSt->fetchAll();
    $famTotalScore = 0;
    $famCount = 0;
    foreach ($famLinks as $link) {
        $fid = (int)$link['family_user_id'];
        $log = db()->prepare('SELECT COUNT(*) as cnt FROM data_processing_log WHERE user_id = ? AND action = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $log->execute([$fid, 'family_view']);
        $cnt = (int)($log->fetch()['cnt'] ?? 0);
        $famTotalScore += min(100, $cnt * 20 + 50);
        $famCount++;
    }
    $familyIndex = $famCount > 0 ? round($famTotalScore / $famCount) : 0;

    // --- 12. Story (recent 10) ---
    $storySt = db()->prepare('SELECT id, entry_type, title, description, icon, day_number, created_at FROM my_story WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
    $storySt->execute([$uid]);
    $story = $storySt->fetchAll();

    // --- 13. Micro-victory ---
    $microVictory = getMicroVictory($uid, $today);

    // --- 14. Next step ---
    $nextStep = getNextStep($uid, $level, $route ?? '');

    // --- 15. Share token ---
    $shareToken = substr(hash('sha256', 'rv_passport_' . $uid . '_' . ($u['created_at'] ?? '')), 0, 16);

    $levelMsUnlockedInLevel = $levelMsTotal > 0 ? $levelMsTotal - $milestonesLevelLocked : 0;

    jsonOut([
        'ok' => true,
        'user' => [
            'name' => $u['name'] ?? null,
            'email' => $u['email'] ?? null,
            'phone' => $u['phone'] ?? null,
            'height_cm' => $u['height_cm'] ? (float)$u['height_cm'] : null,
            'birth_year' => $u['birth_year'] ? (int)$u['birth_year'] : null,
            'gender' => $u['gender'] ?? null,
            'route' => $route,
            'route_name' => $routeNames[$route] ?? $route,
            'level' => $level,
            'level_name' => $levelNames[$level] ?? "Уровень $level",
            'day_number' => $dayNumber,
            'streak_days' => $streakDays,
            'stroke_date' => $strokeDate,
            'registered_at' => $u['created_at'] ?? null,
            'verified' => (bool)($u['verified'] ?? 0),
        ],
        'index' => $index ? [
            'total' => (int)$index['total'],
            'pressure' => (int)$index['pressure_score'],
            'activity' => (int)$index['activity_score'],
            'diary' => (int)$index['diary_score'],
            'mood' => (int)$index['mood_score'],
            'missions' => (int)$index['missions_score'],
            'bmi' => (int)$index['bmi_score'],
        ] : null,
        'index_history' => $indexHistory,
        'milestones' => [
            'unlocked' => $milestonesUnlocked,
            'total' => $msTotal,
            'pct' => round($milestonesUnlocked / $msTotal * 100),
            'next' => $nextMilestone,
            'level_progress' => [
                'unlocked' => $levelMsUnlockedInLevel,
                'total' => $levelMsTotal,
                'locked' => $milestonesLevelLocked,
            ],
        ],
        'metrics' => [
            'pressure' => $pressureToday,
            'wellbeing' => $wellbeingToday,
            'activity' => $activityToday,
            'missions' => ['done' => $missionsDone, 'total' => $missionsTotal, 'list' => $missions],
        ],
        'achievements' => $achievements,
        'life_map' => [
            'items' => $lifeMapItems,
            'checked' => $lifeMapChecked,
            'total' => $lifeMapTotal,
        ],
        'goals' => $goals,
        'risk_map' => [
            'score' => $riskScore,
            'level' => $riskLevel,
            'label' => $riskLabel,
            'factors' => $riskFactors,
        ],
        'route_details' => $routeDetails,
        'family_index' => [
            'score' => $familyIndex,
            'members' => $famCount,
        ],
        'story' => $story,
        'micro_victory' => $microVictory,
        'next_step' => $nextStep,
        'share_token' => $shareToken,
    ]);
}

function getRouteDetails(int $uid, ?string $route): array {
    $missionCount = db()->prepare("SELECT COUNT(*) as cnt FROM daily_missions WHERE user_id = ? AND is_done = 1");
    $missionCount->execute([$uid]);
    $done = (int)$missionCount->fetch()['cnt'];

    $pressureCount = db()->prepare('SELECT COUNT(*) as cnt FROM pressure_log WHERE user_id = ?');
    $pressureCount->execute([$uid]);
    $pc = (int)$pressureCount->fetch()['cnt'];

    $diaryCount = db()->prepare('SELECT COUNT(*) as cnt FROM wellbeing_log WHERE user_id = ?');
    $diaryCount->execute([$uid]);
    $dc = (int)$diaryCount->fetch()['cnt'];

    $desc = [
        'A_light' => 'Лёгкий маршрут: контроль давления, самочувствие, прогулки',
        'B_motor' => 'Моторный маршрут: восстановление двигательных функций',
        'C_speech' => 'Речевой маршрут: восстановление речи и коммуникации',
        'D_cognitive' => 'Когнитивный маршрут: память, внимание, планирование',
        'E_complex' => 'Комплексный маршрут: сочетание всех направлений',
    ];

    return [
        'code' => $route,
        'description' => $desc[$route] ?? 'Индивидуальный маршрут восстановления',
        'missions_done' => $done,
        'pressure_measurements' => $pc,
        'diary_entries' => $dc,
    ];
}

function doNotifications(): void {
    global $uid;
    $notifs = db()->prepare('SELECT id, type, title, body, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
    $notifs->execute([$uid]);
    jsonOut(['ok' => true, 'notifications' => $notifs->fetchAll()]);
}

function doNotifRead(): void {
    global $uid;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(['ok' => false, 'error' => 'POST only'], 405);
    if (!verifyCsrf()) jsonOut(['ok' => false, 'error' => 'CSRF token validation failed'], 403);
    $input = getRequestInput();
    if (!$input) $input = $_POST;
    $notifId = (int)($input['id'] ?? 0);
    if ($notifId) {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$notifId, $uid]);
    } else {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
    }
    jsonOut(['ok' => true]);
}

// ========== HELPER FUNCTIONS ==========

function getMissionsToday(int $uid, string $today): array {
    $stmt = db()->prepare('SELECT id, mission_type, title, why_text, is_done, done_at FROM daily_missions WHERE user_id = ? AND date = ? ORDER BY id');
    $stmt->execute([$uid, $today]);
    $missions = $stmt->fetchAll();
    if (empty($missions)) {
        generateMissions($uid, $today);
        $stmt->execute([$uid, $today]);
        $missions = $stmt->fetchAll();
    }
    return $missions;
}

function generateMissions(int $uid, string $date): void {
    $uStmt = db()->prepare('SELECT route, current_level FROM users WHERE id = ?');
    $uStmt->execute([$uid]);
    $u = $uStmt->fetch();
    if (!$u) return;

    $route = $u['route'];
    $level = (int)$u['current_level'];

    $missionSets = [
        'A_light' => [
            ['pressure', 'Измерить давление', 'Контроль давления — ключевой фактор профилактики повторного инсульта'],
            ['wellbeing', 'Отметить самочувствие', 'Вы и врач увидите реальный прогресс, а не догадки'],
            ['activity', 'Прогулка 15 мин', 'Даже 10 минут ходьбы связаны с улучшением кровообращения'],
            ['meds', 'Приём лекарств', 'Регулярный приём препаратов — один из ключевых факторов профилактики'],
            ['water', 'Выпить стакан воды', 'Достаток воды — важный фактор поддержания нормальной вязкости крови'],
        ],
        'B_motor' => [
            ['pressure', 'Измерить давление', 'Контроль давления — ключевой фактор профилактики повторного инсульта'],
            ['wellbeing', 'Отметить самочувствие', 'Вы и врач увидите реальный прогресс, а не догадки'],
            ['exercises', 'Упражнения 15 мин', 'Регулярная активность связана с улучшением кровообращения и поддержанием функций'],
            ['walk', 'Прогулка 10 мин', 'Даже 10 минут ходьбы связаны с улучшением кровообращения'],
            ['meds', 'Приём лекарств', 'Регулярный приём препаратов — один из ключевых факторов профилактики'],
        ],
        'C_speech' => [
            ['pressure', 'Измерить давление', 'Контроль давления — ключевой фактор профилактики повторного инсульта'],
            ['wellbeing', 'Отметить самочувствие', 'Вы и врач увидите реальный прогресс, а не догадки'],
            ['speech', 'Речевое упражнение 10 мин', 'Регулярная практика связана с улучшением речевых функций'],
            ['reading', 'Чтение вслух 5 мин', 'Чтение вслух связано с активацией речевых зон мозга'],
            ['meds', 'Приём лекарств', 'Регулярный приём препаратов — один из ключевых факторов профилактики'],
        ],
        'D_cognitive' => [
            ['pressure', 'Измерить давление', 'Контроль давления — ключевой фактор профилактики повторного инсульта'],
            ['wellbeing', 'Отметить самочувствие', 'Вы и врач увидите реальный прогресс, а не догадки'],
            ['cognitive', 'Когнитивное упражнение 10 мин', 'Регулярная тренировка связана с поддержанием когнитивных функций'],
            ['planning', 'Спланировать завтрашний день', 'Планирование связано с активацией исполнительных функций'],
            ['meds', 'Приём лекарств', 'Регулярный приём препаратов — один из ключевых факторов профилактики'],
        ],
        'E_complex' => [
            ['pressure', 'Измерить давление', 'Контроль давления — ключевой фактор профилактики повторного инсульта'],
            ['wellbeing', 'Отметить самочувствие', 'Вы и врач увидите реальный прогресс, а не догадки'],
            ['exercises', 'Упражнения 15 мин', 'Регулярная активность связана с улучшением кровообращения и поддержанием функций'],
            ['speech_cog', 'Упражнение (речь/память) 10 мин', 'Регулярная практика связана с улучшением функций'],
            ['meds', 'Приём лекарств', 'Регулярный приём препаратов — один из ключевых факторов профилактики'],
        ],
    ];

    $set = $missionSets[$route] ?? $missionSets['B_motor'];

    $ins = db()->prepare('INSERT IGNORE INTO daily_missions (user_id, date, mission_type, title, why_text) VALUES (?, ?, ?, ?, ?)');
    foreach ($set as $m) {
        $ins->execute([$uid, $date, $m[0], $m[1], $m[2]]);
    }
}

function getIndexToday(int $uid, string $today): ?array {
    $stmt = db()->prepare('SELECT total, pressure_score, activity_score, diary_score, mood_score, missions_score, bmi_score FROM recovery_index WHERE user_id = ? AND date = ?');
    $stmt->execute([$uid, $today]);
    $row = $stmt->fetch();
    if (!$row || ($row['bmi_score'] === null || (int)$row['bmi_score'] === 0) && $GLOBALS['user']['height_cm'] > 0) {
        recalcIndex($uid, $today);
        $stmt->execute([$uid, $today]);
        $row = $stmt->fetch();
    }
    return $row ?: null;
}

function recalcIndex(int $uid, string $date): void {
    $pressureScore = calcPressureScore($uid, $date);
    $activityScore = calcActivityScore($uid, $date);
    $diaryScore = calcDiaryScore($uid, $date);
    $moodScore = calcMoodScore($uid, $date);
    $missionsScore = calcMissionsScore($uid, $date);
    $bmiScore = calcBmiScore($uid, $date, $GLOBALS['user']['height_cm'] ? (float)$GLOBALS['user']['height_cm'] : null);

    $total = (int)round(
        $pressureScore * 0.25 +
        $activityScore * 0.20 +
        $diaryScore * 0.15 +
        $moodScore * 0.10 +
        $missionsScore * 0.15 +
        $bmiScore * 0.15
    );
    if ($total > 100) $total = 100;
    if ($total < 0) $total = 0;

    db()->prepare('INSERT INTO recovery_index (user_id, date, total, pressure_score, activity_score, diary_score, mood_score, missions_score, bmi_score) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE total=VALUES(total), pressure_score=VALUES(pressure_score), activity_score=VALUES(activity_score), diary_score=VALUES(diary_score), mood_score=VALUES(mood_score), missions_score=VALUES(missions_score), bmi_score=VALUES(bmi_score)')
        ->execute([$uid, $date, $total, $pressureScore, $activityScore, $diaryScore, $moodScore, $missionsScore, $bmiScore]);
}

function calcPressureScore(int $uid, string $date): float {
    $stmt = db()->prepare('SELECT systolic, diastolic FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? ORDER BY measured_at DESC LIMIT 3');
    $stmt->execute([$uid, $date]);
    $rows = $stmt->fetchAll();
    if (empty($rows)) return 30;
    $score = 0;
    foreach ($rows as $r) {
        $s = (int)$r['systolic'];
        $d = (int)$r['diastolic'];
        if ($s >= 90 && $s <= 140 && $d >= 60 && $d <= 90) $score += 100;
        elseif ($s >= 80 && $s <= 160 && $d >= 50 && $d <= 100) $score += 60;
        else $score += 30;
    }
    return $score / count($rows);
}

function calcActivityScore(int $uid, string $date): float {
    $stmt = db()->prepare("SELECT COUNT(*) as cnt FROM daily_missions WHERE user_id = ? AND date = ? AND mission_type IN ('walk','exercises','activity','speech','reading','cognitive','planning','speech_cog') AND is_done = 1");
    $stmt->execute([$uid, $date]);
    $done = (int)$stmt->fetch()['cnt'];
    $total = db()->prepare("SELECT COUNT(*) as cnt FROM daily_missions WHERE user_id = ? AND date = ? AND mission_type IN ('walk','exercises','activity','speech','reading','cognitive','planning','speech_cog')");
    $total->execute([$uid, $date]);
    $all = (int)$total->fetch()['cnt'];
    if ($all === 0) return 50;
    return ($done / $all) * 100;
}

function calcDiaryScore(int $uid, string $date): float {
    $hasPressure = db()->prepare('SELECT 1 FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? LIMIT 1');
    $hasPressure->execute([$uid, $date]);
    $hasWellbeing = db()->prepare('SELECT 1 FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) = ? LIMIT 1');
    $hasWellbeing->execute([$uid, $date]);
    $score = 0;
    if ($hasPressure->fetch()) $score += 50;
    if ($hasWellbeing->fetch()) $score += 50;
    return $score;
}

function calcMoodScore(int $uid, string $date): float {
    $stmt = db()->prepare('SELECT mood FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) = ? ORDER BY logged_at DESC LIMIT 1');
    $stmt->execute([$uid, $date]);
    $row = $stmt->fetch();
    if (!$row) return 50;
    return ((int)$row['mood'] / 5) * 100;
}

function calcMissionsScore(int $uid, string $date): float {
    $stmt = db()->prepare('SELECT COUNT(*) as total, SUM(is_done) as done FROM daily_missions WHERE user_id = ? AND date = ?');
    $stmt->execute([$uid, $date]);
    $row = $stmt->fetch();
    $total = (int)$row['total'];
    $done = (int)$row['done'];
    if ($total === 0) return 50;
    return ($done / $total) * 100;
}

function calcBmiScore(int $uid, string $date, ?float $heightCm): float {
    if ($heightCm === null || $heightCm <= 0) return 50;
    $stmt = db()->prepare('SELECT weight_kg FROM daily_stats WHERE user_id = ? AND log_date = ? AND weight_kg IS NOT NULL ORDER BY log_date DESC LIMIT 1');
    $stmt->execute([$uid, $date]);
    $row = $stmt->fetch();
    if (!$row || !$row['weight_kg']) return 50;
    $weight = (float)$row['weight_kg'];
    $bmi = $weight / (($heightCm / 100) ** 2);
    if ($bmi >= 18.5 && $bmi < 25) return 100;
    if ($bmi >= 17 && $bmi < 18.5) return 60;
    if ($bmi >= 25 && $bmi < 30) return 60;
    if ($bmi >= 16 && $bmi < 17) return 30;
    if ($bmi >= 30 && $bmi < 35) return 30;
    return 10;
}

function getMicroVictory(int $uid, string $today): ?array {
    $stmt = db()->prepare('SELECT text, icon FROM micro_victories WHERE user_id = ? AND date = ?');
    $stmt->execute([$uid, $today]);
    $row = $stmt->fetch();
    if ($row) return $row;

    $text = generateMicroVictoryText($uid, $today);
    if ($text) {
        db()->prepare('INSERT INTO micro_victories (user_id, date, text, icon) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE text=VALUES(text), icon=VALUES(icon)')
            ->execute([$uid, $today, $text, '☀️']);
        return ['text' => $text, 'icon' => '☀️'];
    }
    return null;
}

function generateMicroVictoryText(int $uid, string $today): ?string {
    $yesterday = date('Y-m-d', strtotime('-1 day', strtotime($today)));

    $prevPressure = db()->prepare('SELECT AVG(systolic) as avg_sys FROM pressure_log WHERE user_id = ? AND DATE(measured_at) BETWEEN DATE_SUB(?, INTERVAL 7 DAY) AND ?');
    $prevPressure->execute([$uid, $today, $yesterday]);
    $prevRow = $prevPressure->fetch();

    $todayPressure = db()->prepare('SELECT AVG(systolic) as avg_sys FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ?');
    $todayPressure->execute([$uid, $today]);
    $todayRow = $todayPressure->fetch();

    if ($prevRow && $todayRow && $prevRow['avg_sys'] && $todayRow['avg_sys']) {
        $diff = (float)$prevRow['avg_sys'] - (float)$todayRow['avg_sys'];
        if ($diff > 5) return 'Давление лучше, чем неделю назад. Вы контролируете ситуацию.';
        if ($diff < -5) return 'Давление выше обычного. Сегодня важно отдохнуть и измерить ещё раз.';
    }

    $missions = db()->prepare('SELECT COUNT(*) as total, SUM(is_done) as done FROM daily_missions WHERE user_id = ? AND date = ?');
    $missions->execute([$uid, $yesterday]);
    $m = $missions->fetch();
    if ($m && (int)$m['done'] === (int)$m['total'] && (int)$m['total'] > 0) {
        return 'Вчера вы выполнили все задания. Так держать!';
    }

    $streak = db()->prepare('SELECT streak_days FROM users WHERE id = ?');
    $streak->execute([$uid]);
    $s = $streak->fetch();
    if ($s && (int)$s['streak_days'] >= 7) {
        return 'Вы не пропускаете уже ' . (int)$s['streak_days'] . ' дней. Это сила привычки.';
    }

    return 'Каждый день — шаг вперёд. Даже маленький.';
}

function getNextStep(int $uid, int $level, string $route): array {
    $missionsLeft = db()->prepare("SELECT COUNT(*) as cnt FROM daily_missions WHERE user_id = ? AND date = CURDATE() AND is_done = 0");
    $missionsLeft->execute([$uid]);
    $mLeft = (int)$missionsLeft->fetch()['cnt'];

    if ($mLeft > 0) {
        return [
            'type' => 'missions',
            'text' => "Осталось выполнить $mLeft " . pluralRu($mLeft, 'задание', 'задания', 'заданий'),
            'priority' => 1,
        ];
    }

    $uncheckedLifeMap = db()->prepare('SELECT COUNT(*) as cnt FROM life_map WHERE user_id = ? AND is_checked = 0');
    $uncheckedLifeMap->execute([$uid]);
    $lifeLeft = (int)$uncheckedLifeMap->fetch()['cnt'];

    if ($lifeLeft > 0) {
        return [
            'type' => 'life_map',
            'text' => "Пунктов карты жизни: $lifeLeft ещё не достигнуто",
            'priority' => 2,
        ];
    }

    $levelNames = [1 => 'Первые шаги', 2 => 'Стабильность', 3 => 'Возвращение активности', 4 => 'Независимость', 5 => 'Новый маршрут'];
    if ($level < 5) {
        $next = $level + 1;
        return [
            'type' => 'level_up',
            'text' => 'До уровня «' . $levelNames[$next] . '» — продолжайте в том же духе',
            'priority' => 3,
        ];
    }

    return [
        'type' => 'complete',
        'text' => 'Вы прошли все уровни! Вы — пример силы воли.',
        'priority' => 0,
    ];
}

function getWeeklyCurrent(int $uid): ?array {
    $weekStart = date('Y-m-d', strtotime('monday this week'));
    $stmt = db()->prepare('SELECT * FROM weekly_plans WHERE user_id = ? AND week_start = ? ORDER BY week_number DESC LIMIT 1');
    $stmt->execute([$uid, $weekStart]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function updateWeeklyActuals(int $uid, string $date): void {
    $weekStart = date('Y-m-d', strtotime('monday this week'));

    $weekMissions = db()->prepare("SELECT COUNT(*) as total, SUM(is_done) as done FROM daily_missions WHERE user_id = ? AND date >= ? AND date <= ?");
    $weekMissions->execute([$uid, $weekStart, $date]);
    $wm = $weekMissions->fetch();

    $pressureDays = db()->prepare('SELECT COUNT(DISTINCT DATE(measured_at)) as days FROM pressure_log WHERE user_id = ? AND DATE(measured_at) BETWEEN ? AND ?');
    $pressureDays->execute([$uid, $weekStart, $date]);
    $pDays = (int)$pressureDays->fetch()['days'];

    $diaryDays = db()->prepare('SELECT COUNT(DISTINCT DATE(logged_at)) as days FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) BETWEEN ? AND ?');
    $diaryDays->execute([$uid, $weekStart, $date]);
    $dDays = (int)$diaryDays->fetch()['days'];

    $activityDone = db()->prepare("SELECT COUNT(DISTINCT date) as days FROM daily_missions WHERE user_id = ? AND date >= ? AND date <= ? AND mission_type IN ('walk','exercises','activity') AND is_done = 1");
    $activityDone->execute([$uid, $weekStart, $date]);
    $aDays = (int)$activityDone->fetch()['days'];

    $walkDone = $aDays;

    $wp = getWeeklyCurrent($uid);
    if (!$wp) return;

    $tWalks = (int)$wp['target_walks'] ?: 5;
    $tPressure = (int)$wp['target_pressure'] ?: 7;
    $tExercises = (int)$wp['target_exercises'] ?: 3;
    $tDiary = (int)$wp['target_diary'] ?: 7;

    $completed = 0;
    $total = 0;
    if ($tWalks) { $total++; if ($walkDone >= $tWalks) $completed++; }
    if ($tPressure) { $total++; if ($pDays >= $tPressure) $completed++; }
    if ($tExercises) { $total++; if ($aDays >= $tExercises) $completed++; }
    if ($tDiary) { $total++; if ($dDays >= $tDiary) $completed++; }

    $pct = $total > 0 ? (int)round(($completed / $total) * 100) : 0;

    db()->prepare('UPDATE weekly_plans SET actual_walks = ?, actual_pressure = ?, actual_exercises = ?, actual_diary = ?, completion_pct = ? WHERE id = ?')
        ->execute([$walkDone, $pDays, $aDays, $dDays, $pct, (int)$wp['id']]);
}

function recalcStreak(int $uid): void {
    $stmt = db()->prepare("SELECT DISTINCT date FROM daily_missions WHERE user_id = ? AND is_done = 1 ORDER BY date DESC LIMIT 365");
    $stmt->execute([$uid]);
    $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($dates)) {
        db()->prepare('UPDATE users SET streak_days = 0 WHERE id = ?')->execute([$uid]);
        return;
    }

    $streak = 0;
    $expected = date('Y-m-d');

    foreach ($dates as $d) {
        if ($d === $expected) {
            $streak++;
            $expected = date('Y-m-d', strtotime('-1 day', strtotime($expected)));
        } elseif ($d === date('Y-m-d', strtotime('-1 day', strtotime($expected)))) {
            $expected = $d;
            $streak++;
            $expected = date('Y-m-d', strtotime('-1 day', strtotime($expected)));
        } else {
            break;
        }
    }

    db()->prepare('UPDATE users SET streak_days = ? WHERE id = ?')->execute([$streak, $uid]);
}

function autoCompleteMission(int $uid, string $date, string $type): void {
    $stmt = db()->prepare('SELECT id FROM daily_missions WHERE user_id = ? AND date = ? AND mission_type = ? AND is_done = 0 LIMIT 1');
    $stmt->execute([$uid, $date, $type]);
    $row = $stmt->fetch();
    if ($row) {
        db()->prepare('UPDATE daily_missions SET is_done = 1, done_at = NOW() WHERE id = ?')->execute([(int)$row['id']]);
    }
}

function getRiskFlag(int $uid): array {
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    $hasPressure = db()->prepare('SELECT 1 FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? LIMIT 1');
    $hasPressure->execute([$uid, $today]);
    $hasYesterday = db()->prepare('SELECT 1 FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? LIMIT 1');
    $hasYesterday->execute([$uid, $yesterday]);

    if ($hasPressure->fetch()) {
        return ['status' => 'ok', 'text' => 'Риск повторного инсульта: под контролем'];
    }

    $streak = db()->prepare('SELECT streak_days FROM users WHERE id = ?');
    $streak->execute([$uid]);
    $s = (int)$streak->fetch()['streak_days'];

    if ($s >= 3) {
        return ['status' => 'warning', 'text' => 'Сегодня ещё нет замера давления. Не забудьте!'];
    }

    return ['status' => 'attention', 'text' => 'Регулярный контроль давления — ключевой фактор профилактики'];
}

function addAutoStory(int $uid, string $type, string $title, string $icon): void {
    $day = db()->prepare('SELECT day_number FROM users WHERE id = ?');
    $day->execute([$uid]);
    $d = (int)$day->fetch()['day_number'];
    db()->prepare('INSERT INTO my_story (user_id, entry_type, title, icon, day_number) VALUES (?, ?, ?, ?, ?)')
        ->execute([$uid, $type, $title, $icon, $d]);
}

function ensureMissionDay(int $uid, string $date): void {
}

function pluralRu(int $n, string $one, string $few, string $many): string {
    $mod10 = $n % 10;
    $mod100 = $n % 100;
    if ($mod100 >= 11 && $mod100 <= 19) return $many;
    if ($mod10 === 1) return $one;
    if ($mod10 >= 2 && $mod10 <= 4) return $few;
    return $many;
}
