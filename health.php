<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
require_once __DIR__ . '/lib.php';
rvSessionStart();
header('Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate, max-age=0, s-maxage=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Accel-Expires: 0');
cspHeader(true);
$nonce = cspNonce();

$userId = 0;
$pendingRvt = $_SESSION['pending_rvt'] ?? '';
if ($pendingRvt && strlen($pendingRvt) >= 16) {
    try {
        $pendingUid = (int)($_SESSION['pending_rvt_uid'] ?? 0);
        $pendingIp = $_SESSION['pending_rvt_ip'] ?? '';
        $pendingUa = $_SESSION['pending_rvt_ua'] ?? '';
        if ($pendingUid && $pendingIp === ($_SERVER['REMOTE_ADDR'] ?? '') && $pendingUa === ($_SERVER['HTTP_USER_AGENT'] ?? '') && consumeLoginToken($pendingUid, $pendingRvt)) {
            $userId = $pendingUid;
            setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
            setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']); // без domain — сброс cookie без домена
            $_SESSION = [];
            session_regenerate_id(true);
            issueAuthToken($userId);
            $_SESSION['uid'] = $userId;
        }
    } catch (Throwable $e) {
        error_log('rvt login failed: ' . $e->getMessage());
    }
    unset($_SESSION['pending_rvt']);
}
if (!$userId) { $tokenUid = verifyAuthToken(); if ($tokenUid) { $userId = $tokenUid; $_SESSION['uid'] = $userId; } }
if (!$userId) { $uid = $_SESSION['uid'] ?? 0; if ($uid) { $s = db()->prepare('SELECT id FROM users WHERE id = ? AND active = 1'); $s->execute([$uid]); $user = $s->fetch() ?: []; } $userId = ($user['id'] ?? 0) ?: 0; }

$user = [];
if ($userId) {
    $s = db()->prepare('SELECT id, name, email, phone, role, mode, verified, badges, ref_code, height_cm, created_at, totp_enabled, birth_year, gender FROM users WHERE id = ? AND active = 1');
    $s->execute([$userId]);
    $user = $s->fetch() ?: [];
    if ($user) { auditLog('read', $userId, 'users', $userId, 'self', 'consent', ['scope' => 'cabinet_healthy']); }
}
if (!$user) {
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    header('Location: /login.html?r=' . urlencode($_SERVER['REQUEST_URI'] ?? '/health.php'));
    exit;
}
if (!in_array($user['mode'] ?? '', ['healthy', 'both'])) {
    header('Location: /me.php');
    exit;
}

$csrf = generateStatelessCsrf()['token'];
$welcome = ($user['created_at'] ?? '') > date('Y-m-d H:i:s', strtotime('-7 days')) ? 'true' : 'false';
$subDaysLeft = 0;
$subSt = db()->prepare('SELECT expires_at FROM subscriptions WHERE user_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1');
$subSt->execute([$userId]);
$subRow = $subSt->fetch();
if ($subRow && $subRow['expires_at']) {
    $subDaysLeft = max(0, (int)floor((strtotime($subRow['expires_at']) - time()) / 86400));
}
$heightCm = intval($user['height_cm'] ?? 0);
$bmi = 0;
if ($heightCm > 0) {
    $w = 0;
    $s = db()->prepare('SELECT weight_kg FROM daily_stats WHERE user_id = ? AND weight_kg > 0 ORDER BY created_at DESC LIMIT 1');
    $s->execute([$userId]);
    $w = $s->fetchColumn();
    if (!$w) {
        $hw = db()->prepare("SELECT value FROM health_habits WHERE user_id = ? AND habit_key = 'weight' ORDER BY recorded_at DESC LIMIT 1");
        $hw->execute([$userId]);
        $w = $hw->fetchColumn();
    }
    if ($w) { $bmi = round($w / (($heightCm / 100) * ($heightCm / 100)), 1); }
}

$action = $_POST['action'] ?? '';
if ($action && $userId) {
    header('Content-Type: application/json; charset=utf-8');
    if ($action === 'meds-json') {
        $s = db()->prepare('SELECT m.*, IF(ml.id IS NOT NULL, 1, 0) AS taken FROM medications m LEFT JOIN medication_log ml ON ml.medication_id = m.id AND ml.user_id = m.user_id AND DATE(ml.taken_at) = CURDATE() WHERE m.user_id = ? ORDER BY m.created_at');
        $s->execute([$userId]);
        echo json_encode(['ok' => true, 'medications' => $s->fetchAll()]);
        exit;
    }

    if ($action === 'med-add') {
        $name = trim($_POST['name'] ?? '');
        $dose = trim($_POST['dose'] ?? '');
        $freq = trim($_POST['frequency'] ?? '');
        if (!$name) { echo json_encode(['ok' => false, 'error' => 'Name required']); exit; }
        $s = db()->prepare('INSERT INTO medications (user_id, name, dose, frequency) VALUES (?, ?, ?, ?)');
        $s->execute([$userId, $name, $dose, $freq]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'med-take') {
        $medId = intval($_POST['medication_id'] ?? 0);
        if (!$medId) { echo json_encode(['ok' => false, 'error' => 'Invalid id']); exit; }
        $ck = db()->prepare('SELECT id FROM medication_log WHERE medication_id = ? AND user_id = ? AND DATE(taken_at) = CURDATE()');
        $ck->execute([$medId, $userId]);
        if ($ck->fetch()) {
            db()->prepare('DELETE FROM medication_log WHERE medication_id = ? AND user_id = ? AND DATE(taken_at) = CURDATE()')->execute([$medId, $userId]);
        } else {
            db()->prepare('INSERT INTO medication_log (medication_id, user_id) VALUES (?, ?)')->execute([$medId, $userId]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'get-habits') {
        $s = db()->prepare('SELECT habit_key, value, recorded_at FROM health_habits WHERE user_id = ? ORDER BY recorded_at DESC');
        $s->execute([$userId]);
        $rows = $s->fetchAll();
        $habits = []; $weight = '';
        foreach ($rows as $r) {
            if ($r['habit_key'] === 'weight') { $weight = $r['value']; }
            $habits[$r['habit_key']] = $r['value'];
        }
        echo json_encode(['ok' => true, 'habits' => $habits, 'weight' => $weight]);
        exit;
    }

    if ($action === 'save-habit') {
        $key = trim($_POST['habit_key'] ?? '');
        $value = trim($_POST['value'] ?? '');
        if (!$key) { echo json_encode(['ok' => false, 'error' => 'Key required']); exit; }
        $s = db()->prepare('INSERT INTO health_habits (user_id, habit_key, value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), recorded_at = NOW()');
        $s->execute([$userId, $key, $value]);
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'save-profile') {
        $field = trim($_POST['field'] ?? '');
        $value = trim($_POST['value'] ?? '');
        $allowed = ['height' => 'height_cm', 'weight' => null, 'birth' => 'birth_year'];
        if (!array_key_exists($field, $allowed)) { echo json_encode(['ok' => false, 'error' => 'Invalid field']); exit; }
        if ($field === 'weight') {
            $s = db()->prepare('INSERT INTO health_habits (user_id, habit_key, value) VALUES (?, "weight", ?) ON DUPLICATE KEY UPDATE value = VALUES(value), recorded_at = NOW()');
            $s->execute([$userId, $value]);
        } else {
            $col = $allowed[$field];
            $s = db()->prepare("UPDATE users SET $col = ? WHERE id = ?");
            $s->execute([$value, $userId]);
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    if ($action === 'save-exam') {
        $key = trim($_POST['exam_key'] ?? '');
        $value = trim($_POST['value'] ?? '');
        if (!$key) { echo json_encode(['ok' => false, 'error' => 'Key required']); exit; }
        $s = db()->prepare('INSERT INTO health_habits (user_id, habit_key, value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value), recorded_at = NOW()');
        $s->execute([$userId, 'exam_' . $key, $value]);
        echo json_encode(['ok' => true]);
        exit;
    }

    echo json_encode(['ok' => false, 'error' => 'Unknown action']);
    exit;
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
<meta name="theme-color" content="#f5f7fa">
<title>Protect — Путь сохранения здоровья</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<style nonce="<?=$nonce?>">
:root{--protect:#2e7d5e;--protect-light:#3a9d78;--protect-dark:#1e5a42;--bg:#f5f7fa;--card:#fff;--border:#e8ecf0;--text:#1a2332;--muted:#7a8a9e;--rose:#c0392b;--good:#27ae60;--warn:#e67e22;--font:'Inter',system-ui,-apple-system,sans-serif}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:var(--font);background:var(--bg);color:var(--text);line-height:1.5;font-size:15px;-webkit-font-smoothing:antialiased;min-height:100vh}
a{color:var(--protect);text-decoration:none}
input,textarea,button,select{font-family:inherit;font-size:inherit}

.ob-welcome{position:fixed;inset:0;background:rgba(46,125,94,.97);z-index:9999;display:flex;align-items:center;justify-content:center;padding:24px;backdrop-filter:blur(4px)}
.ob-welcome-card{background:var(--card);border-radius:20px;padding:32px 28px;max-width:400px;width:100%;text-align:center;box-shadow:0 24px 80px rgba(0,0,0,.25)}
.ob-welcome-icon{font-size:3.5rem;margin-bottom:10px}
.ob-welcome-title{font-size:1.3rem;font-weight:700;color:var(--protect-dark);margin-bottom:6px}
.ob-welcome-sub{font-size:.85rem;color:var(--muted);line-height:1.5;margin-bottom:20px}
.ob-welcome-btn{background:var(--protect);color:#fff;border:none;padding:12px 28px;border-radius:10px;font-size:.9rem;font-weight:600;cursor:pointer;transition:background .2s}
.ob-welcome-btn:hover{background:var(--protect-light)}

.cab-wrap{display:flex;gap:0;max-width:1200px;margin:0 auto;min-height:100vh}
.cab-left{width:240px;flex-shrink:0;background:var(--card);border-right:1px solid var(--border);padding:20px 0;position:sticky;top:0;height:100vh;overflow-y:auto}
.cab-user{padding:0 20px 16px;border-bottom:1px solid var(--border);margin-bottom:8px}
.cab-user-brand{font-size:.7rem;font-weight:700;color:var(--protect);letter-spacing:.05em;text-transform:uppercase;margin-bottom:2px}
.cab-user-name{font-size:1rem;font-weight:700;color:var(--text)}
.cab-user-sub{font-size:.68rem;color:var(--muted);margin-top:2px}
.cab-menu{padding:4px 8px}
.cab-menu-i{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;cursor:pointer;font-size:.78rem;color:var(--text);transition:all .15s;margin-bottom:1px}
.cab-menu-i:hover{background:rgba(46,125,94,.06)}
.cab-menu-i.on{background:rgba(46,125,94,.1);color:var(--protect);font-weight:600}
.cab-menu-i .mi{font-size:1rem;width:20px;text-align:center;flex-shrink:0}
.cab-menu-sep{height:1px;background:var(--border);margin:6px 12px}
.cab-foot{display:flex;flex-direction:column;padding:8px 12px;margin-top:4px}
.cab-foot a,.cab-foot form{display:flex;align-items:center;gap:8px;padding:10px 0;font-size:.78rem;color:var(--muted);cursor:pointer;font-weight:600;text-decoration:none;border:none;background:none;font-family:inherit}
.cab-foot a:hover,.cab-foot form:hover{color:var(--text)}

.cab-right{flex:1;padding:24px 28px 80px;min-width:0}
.cab-section{display:none}
.cab-section.on{display:block}

.section-lbl{font-size:.85rem;font-weight:700;color:var(--text);margin-bottom:12px;padding-top:8px}
.health-big{text-align:center;padding:20px;border-radius:14px;background:linear-gradient(135deg,rgba(46,125,94,.08),rgba(46,125,94,.02));border:1px solid rgba(46,125,94,.12);margin-bottom:14px}
.health-big-val{font-size:2.8rem;font-weight:800;color:var(--protect);line-height:1}
.health-big-lbl{font-size:.72rem;color:var(--muted);font-weight:600;margin-bottom:8px}
.health-big-bar{height:6px;background:rgba(46,125,94,.12);border-radius:4px;overflow:hidden}
.health-big-fill{height:100%;background:linear-gradient(90deg,var(--protect-light),var(--protect));border-radius:4px;transition:width .5s}

.habit-card{display:flex;align-items:center;gap:12px;padding:10px 12px;margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border);cursor:pointer;transition:all .15s}
.habit-card:hover{border-color:var(--protect)}
.habit-card.done{opacity:.6;background:rgba(46,125,94,.04)}
.habit-ic{font-size:1.1rem;width:28px;text-align:center;flex-shrink:0}
.habit-info{flex:1;min-width:0}
.habit-title{font-size:.78rem;font-weight:600}.habit-title.done{text-decoration:line-through}
.habit-val{font-size:.7rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.habit-chk{width:22px;height:22px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:.65rem;color:#fff;flex-shrink:0}
.habit-card.done .habit-chk{background:var(--good);border-color:var(--good)}

.form-section{padding:14px;margin-bottom:12px;border-radius:10px;background:var(--card);border:1px solid var(--border)}
.form-ttl{font-size:.78rem;font-weight:700;margin-bottom:8px;color:var(--text)}
.form-inline{display:flex;gap:8px;align-items:flex-end}
.form-fld{display:flex;flex-direction:column;gap:2px}
.form-lbl{font-size:.65rem;color:var(--muted);font-weight:600;text-transform:uppercase}
.form-input{padding:8px 10px;border:1px solid var(--border);border-radius:6px;background:var(--bg);color:var(--text);font-size:.8rem;outline:none;transition:border-color .15s}
.form-input:focus{border-color:var(--protect)}
.add-btn{padding:8px 16px;border:none;border-radius:6px;color:#fff;font-weight:600;font-size:.75rem;cursor:pointer;transition:background .15s;white-space:nowrap}
.add-btn:hover{filter:brightness(1.1)}
.add-input{padding:9px 12px;border:1px solid var(--border);border-radius:6px;background:var(--card);color:var(--text);font-size:.78rem;outline:none;transition:border-color .15s}
.add-input:focus{border-color:var(--protect)}

.mood-row{display:flex;align-items:center;gap:8px;margin-bottom:8px}
.mood-row span{font-size:.7rem;color:var(--muted);min-width:80px;font-weight:600}
.mood-btns{display:flex;gap:4px}
.mood-btn{width:36px;height:36px;border-radius:50%;border:2px solid var(--border);background:var(--card);cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;transition:all .15s;padding:0}
.mood-btn:hover{border-color:var(--protect)}
.mood-btn.on{border-color:var(--protect);background:rgba(46,125,94,.1);transform:scale(1.15)}

.saved-entries{margin-bottom:8px}
.saved-entry{padding:6px 0;font-size:.75rem;color:var(--text);border-bottom:1px solid var(--border)}
.saved-entry:last-child{border-bottom:none}
.saved-time{font-size:.65rem;color:var(--muted);margin-right:6px}

.avg-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px}
.avg-item{text-align:center;padding:12px 8px;border-radius:10px;background:var(--card);border:1px solid var(--border)}
.av-val{font-size:1.2rem;font-weight:700;color:var(--protect)}
.av-lbl{font-size:.65rem;color:var(--muted);margin-top:2px}

.pressure-l{display:flex;justify-content:space-between;padding:8px 12px;border-bottom:1px solid var(--border);font-size:.75rem;align-items:center}
.pressure-d{color:var(--muted)}
.pressure-r{font-weight:600}

.risk-score{text-align:center;padding:20px;border-radius:14px;background:var(--card);border:1px solid var(--border);margin-bottom:14px}
.risk-val{font-size:2.4rem;font-weight:800}
.risk-lbl{font-size:.9rem;font-weight:600}
.risk-f{display:flex;align-items:center;gap:10px;padding:10px 12px;margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border)}
.risk-f-ic{font-size:1rem;width:28px;text-align:center;color:var(--protect)}
.risk-f-info{flex:1}
.risk-f-nm{font-size:.75rem;font-weight:600}
.risk-f-val{font-size:.68rem;color:var(--muted)}
.risk-f-pct{font-size:.85rem;font-weight:700;color:var(--protect)}

.goal-i{display:flex;align-items:center;gap:10px;padding:10px 12px;margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border)}
.goal-ic{font-size:1rem;width:24px;text-align:center}
.goal-nm{font-size:.75rem;font-weight:600}
.goal-bar{height:4px;background:rgba(46,125,94,.1);border-radius:3px;margin:4px 0;overflow:hidden}
.goal-fill{height:100%;background:var(--protect);border-radius:3px}
.goal-stats{font-size:.65rem;color:var(--muted)}
.goal-pct{font-size:.78rem;font-weight:700;color:var(--protect)}

.lm-i{display:flex;align-items:center;gap:10px;padding:8px 12px;margin-bottom:4px;border-radius:8px;background:var(--card);border:1px solid var(--border);cursor:pointer;transition:all .15s}
.lm-i:hover{border-color:var(--protect)}
.lm-i.chk{opacity:.55}
.lm-box{width:18px;height:18px;border-radius:4px;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:.6rem;color:#fff;flex-shrink:0}
.lm-i.chk .lm-box{background:var(--good);border-color:var(--good)}
.lm-txt{font-size:.75rem}

.diary-entry{padding:10px 12px;margin-bottom:8px;border-radius:10px;background:var(--card);border:1px solid var(--border)}
.diary-date{font-size:.68rem;color:var(--muted);margin-bottom:4px}
.diary-text{font-size:.78rem;line-height:1.5}

.achieve-i{display:flex;align-items:center;gap:10px;padding:10px 12px;margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border)}
.achieve-i.done{background:rgba(46,125,94,.04)}
.achieve-ic{font-size:1.2rem;width:28px;text-align:center}
.achieve-info{flex:1}
.achieve-nm{font-size:.78rem;font-weight:600}
.achieve-desc{font-size:.68rem;color:var(--muted)}
.achieve-chk{font-size:.7rem;font-weight:700;color:var(--good)}

.mat-i{margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border);transition:all .15s;cursor:pointer}
.mat-i:hover{border-color:var(--protect)}
.mat-hdr{display:flex;align-items:center;gap:10px;padding:10px 12px}
.mat-ic{font-size:1.2rem;width:28px;text-align:center}
.mat-info{flex:1}
.mat-nm{font-size:.78rem;font-weight:600}
.mat-desc{font-size:.68rem;color:var(--muted)}
.mat-arr{font-size:.7rem;color:var(--protect);transition:transform .2s}
.mat-body ul{margin:6px 0;padding-left:18px}
.mat-body li{margin-bottom:4px}

.passport-i{display:flex;justify-content:space-between;padding:9px 12px;border-bottom:1px solid var(--border);cursor:pointer;transition:background .1s}
.passport-i:hover{background:rgba(46,125,94,.04)}
.passport-i .pp-k{font-size:.75rem;color:var(--text)}
.passport-i .pp-v{font-size:.75rem;color:var(--muted)}
.pp-edit{color:var(--protect);font-weight:600;font-size:.7rem}

.exam-i{display:flex;justify-content:space-between;padding:10px 12px;margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border);align-items:center;flex-wrap:wrap;gap:6px}
.exam-i.urgent{border-color:var(--warn)}
.exam-info{flex:1;min-width:140px}
.exam-nm{font-size:.78rem;font-weight:600}
.exam-freq{font-size:.65rem;color:var(--muted)}
.exam-dates{text-align:right;font-size:.68rem}
.exam-next{color:var(--muted)}
.exam-next.urgent{color:var(--warn);font-weight:600}

.sett-i{display:flex;align-items:center;gap:10px;padding:10px 12px;margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border);cursor:pointer}
.sett-ic{font-size:1rem;width:24px;text-align:center}
.sett-info{flex:1}
.sett-nm{font-size:.78rem;font-weight:600}
.sett-desc{font-size:.68rem;color:var(--muted)}
.sett-tgl{font-size:.72rem;font-weight:600;color:var(--protect)}

.med-i{display:flex;align-items:center;gap:10px;padding:10px 12px;margin-bottom:6px;border-radius:10px;background:var(--card);border:1px solid var(--border)}
.med-ic{font-size:1rem;width:24px;text-align:center}
.med-info{flex:1}
.med-nm{font-size:.78rem;font-weight:600}
.med-doses{font-size:.68rem;color:var(--muted)}
.med-chk{width:22px;height:22px;border-radius:50%;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:.65rem;color:#fff;cursor:pointer;flex-shrink:0}
.med-chk.done{background:var(--good);border-color:var(--good)}
.med-chk:hover{border-color:var(--protect)}

.cal-d{aspect-ratio:1;display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:8px;font-size:.7rem;cursor:default;background:var(--card);border:1px solid var(--border)}
.cal-d.today{background:var(--protect);color:#fff;font-weight:700;border-color:var(--protect)}
.cal-d.has{cursor:pointer;background:rgba(46,125,94,.08);border-color:var(--protect)}
.cal-d.p{border-color:#4fc3f7;background:rgba(79,195,247,.08)}
.cal-d.w{border-color:#81c784;background:rgba(129,199,132,.08)}
.cal-d.full{border-color:var(--protect);background:rgba(46,125,94,.12)}
.cal-dot{display:block;width:4px;height:4px;border-radius:50%;background:var(--protect);margin:1px auto 0}

.mob-bar{display:none;position:fixed;bottom:0;left:0;right:0;background:var(--card);border-top:1px solid var(--border);padding:6px 8px env(safe-area-inset-bottom);z-index:999;justify-content:space-around}
.mob-tab{display:flex;flex-direction:column;align-items:center;gap:1px;padding:4px 8px;border-radius:8px;cursor:pointer;font-size:.55rem;color:var(--muted);transition:all .15s;border:none;background:none;font-family:inherit}
.mob-tab.on{color:var(--protect);font-weight:600}
.mob-tab .mob-ic{font-size:1.1rem}
.mob-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.3);z-index:998}
.mob-overlay.open{display:block}
.mob-more{display:none;position:fixed;bottom:60px;left:8px;right:8px;background:var(--card);border-radius:14px;box-shadow:0 -4px 20px rgba(0,0,0,.1);padding:12px;z-index:999;max-height:50vh;overflow-y:auto}
.mob-more.open{display:block;animation:slideUp .2s}
@keyframes slideUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
.mob-more-i{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;cursor:pointer;font-size:.8rem;transition:background .1s}
.mob-more-i:hover{background:rgba(46,125,94,.06)}
.settings-row{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:6px;font-size:.78rem;color:var(--text)}
.settings-val{font-size:.72rem;color:var(--accent);font-weight:600}
.consent-row{padding:10px 14px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:6px}
.consent-main{display:flex;align-items:center;gap:8px;margin-bottom:4px}
.consent-icon{font-size:1rem}
.consent-label{font-size:.78rem;color:var(--text);font-weight:600}
.consent-meta{display:flex;align-items:center;gap:10px;font-size:.66rem;color:var(--muted);flex-wrap:wrap}
.consent-ip{font-family:monospace;font-size:.62rem;background:rgba(255,255,255,.06);padding:1px 5px;border-radius:3px}

@media(max-width:768px){
.cab-left{display:none}
.cab-right{padding:16px 14px 80px}
.mob-bar{display:flex}
}
</style>
</head>
<body><div id="welcomeOverlay" class="ob-welcome" style="display:none">
<div class="ob-welcome-card">
<div class="ob-welcome-icon">🛡️</div>
<div class="ob-welcome-title">Добро пожаловать в Protect!</div>
<div class="ob-welcome-sub">Ваш личный кабинет здоровья. Начнём с первого шага — измерим давление и отметим самочувствие.</div>
<button class="ob-welcome-btn" id="welcomeBtn">Начать заботу о себе →</button>
</div>
</div>

<div class="cab-wrap">
<div class="cab-left">
<div class="cab-user">
<div class="cab-user-brand">🛡️ Protect</div>
<div class="cab-user-name"><?=htmlspecialchars($user['name'])?></div>
<div class="cab-user-sub">Путь сохранения здоровья</div>
</div>
<div class="cab-menu">
<div class="cab-menu-i on" data-sec="today"><span class="mi">❤️</span>Сегодня</div>
<div class="cab-menu-i" data-sec="activepath"><span class="mi">🎯</span>Активный путь</div>
<div class="cab-menu-i" data-sec="health"><span class="mi">📊</span>Моё здоровье</div>
<div class="cab-menu-i" data-sec="diary"><span class="mi">📓</span>Дневник здоровья</div>
<div class="cab-menu-i" data-sec="risk"><span class="mi">🛡</span>Карта рисков</div>
<div class="cab-menu-i" data-sec="progress"><span class="mi">📈</span>Прогресс</div>
<div class="cab-menu-i" data-sec="achievements"><span class="mi">🏆</span>Достижения</div>
<div class="cab-menu-i" data-sec="materials"><span class="mi">📚</span>Материалы</div>
<div class="cab-menu-i" data-sec="passport"><span class="mi">🪪</span>Паспорт здоровья</div>
<div class="cab-menu-i" data-sec="exams"><span class="mi">🩺</span>Обследования</div>
<div class="cab-menu-i" data-sec="medications"><span class="mi">💊</span>Лекарства</div>
<div class="cab-menu-i" data-sec="calendar"><span class="mi">📅</span>Календарь здоровья</div>
<div class="cab-menu-sep"></div>
<div class="cab-menu-i" data-sec="settings"><span class="mi">⚙</span>Настройки</div>
</div>
<div class="cab-foot">
<a href="/index.html"><span>🏠</span> На главную</a>
<form method="POST" action="/auth.php?action=logout"><input type="hidden" name="csrf" value="<?=$csrf?>"><button type="submit"><span>🚪</span> Выйти</button></form>
</div>
</div>

<div class="cab-right">
<div class="cab-section on" id="sec-today"><div id="todayContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-activepath"><div id="activepathContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-health"><div id="healthContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-diary"><div id="diaryContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-risk"><div id="riskContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-progress"><div id="progressContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-achievements"><div id="achievementsContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-materials"><div id="materialsContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-passport"><div id="passportContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-exams"><div id="examsContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-medications"><div id="medicationsContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-calendar"><div id="calendarContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
<div class="cab-section" id="sec-settings"><div id="settingsContent"><div style="padding:20px;text-align:center;color:var(--muted);font-size:.85rem">Загрузка...</div></div></div>
</div>
</div>

<div class="mob-overlay" id="mobOverlay"></div>
<div class="mob-more" id="mobMore">
<div class="mob-more-i" data-sec="today">❤️ Сегодня</div>
<div class="mob-more-i" data-sec="activepath">🎯 Активный путь</div>
<div class="mob-more-i" data-sec="health">📊 Моё здоровье</div>
<div class="mob-more-i" data-sec="diary">📓 Дневник здоровья</div>
<div class="mob-more-i" data-sec="risk">🛡 Карта рисков</div>
<div class="mob-more-i" data-sec="progress">📈 Прогресс</div>
<div class="mob-more-i" data-sec="achievements">🏆 Достижения</div>
<div class="mob-more-i" data-sec="materials">📚 Материалы</div>
<div class="mob-more-i" data-sec="passport">🪪 Паспорт здоровья</div>
<div class="mob-more-i" data-sec="exams">🩺 Обследования</div>
<div class="mob-more-i" data-sec="medications">💊 Лекарства</div>
<div class="mob-more-i" data-sec="calendar">📅 Календарь здоровья</div>
<div class="mob-more-i" data-sec="settings">⚙ Настройки</div>
</div>
<div class="mob-bar">
<button class="mob-tab on" data-sec="today"><span class="mob-ic">❤️</span>Сегодня</button>
<button class="mob-tab" data-sec="health"><span class="mob-ic">📊</span>Здоровье</button>
<button class="mob-tab" data-sec="diary"><span class="mob-ic">📓</span>Дневник</button>
<button class="mob-tab" data-sec="progress"><span class="mob-ic">📈</span>Прогресс</button>
<button class="mob-tab" data-sec="more"><span class="mob-ic">☰</span>Ещё</button>
</div>

<iframe name="rvsave" style="display:none"></iframe>
<script nonce="<?=$nonce?>">
var CSRF='<?=$csrf?>';
var WELCOME=<?=$welcome?>;
var TOTP_ENABLED=<?=($user['totp_enabled']??0)?'true':'false'?>;
var API='/recovery.php?action=';
var USER_ID=<?=$user['id']?>;
var USER_NAME='<?=htmlspecialchars($user['name'], ENT_QUOTES)?>';

function api(action,data){
    var opts={credentials:'same-origin',headers:{'X-RV-Token':CSRF}};
    if(data){opts.method='POST';var fd=new URLSearchParams();Object.keys(data).forEach(function(k){fd.append(k,data[k]);});opts.body=fd;}
    else{opts.method='GET';}
    return fetch(API+action,opts).then(function(r){
        if(!r.ok){return r.json().catch(function(){return {ok:false,error:'HTTP '+r.status};});}
        return r.json();
    }).catch(function(e){console.error('api error:',action,e);return {ok:false,error:'Network error'}});
}

function apiPost(url,data){
    data.csrf=CSRF;
    var fd=new URLSearchParams();Object.keys(data).forEach(function(k){fd.append(k,data[k]);});
    return fetch(url,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':CSRF},credentials:'same-origin',body:fd.toString()}).then(function(r){
        if(!r.ok)return r.json().catch(function(){return {ok:false,error:'HTTP '+r.status};});
        return r.json();
    }).catch(function(e){return {ok:false,error:'Network error'}});
}

function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}

function plRu(n,one,few,many){var m10=n%10,m100=n%100;if(m100>=11&&m100<=19)return many;if(m10===1)return one;if(m10>=2&&m10<=4)return few;return many;}

function showSection(sec){
    document.querySelectorAll('.cab-section').forEach(function(s){s.classList.remove('on')});
    var el=document.getElementById('sec-'+sec);
    if(el)el.classList.add('on');
    document.querySelectorAll('.cab-menu-i').forEach(function(m){m.classList.toggle('on',m.getAttribute('data-sec')===sec)});
    document.querySelectorAll('.mob-tab').forEach(function(t){t.classList.toggle('on',t.getAttribute('data-sec')===sec)});
    document.getElementById('mobMore').classList.remove('open');
    window.scrollTo(0,0);
    var loaders={today:loadToday,activepath:loadActivePath,health:loadHealth,diary:loadDiary,risk:loadRisk,progress:loadProgress,achievements:loadAchievements,materials:loadMaterials,passport:loadPassport,settings:loadSettings,exams:loadExams,medications:loadMedications,calendar:loadCalendar};
    if(loaders[sec])loaders[sec]();
}

document.querySelectorAll('.cab-menu-i').forEach(function(m){
    m.addEventListener('click',function(){showSection(this.getAttribute('data-sec'))});
});
document.querySelectorAll('.mob-tab').forEach(function(t){
    t.addEventListener('click',function(){
        var sec=this.getAttribute('data-sec');
        if(sec==='more'){document.getElementById('mobMore').classList.toggle('open');return;}
        showSection(sec);
    });
});
document.querySelectorAll('.mob-more-i').forEach(function(m){
    m.addEventListener('click',function(){
        var sec=this.getAttribute('data-sec');
        if(sec){showSection(sec);}
    });
});
document.getElementById('mobOverlay').addEventListener('click',function(){
    document.getElementById('mobMore').classList.remove('open');
});

function showSaved(msg){
    var t=document.createElement('div');
    t.textContent=msg;
    t.style.cssText='position:fixed;top:20px;left:50%;transform:translateX(-50%);background:#2e7d5e;color:#fff;padding:12px 24px;border-radius:8px;font-size:.9rem;z-index:9999;box-shadow:0 4px 12px rgba(0,0,0,.2)';
    document.body.appendChild(t);
    setTimeout(function(){t.style.opacity='0';t.style.transition='opacity .3s';setTimeout(function(){t.remove();},300);},2000);
}

var _saving=false;function loadToday(){
    Promise.all([api('today'), apiPost('/health.php',{action:'meds-json'})]).then(function(results){
        var d=results[0],meds=results[1];
        if(!d.ok){document.getElementById('todayContent').innerHTML='<div style="color:var(--rose);padding:14px">Ошибка загрузки</div>';return;}
        var h='';
        var idx=d.index;
        var u=d.user;
        var act=d.activity_today||{walk_min:0,steps:0,water_l:0};
        var pressureToday=d.pressure_today||[];
        var wbToday=d.wellbeing_today||[];
        var hiVal=idx&&typeof idx.total==='number'?idx.total:0;
        h+='<div class="health-big">';
        h+='<div class="health-big-val">'+hiVal+'<span style="font-size:1rem;color:var(--muted);font-weight:600">/100</span></div>';
        h+='<div class="health-big-lbl">Индекс здоровья</div>';
        h+='<div class="health-big-bar"><div class="health-big-fill" style="width:'+hiVal+'%"></div></div>';
        h+='</div>';
        var remainingHabits=0;
        if(!pressureToday.length)remainingHabits++;
        if(!wbToday.length)remainingHabits++;
        if(!act.walk_min&&!act.steps)remainingHabits++;
        h+='<div style="padding:10px 14px;border-radius:10px;background:rgba(46,125,94,.04);border:1px solid rgba(46,125,94,.1);margin-bottom:14px;font-size:.78rem;color:var(--text);line-height:1.4">';
        if(remainingHabits===0)h+='Сегодня всё выполнено! <span style="font-size:1.1rem">🎉</span>';
        else h+='Осталось выполнить <b>'+remainingHabits+'</b> '+plRu(remainingHabits,'привычку','привычки','привычек');
        h+='</div>';
        var tasks=[];
        var pDone=pressureToday.length>0;
        var pVal=pDone?pressureToday[0].systolic+'/'+pressureToday[0].diastolic:'Измерить';
        tasks.push({key:'pressure',icon:'❤️',title:'Давление',val:pVal,done:pDone,form:'pressureForm'});
        var actDone=act.walk_min>0||act.steps>0;
        var actVal='Прогулка '+(act.walk_min||0)+' мин · '+(act.steps||0)+' шаг · Вода '+(act.water_l||0)+' л';
        tasks.push({key:'activity',icon:'🚶',title:'Активность дня',val:actVal,done:actDone,form:'activityForm'});
        var wbDone=wbToday.length>0;
        var mLabels=['','😢','😟','😐','🙂','😊'];
        var wbVal=wbDone?mLabels[wbToday[0].mood]||'Отмечено':'Оценить';
        tasks.push({key:'wellbeing',icon:'🙂',title:'Самочувствие',val:wbVal,done:wbDone,form:'wellbeingForm'});
        tasks.push({key:'meds',icon:'💊',title:'Лекарства',val:'Принять',done:false,form:'medsForm'});
        tasks.forEach(function(t){
            h+='<div class="habit-card'+(t.done?' done':'')+'" data-form="'+t.form+'">';
            h+='<div class="habit-ic">'+t.icon+'</div>';
            h+='<div class="habit-info"><div class="habit-title'+(t.done?' done':'')+'">'+t.title+'</div><div class="habit-val">'+esc(t.val)+'</div></div>';
            h+='<div class="habit-chk">'+(t.done?'✓':'')+'</div>';
            h+='</div>';
        });
        var totalHabits=4;
        var doneCount=0;
        tasks.forEach(function(t){if(t.done)doneCount++;});
        h+='<div style="margin-top:14px;padding:12px;border-radius:10px;background:var(--card);border:1px solid var(--border)">';
        h+='<div style="display:flex;justify-content:space-between;font-size:.72rem"><span>Сегодня выполнено</span><span style="font-weight:700;color:var(--protect)">'+doneCount+' из '+totalHabits+' привычек</span></div>';
        h+='<div class="health-big-bar" style="margin-top:6px"><div class="health-big-fill" style="width:'+(doneCount/totalHabits*100)+'%"></div></div>';
        h+='</div>';
        h+='<div style="margin-top:16px">';
        h+='<div class="form-section" id="pressureForm">';
        h+='<div class="form-ttl">❤️ Давление и пульс</div>';
        if(pDone){
            h+='<div class="saved-entries">';
            pressureToday.forEach(function(p){
                var ae=p.after_exercise?' <span style="color:var(--protect);font-weight:600">после нагрузки</span>':'';
                h+='<div class="saved-entry"><span class="saved-time">'+p.time+'</span> '+p.systolic+'/'+p.diastolic+(p.pulse?' · пульс '+p.pulse:'')+ae+'</div>';
            });
            h+='</div>';
        }
        h+='<form action="/recovery.php?action=pressure&ifr=1" method="POST" target="rvsave" id="frmPressure">';
        h+='<input type="hidden" name="csrf" value="'+CSRF+'">';
        h+='<div class="form-inline">';
        h+='<div class="form-fld"><span class="form-lbl">Верхнее</span><input type="number" class="form-input" name="systolic" placeholder="120" min="70" max="250"></div>';
        h+='<div class="form-fld"><span class="form-lbl">Нижнее</span><input type="number" class="form-input" name="diastolic" placeholder="80" min="40" max="150"></div>';
        h+='<div class="form-fld"><span class="form-lbl">Пульс</span><input type="number" class="form-input" name="pulse" placeholder="70" min="30" max="220"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:100%"><label style="display:flex;align-items:center;gap:6px;font-size:.72rem;color:var(--muted);cursor:pointer"><input type="checkbox" name="after_exercise" value="1" style="accent-color:var(--protect)"> После нагрузки</label></div>';
        h+='<button class="add-btn" id="pressureBtn" type="button" style="background:var(--protect)">Сохранить</button>';
        h+='</div></form></div>';
        h+='<div class="form-section" id="wellbeingForm">';
        h+='<div class="form-ttl">🙂 Самочувствие</div>';
        if(wbDone){
            var moodEmojis=['','😢','😟','😐','🙂','😊'];
            var energyEmojis=['','💤','😴','🙂','💪','⚡'];
            var sleepEmojis=['','🌙','😴','😐','😊','🌟'];
            h+='<div class="saved-entries">';
            wbToday.forEach(function(w){h+='<div class="saved-entry"><span class="saved-time">'+w.time+'</span> '+moodEmojis[w.mood]+' '+energyEmojis[w.energy]+' '+sleepEmojis[w.sleep]+'</div>';});
            h+='</div>';
        }
        h+='<form action="/recovery.php?action=wellbeing&ifr=1" method="POST" target="rvsave" id="frmWellbeing">';
        h+='<input type="hidden" name="csrf" value="'+CSRF+'">';
        h+='<input type="hidden" name="mood" id="whMood" value="0">';
        h+='<input type="hidden" name="energy" id="whEnergy" value="0">';
        h+='<input type="hidden" name="sleep_quality" id="whSleep" value="0">';
        h+='<div class="mood-row"><span>Настроение</span><div class="mood-btns" id="moodGroup">';
        var moods=['😢','😟','😐','🙂','😊'];
        for(var mi=1;mi<=5;mi++)h+='<button type="button" class="mood-btn" data-mood="'+mi+'">'+moods[mi-1]+'</button>';
        h+='</div></div>';
        h+='<div class="mood-row"><span>Энергия</span><div class="mood-btns" id="energyGroup">';
        var energies=['💤','😴','🙂','💪','⚡'];
        for(var ei=1;ei<=5;ei++)h+='<button type="button" class="mood-btn" data-energy="'+ei+'">'+energies[ei-1]+'</button>';
        h+='</div></div>';
        h+='<div class="mood-row"><span>Сон</span><div class="mood-btns" id="sleepGroup">';
        var sleeps=['🌙','😴','😐','😊','🌟'];
        for(var si=1;si<=5;si++)h+='<button type="button" class="mood-btn" data-sleep="'+si+'">'+sleeps[si-1]+'</button>';
        h+='</div></div>';
        h+='<button class="add-btn" id="wellbeingBtn" type="button" style="background:var(--protect)">Сохранить</button>';
        h+='</form></div>';
        h+='<div class="form-section" id="activityForm">';
        h+='<div class="form-ttl">🚶 Активность дня</div>';
        h+='<div class="form-inline" style="flex-wrap:wrap">';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Прогулка, мин</span><input type="number" class="form-input" id="afWalkMin" placeholder="30" min="0" max="600" value="'+(act.walk_min||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Шаги</span><input type="number" class="form-input" id="afSteps" placeholder="5000" min="0" max="99999" value="'+(act.steps||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Вода, л</span><input type="number" class="form-input" id="afWater" placeholder="2.0" min="0" max="10" step="0.1" value="'+(act.water_l||'')+'" style="width:100%"></div>';
        h+='<button class="add-btn" id="activityBtn" type="button" style="background:var(--protect);margin-top:6px">Сохранить</button>';
        h+='</div></div>';
        h+='</div>';
        document.getElementById('todayContent').innerHTML=h;
        document.querySelectorAll('.habit-card').forEach(function(c){
            c.addEventListener('click',function(){
                var formId=this.getAttribute('data-form');
                if(formId==='medsForm'){showSection('medications');return;}
                var el=document.getElementById(formId);
                if(el){el.scrollIntoView({behavior:'smooth',block:'center'});}
            });
        });
        document.querySelectorAll('.mood-btn').forEach(function(btn){btn.addEventListener('click',function(){pickMood(this);});});
        var pb=document.getElementById('pressureBtn');if(pb)pb.addEventListener('click',savePressure);
        var wb2=document.getElementById('wellbeingBtn');if(wb2)wb2.addEventListener('click',saveWellbeing);
        var ab=document.getElementById('activityBtn');if(ab)ab.addEventListener('click',saveActivity);
    });
}

function pickMood(el){
    var parent=el.parentNode;
    parent.querySelectorAll('.mood-btn').forEach(function(b){b.classList.remove('on');});
    el.classList.add('on');
}

function savePressure(){
    if(_saving)return;
    var frm=document.getElementById('frmPressure');
    if(!frm)return;
    var sys=parseInt(frm.querySelector('[name=systolic]').value);
    var dia=parseInt(frm.querySelector('[name=diastolic]').value);
    var pulse=parseInt(frm.querySelector('[name=pulse]').value)||0;
    var ae=frm.querySelector('[name=after_exercise]')&&frm.querySelector('[name=after_exercise]').checked?1:0;
    if(!sys||!dia||sys<70||sys>250||dia<40||dia>150){alert('Введите корректные значения');return;}
    _saving=true;
    fetch('/recovery.php?action=pressure',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':CSRF},
        credentials:'same-origin',
        body:'systolic='+sys+'&diastolic='+dia+'&pulse='+pulse+'&after_exercise='+ae+'&csrf='+encodeURIComponent(CSRF)
    }).then(function(r){return r.json();}).then(function(d){
        _saving=false;
        if(d.ok){showSaved('Сохранено!');loadToday();}
        else alert(d.error||'Ошибка');
    }).catch(function(){_saving=false;alert('Ошибка соединения');});
}

function saveWellbeing(){
    if(_saving)return;
    var mood=0,energy=0,sleep=0;
    document.querySelectorAll('#moodGroup .mood-btn.on').forEach(function(e){mood=parseInt(e.getAttribute('data-mood'));});
    document.querySelectorAll('#energyGroup .mood-btn.on').forEach(function(e){energy=parseInt(e.getAttribute('data-energy'));});
    document.querySelectorAll('#sleepGroup .mood-btn.on').forEach(function(e){sleep=parseInt(e.getAttribute('data-sleep'));});
    if(!mood||!energy||!sleep){alert('Выберите настроение, энергию и сон');return;}
    _saving=true;
    fetch('/recovery.php?action=wellbeing',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':CSRF},
        credentials:'same-origin',
        body:'mood='+mood+'&energy='+energy+'&sleep_quality='+sleep+'&csrf='+encodeURIComponent(CSRF)
    }).then(function(r){return r.json();}).then(function(d){
        _saving=false;
        if(d.ok){showSaved('Сохранено!');loadToday();}
        else alert(d.error||'Ошибка');
    }).catch(function(){_saving=false;alert('Ошибка соединения');});
}

function saveActivity(){
    if(_saving)return;
    var wm=parseInt(document.getElementById('afWalkMin').value)||0;
    var st=parseInt(document.getElementById('afSteps').value)||0;
    var wl=parseFloat(document.getElementById('afWater').value)||0;
    _saving=true;
    api('activity',{walk_min:wm,steps:st,water_l:wl}).then(function(r){
        _saving=false;
        if(r.ok){showSaved('Сохранено!');loadToday();}
        else alert(r.error||'Ошибка');
    });
}

function loadActivePath(){
    api('goals').then(function(d){
        var h='';
        h+='<div class="section-lbl">Мои цели</div>';
        h+='<div class="goal-i"><span class="goal-ic">🚶</span><div style="flex:1"><div class="goal-nm">Ходить 30 минут в день</div><div class="goal-bar"><div class="goal-fill" style="width:80%"></div></div><div class="goal-stats">24 / 30 дней</div></div><div class="goal-pct">80%</div></div>';
        h+='<div class="goal-i"><span class="goal-ic">👣</span><div style="flex:1"><div class="goal-nm">5000 шагов в день</div><div class="goal-bar"><div class="goal-fill" style="width:60%"></div></div><div class="goal-stats">18 / 30 дней</div></div><div class="goal-pct">60%</div></div>';
        h+='<div class="goal-i"><span class="goal-ic">💧</span><div style="flex:1"><div class="goal-nm">2 литра воды в день</div><div class="goal-bar"><div class="goal-fill" style="width:90%"></div></div><div class="goal-stats">27 / 30 дней</div></div><div class="goal-pct">90%</div></div>';
        h+='<div class="goal-i"><span class="goal-ic">💉</span><div style="flex:1"><div class="goal-nm">Давление менее 135/85</div><div class="goal-bar"><div class="goal-fill" style="width:73%"></div></div><div class="goal-stats">22 дня подряд</div></div><div class="goal-pct">73%</div></div>';
        h+='<div class="section-lbl">Личные цели</div>';
        var goals=d.goals||[];
        goals.forEach(function(item){
            var chk=item.is_checked==1;
            h+='<div class="lm-i'+(chk?' chk':'')+'" data-lmid="'+item.id+'"><div class="lm-box">'+(chk?'✓':'')+'</div><div class="lm-txt">'+esc(item.item_text)+'</div></div>';
        });
        h+='<div class="add-row" style="display:flex;gap:6px;margin-top:10px"><input type="text" class="add-input" id="addLifeInput" placeholder="+ Добавить цель"><button class="add-btn" id="addLifeBtn" style="background:var(--protect)">Добавить</button></div>';
        document.getElementById('activepathContent').innerHTML=h;
        document.querySelectorAll('.lm-i').forEach(function(el){
            el.addEventListener('click',function(){
                var lmid=parseInt(this.getAttribute('data-lmid'));
                var chk=!this.classList.contains('chk');
                api('life-map-check',{item_id:lmid,is_checked:chk?1:0}).then(function(r){if(r.ok)loadActivePath();});
            });
        });
        var alb=document.getElementById('addLifeBtn');if(alb)alb.addEventListener('click',function(){
            var txt=document.getElementById('addLifeInput').value.trim();
            if(!txt)return;
            api('life-map-add',{text:txt}).then(function(r){if(r.ok)loadActivePath();});
        });
    });
}

function loadHealth(){
    api('history&days=30').then(function(d){
        var h='';
        var avgSys=0,avgDia=0,avgPulse=0,prCount=0;
        if(d.pressure&&d.pressure.length){
            d.pressure.forEach(function(p){if(!p.after_exercise){avgSys+=p.systolic;avgDia+=p.diastolic;if(p.pulse)avgPulse+=p.pulse;prCount++;}});
            if(prCount>0){avgSys=Math.round(avgSys/prCount);avgDia=Math.round(avgDia/prCount);avgPulse=Math.round(avgPulse/prCount);}
        }
        var hiVal=0;
        if(avgSys>0&&avgSys<120)hiVal+=30;else if(avgSys>=120&&avgSys<=129)hiVal+=25;else if(avgSys>=130&&avgSys<=139)hiVal+=15;else hiVal+=5;
        if(avgDia>0&&avgDia<80)hiVal+=20;else if(avgDia>=80&&avgDia<=84)hiVal+=15;else hiVal+=5;
        if(avgPulse>0&&avgPulse>=60&&avgPulse<=80)hiVal+=15;else if(avgPulse)hiVal+=5;
        if(prCount>0)hiVal+=15;
        if(d.wellbeing&&d.wellbeing.length>0)hiVal+=20;
        hiVal=Math.min(hiVal,100);
        h+='<div class="health-big">';
        h+='<div class="health-big-val">'+hiVal+'<span style="font-size:1rem;color:var(--muted);font-weight:600">/100</span></div>';
        h+='<div class="health-big-lbl">Индекс здоровья</div>';
        h+='<div class="health-big-bar"><div class="health-big-fill" style="width:'+hiVal+'%"></div></div>';
        h+='</div>';
        h+='<div class="avg-grid">';
        h+='<div class="avg-item"><div class="av-val">'+(avgSys?avgSys+'/'+avgDia:'—')+'</div><div class="av-lbl">Среднее давление</div></div>';
        h+='<div class="avg-item"><div class="av-val">'+(avgPulse?avgPulse:'—')+'</div><div class="av-lbl">Средний пульс</div></div>';
        var avgWeight=0,wCount=0;
        if(d.weight){d.weight.forEach(function(w){avgWeight+=w.weight;wCount++;});if(wCount>0)avgWeight=(avgWeight/wCount).toFixed(1);}
        h+='<div class="avg-item"><div class="av-val">'+(avgWeight?avgWeight+' кг':'—')+'</div><div class="av-lbl">Вес</div></div>';
        h+='</div>';
        var heightCm=<?=intval($user['height_cm']??0)?>;
        if(heightCm>0&&avgWeight>0){
            var bmi=(avgWeight/((heightCm/100)*(heightCm/100))).toFixed(1);
            var bmiCls=bmi>=18.5&&bmi<25?'good':(bmi<18.5?'bad':'warn');
            var bmiLabel=bmi>=18.5&&bmi<25?'Норма':(bmi<18.5?'Недостаток':'Избыток');
            h+='<div class="avg-grid"><div class="avg-item"><div class="av-val">'+bmi+'</div><div class="av-lbl">ИМТ · <span style="color:var(--'+bmiCls+')">'+bmiLabel+'</span></div></div>';
            h+='<div class="avg-item"><div class="av-val">'+heightCm+' см</div><div class="av-lbl">Рост</div></div>';
            h+='<div class="avg-item"><div class="av-val"><span style="cursor:pointer" id="showWaistInput">✏️</span></div><div class="av-lbl">Талия, см</div></div></div>';
        }
        h+='<div style="text-align:center;margin-top:12px"><button class="add-btn" id="goToProgress" style="background:var(--protect)">Посмотреть графики →</button></div>';
        document.getElementById('healthContent').innerHTML=h;
        var gtp=document.getElementById('goToProgress');if(gtp)gtp.addEventListener('click',function(){showSection('progress');});
        var swi=document.getElementById('showWaistInput');if(swi)swi.addEventListener('click',function(){
            var v=prompt('Введите объём талии (см):');
            if(v&&!isNaN(v)){var n=parseFloat(v);if(n>30&&n<200){apiPost('/health.php',{action:'save-habit',habit_key:'waist_cm',value:n}).then(function(r){if(r.ok){showSaved('Сохранено!');loadHealth();}});}}
        });
    });
}function loadDiary(){
    api('diary').then(function(d){
        var h='';
        h+='<div class="section-lbl">Дневник здоровья</div>';
        h+='<div class="diary-editor" style="margin-bottom:16px">';
        h+='<textarea class="add-input" id="diaryText" rows="3" placeholder="Что беспокоит? Как самочувствие? Наблюдения..." style="width:100%;resize:vertical;font-family:inherit;font-size:.8rem;padding:10px;border:1px solid var(--border);border-radius:8px;background:var(--card);color:var(--text)"></textarea>';
        h+='<button class="add-btn" id="saveDiaryBtn" style="margin-top:6px;background:var(--protect)">Записать</button>';
        h+='</div>';
        var entries=d.entries||[];
        if(entries.length===0)h+='<div style="color:var(--muted);text-align:center;padding:20px;font-size:.85rem">Пока нет записей</div>';
        else{
            entries.forEach(function(e){
                var d2=new Date(e.created_at);
                var dateStr=d2.toLocaleDateString('ru-RU',{day:'numeric',month:'long',year:'numeric'});
                h+='<div class="diary-entry">';
                h+='<div class="diary-date">'+esc(dateStr)+' <span style="color:var(--muted);font-size:.7rem">'+e.time+'</span></div>';
                h+='<div class="diary-text">'+esc(e.entry_text)+'</div>';
                h+='</div>';
            });
        }
        document.getElementById('diaryContent').innerHTML=h;
        var sdb=document.getElementById('saveDiaryBtn');if(sdb)sdb.addEventListener('click',function(){
            var t=document.getElementById('diaryText').value.trim();
            if(!t)return;
            api('diary-add',{text:t}).then(function(r){if(r.ok){loadDiary();}});
        });
    });
}

function loadRisk(){
    Promise.all([api('history&days=90'), apiPost('/health.php',{action:'get-habits'})]).then(function(results){
        var d=results[0],habits=results[1];
        var h='';
        h+='<div class="section-lbl">Оценка рисков</div>';
        var avgSys=0,avgDia=0,prCount=0;
        if(d.pressure&&d.pressure.length){
            d.pressure.forEach(function(p){if(!p.after_exercise){avgSys+=p.systolic;avgDia+=p.diastolic;prCount++;}});
            if(prCount>0){avgSys=Math.round(avgSys/prCount);avgDia=Math.round(avgDia/prCount);}
        }
        var hiVal=0;
        if(avgSys>0&&avgSys<120)hiVal+=30;else if(avgSys>=120&&avgSys<=129)hiVal+=25;else if(avgSys>=130&&avgSys<=139)hiVal+=15;else hiVal+=5;
        if(avgDia>0&&avgDia<80)hiVal+=20;else if(avgDia>=80&&avgDia<=84)hiVal+=15;else hiVal+=5;
        var bmi=<?=$bmi??0?>;
        if(bmi>0){
            if(bmi>=18.5&&bmi<25)hiVal+=20;
            else if(bmi>=25&&bmi<30)hiVal+=10;
            else if(bmi>=30)hiVal+=5;
        }
        var hasAct=habits.habits&&(habits.habits.sport||habits.habits.walk_min);
        var hasBad=habits.habits&&(habits.habits.smokes||habits.habits.alcohol);
        if(hasAct)hiVal+=15;
        if(hasBad){
            var badOk=true;
            if(habits.habits.smokes&&habits.habits.smokes!=='нет'&&habits.habits.smokes!=='не курю')badOk=false;
            if(habits.habits.alcohol&&habits.habits.alcohol!=='нет'&&habits.habits.alcohol!=='не употребляю')badOk=false;
            if(badOk)hiVal+=15;else hiVal+=5;
        }
        hiVal=Math.min(hiVal,100);
        var riskLevel='',riskColor='',riskText='';
        if(hiVal>=80){riskLevel='Низкий';riskColor='var(--good)';riskText='Вы в хорошей форме. Продолжайте поддерживать свои привычки.';}
        else if(hiVal>=60){riskLevel='Умеренный';riskColor='var(--warn)';riskText='Есть области для улучшения. Обратите внимание на давление и образ жизни.';}
        else if(hiVal>=40){riskLevel='Повышенный';riskColor='var(--rose)';riskText='Рекомендуется пройти чекап и проконсультироваться с врачом.';}
        else{riskLevel='Высокий';riskColor='red';riskText='Необходимо срочно пройти обследование.';}
        h+='<div class="risk-score"><div class="risk-val" style="color:'+riskColor+'">'+hiVal+'%</div><div class="risk-lbl" style="color:'+riskColor+'">'+riskLevel+'</div><div style="font-size:.75rem;color:var(--text);margin-top:6px;line-height:1.4">'+riskText+'</div></div>';
        h+='<div class="section-lbl">Факторы риска</div>';
        var sportVal='—',sportGood=false,sportDesc='Нет данных';
        if(habits.habits&&habits.habits.sport){
            sportVal=habits.habits.sport;
            sportGood=habits.habits.sport!=='нет';
            sportDesc=sportGood?'Есть активность':'Нет активности';
        }
        var habitsVal='—',habitsGood=false,habitsDesc='Нет данных';
        if(hasBad){
            var parts=[];
            if(habits.habits.smokes)parts.push('курение: '+habits.habits.smokes);
            if(habits.habits.alcohol)parts.push('алкоголь: '+habits.habits.alcohol);
            habitsVal=parts.join(', ');
            var noSmoke=!habits.habits.smokes||habits.habits.smokes==='нет'||habits.habits.smokes==='не курю';
            var noAlc=!habits.habits.alcohol||habits.habits.alcohol==='нет'||habits.habits.alcohol==='не употребляю';
            habitsGood=noSmoke&&noAlc;
            habitsDesc=habitsGood?'Норма':'Есть риск';
        }
        var factors=[
            {icon:'❤️',title:'Давление',val:avgSys+'/'+avgDia,pct:30,good:avgSys<130&&avgDia<85,desc:avgSys<130&&avgDia<85?'В норме':'Повышено'},
            {icon:'⚖️',title:'Индекс массы',val:bmi>0?bmi:'—',pct:20,good:bmi>0&&bmi>=18.5&&bmi<25,desc:bmi>0&&bmi>=18.5&&bmi<25?'Норма':(bmi<=0?'Нет данных':'Требует внимания')},
            {icon:'🚶',title:'Активность',val:sportVal,pct:20,good:sportGood,desc:sportDesc},
            {icon:'🚭',title:'Вредные привычки',val:habitsVal,pct:15,good:habitsGood,desc:habitsDesc},
        ];
        factors.forEach(function(f){
            h+='<div class="risk-f">';
            h+='<div class="risk-f-ic">'+f.icon+'</div>';
            h+='<div class="risk-f-info"><div class="risk-f-nm">'+f.title+'</div><div class="risk-f-val">'+f.val+'</div></div>';
            h+='<div class="risk-f-pct">'+f.pct+'%</div>';
            h+='</div>';
        });
        document.getElementById('riskContent').innerHTML=h;
    });
}

function loadProgress(){
    api('history&days=30').then(function(d){
        var h='';
        var canvasId='pressureChart';
        h+='<canvas id="'+canvasId+'" width="400" height="200" style="width:100%;height:200px;background:var(--card);border-radius:10px;margin-bottom:16px"></canvas>';
        h+='<div class="section-lbl">Последние измерения давления</div>';
        var pressures=d.pressure||[];
        if(pressures.length===0){h+='<div style="color:var(--muted);text-align:center;padding:20px">Данных нет</div>';}
        else{
            pressures.slice(-10).reverse().forEach(function(p){
                var ae=p.after_exercise?' <span style="color:var(--protect);font-weight:600">нагрузка</span>':'';
                h+='<div class="pressure-l"><div class="pressure-d"><span class="saved-time">'+p.date+'</span> <span style="color:var(--muted)">'+p.time+'</span></div><div class="pressure-r"><b>'+p.systolic+'/'+p.diastolic+'</b>'+(p.pulse?' · '+p.pulse+' уд/м':'')+ae+'</div></div>';
            });
        }
        document.getElementById('progressContent').innerHTML=h;
        if(pressures.length>0)drawChart(canvasId,pressures);
    });
}

function drawChart(id,data){
    var c=document.getElementById(id);
    if(!c||!c.getContext)return;
    var ctx=c.getContext('2d');
    var w=c.width=Math.min(c.offsetWidth*2,800);
    var h=c.height=200;
    ctx.clearRect(0,0,w,h);
    var pad={t:20,b:20,l:30,r:20};
    var cw=w-pad.l-pad.r,ch=h-pad.t-pad.b;
    var pts=data.slice(-30);
    var minSys=200,maxSys=0,minDia=150,maxDia=0;
    pts.forEach(function(p){if(p.systolic>maxSys)maxSys=p.systolic;if(p.systolic<minSys)minSys=p.systolic;if(p.diastolic>maxDia)maxDia=p.diastolic;if(p.diastolic<minDia)minDia=p.diastolic;});
    var rSys=Math.max(maxSys-minSys,40),rDia=Math.max(maxDia-minDia,40);
    function sysY(v){return pad.t+ch-(v-minSys)/rSys*ch;}
    function diaY(v){return pad.t+ch-(v-minDia)/rDia*ch;}
    function x(i){return pad.l+i/(pts.length-1||1)*cw;}
    ctx.strokeStyle='rgba(46,125,94,.1)';ctx.lineWidth=1;
    for(var ly=0;ly<=4;ly++){var yy=pad.t+ly/4*ch;ctx.beginPath();ctx.moveTo(pad.l,yy);ctx.lineTo(w-pad.r,yy);ctx.stroke();}
    ctx.strokeStyle='#2e7d5e';ctx.lineWidth=2;ctx.beginPath();
    pts.forEach(function(p,i){var px=x(i),py=sysY(p.systolic);if(i===0)ctx.moveTo(px,py);else ctx.lineTo(px,py);});
    ctx.stroke();
    ctx.strokeStyle='#6b98c4';ctx.lineWidth=1.5;ctx.setLineDash([4,4]);ctx.beginPath();
    pts.forEach(function(p,i){var px=x(i),py=diaY(p.diastolic);if(i===0)ctx.moveTo(px,py);else ctx.lineTo(px,py);});
    ctx.stroke();ctx.setLineDash([]);
}function loadAchievements(){
        var h='';
        h+='<div class="section-lbl">Мои достижения</div>';
        var achievements=[
            {icon:'🌿',name:'Первый шаг',desc:'Заполнить профиль',done:true},
            {icon:'📅',name:'Новичок',desc:'Вносить данные 7 дней подряд',done:false},
            {icon:'⭐',name:'Стабильность',desc:'Измерять давление 30 дней подряд',done:false},
            {icon:'🏃',name:'Активист',desc:'Пойти 100 тысяч шагов',done:false},
            {icon:'💧',name:'Водный баланс',desc:'Выпивать 2+ л воды 14 дней подряд',done:false},
            {icon:'💤',name:'Здоровый сон',desc:'Сон 7+ часов 14 дней подряд',done:false},
            {icon:'🥇',name:'Чемпион',desc:'Индекс здоровья 85+',done:false},
        ];
        var achieved=0;
        achievements.forEach(function(a){
            h+='<div class="achieve-i'+(a.done?' done':'')+'">';
            h+='<div class="achieve-ic"'+(a.done?'':' style="opacity:.4"')+'>'+a.icon+'</div>';
            h+='<div class="achieve-info"><div class="achieve-nm">'+a.name+'</div><div class="achieve-desc">'+a.desc+'</div></div>';
            h+='<div class="achieve-chk">'+(a.done?'✓':'○')+'</div>';
            h+='</div>';
            if(a.done)achieved++;
        });
        h+='<div style="margin-top:16px;padding:12px;border-radius:10px;background:var(--card);border:1px solid var(--border);text-align:center">';
        h+='<div style="font-size:.72rem;color:var(--muted)">Прогресс</div>';
        h+='<div style="font-size:1.1rem;font-weight:700;color:var(--protect)">'+achieved+' / '+achievements.length+' достижений</div>';
        h+='<div class="health-big-bar" style="margin-top:4px"><div class="health-big-fill" style="width:'+(achieved/achievements.length*100)+'%"></div></div>';
        h+='</div>';
        document.getElementById('achievementsContent').innerHTML=h;
}

function loadMaterials(){
    var materials=[
        {icon:'📖',title:'Что такое индекс здоровья?',desc:'Как рассчитывается и на что влияет',
         body:'<p>Индекс здоровья — интегральный показатель от 0 до 100, который отражает общее состояние вашего организма на основе ежедневных замеров.</p><p><b>Как рассчитывается:</b></p><ul><li>Давление (25%) — систолическое и диастолическое</li><li>Активность (20%) — шаги, прогулки, вода</li><li>Самочувствие (10%) — настроение, энергия, сон</li><li>Дневник здоровья (15%) — регулярность записей</li><li>ИМТ (10%) — индекс массы тела (при указанном росте и весе)</li><li>Выполнение привычек (20%) — процент закрытых задач дня</li></ul><p><b>На что влияет:</b> помогает отслеживать динамику, замечать ухудшения на ранней стадии и корректировать образ жизни.</p>'},
        {icon:'🍽️',title:'Питание при гипертонии',desc:'Рекомендации по диете',
         body:'<p><b>DASH-диета</b> — научно обоснованный рацион для снижения давления.</p><p><b>Рекомендуется:</b></p><ul><li>Овощи и фрукты — 5+ порций в день</li><li>Цельнозерновые — овсянка, гречка, бурый рис</li><li>Нежирное мясо и рыба — 2–3 раза в неделю</li><li>Орехи и бобовые — источник магния и калия</li><li>Молочные продукты с низкой жирностью</li></ul><p><b>Ограничить:</b></p><ul><li>Соль — до 5 г/день (чайная ложка)</li><li>Сахар и сладости</li><li>Жирное, жареное, фастфуд</li><li>Алкоголь</li></ul><p>⬇️ Снижение давления на 8–14 мм рт. ст. при соблюдении DASH-диеты.</p>'},
        {icon:'⚖️',title:'Контроль веса',desc:'Как поддерживать здоровый вес',
         body:'<p><b>Индекс массы тела (ИМТ)</b> = вес (кг) / рост (м)²</p><ul><li>18.5–24.9 — норма</li><li>25–29.9 — избыточный вес</li><li>30+ — ожирение</li></ul><p><b>Рекомендации:</b></p><ul><li>Оптимальная потеря веса — 0.5–1 кг в неделю</li><li>Дефицит 300–500 ккал/день от нормы</li><li>Регулярная физическая активность 150+ мин/нед</li><li>Контроль объёма талии: мужчины < 94 см, женщины < 80 см</li></ul><p>Снижение веса на 5–10% уменьшает риск сердечно-сосудистых заболеваний на 20–30%.</p>'},
        {icon:'⚡',title:'Двигательная активность',desc:'Сколько нужно двигаться для здоровья',
         body:'<p><b>Нормы ВОЗ для взрослых (18–64 года):</b></p><ul><li>Аэробная нагрузка: 150–300 мин умеренной или 75–150 мин интенсивной в неделю</li><li>Силовые упражнения: 2+ раза в неделю</li><li>Шаги: 5000–10000 в день — целевой ориентир</li></ul><p><b>Польза:</b></p><ul><li>Снижение давления на 4–9 мм рт. ст.</li><li>Улучшение чувствительности к инсулину</li><li>Снижение уровня стресса и тревожности</li><li>Укрепление сердечно-сосудистой системы</li></ul><p>Начните с малого — 10-минутная прогулка после еды уже даёт эффект.</p>'},
        {icon:'😊',title:'Самочувствие и ментальное здоровье',desc:'Практики для психологического благополучия',
         body:'<p><b>Влияние стресса на давление:</b> хронический стресс повышает уровень кортизола, что ведёт к спазму сосудов и росту давления.</p><p><b>Практики для снижения стресса:</b></p><ul><li>Дыхание 4-7-8: вдох 4 сек, задержка 7 сек, выдох 8 сек</li><li>Медитация осознанности — 5–10 мин в день</li><li>Ходьба на свежем воздухе — 20–30 мин</li><li>Ведение дневника благодарности — 3 положительных события за день</li><li>Ограничение экранного времени за 1 час до сна</li></ul><p><b>Сон:</b> 7–9 часов в сутки. Недостаток сна повышает риск гипертонии на 30–50%.</p>'},
    ];
    var h='';
    h+='<div class="section-lbl">База знаний</div>';
    materials.forEach(function(m,i){
        h+='<div class="mat-i" data-mi="'+i+'">';
        h+='<div class="mat-hdr">';
        h+='<div class="mat-ic">'+m.icon+'</div>';
        h+='<div class="mat-info"><div class="mat-nm">'+esc(m.title)+'</div><div class="mat-desc">'+esc(m.desc)+'</div></div>';
        h+='<div class="mat-arr">→</div>';
        h+='</div>';
        h+='<div class="mat-body" id="matBody'+i+'" style="display:none;padding:0 12px 12px;font-size:.78rem;line-height:1.6;color:var(--text);border-top:1px solid var(--border)">'+m.body+'</div>';
        h+='</div>';
    });
    document.getElementById('materialsContent').innerHTML=h;
    document.querySelectorAll('.mat-i').forEach(function(el){
        el.addEventListener('click',function(){
            var i=this.getAttribute('data-mi');
            var body=document.getElementById('matBody'+i);
            var arr=this.querySelector('.mat-arr');
            if(body.style.display==='none'){
                body.style.display='block';
                if(arr)arr.textContent='↓';
            }else{
                body.style.display='none';
                if(arr)arr.textContent='→';
            }
        });
    });
}

function loadPassport(){
    Promise.all([api('user'), apiPost('/health.php',{action:'get-habits'})]).then(function(results){
        var u=results[0],habits=results[1];
        var h='';
        h+='<div class="section-lbl">Профиль</div>';
        var heightCm=u.height||<?=intval($user['height_cm']??0)?>;
        var birthYear=u.birth_year||<?=intval($user['birth_year']??0)?>;
        var gender=u.gender||'<?=$user['gender']??''?>';
        var weightKg=habits.weight||'';

        h+='<div class="passport-i" id="ppHeight"><span class="pp-k">Рост</span><span class="pp-v">'+(heightCm?heightCm+' см':'<span class="pp-edit">Указать</span>')+'</span></div>';
        h+='<div class="passport-i" id="ppWeight"><span class="pp-k">Вес</span><span class="pp-v">'+(weightKg?weightKg+' кг':'<span class="pp-edit">Указать</span>')+'</span></div>';
        h+='<div class="passport-i" id="ppBirth"><span class="pp-k">Год рождения</span><span class="pp-v">'+(birthYear?birthYear:'<span class="pp-edit">Указать</span>')+'</span></div>';
        h+='<div class="passport-i"><span class="pp-k">Пол</span><span class="pp-v">'+(gender?gender:'—')+'</span></div>';
        var waistCm=0;
        if(habits.habits&&habits.habits.waist_cm)waistCm=habits.habits.waist_cm;
        h+='<div class="passport-i" id="ppWaist"><span class="pp-k">Объём талии</span><span class="pp-v">'+(waistCm?waistCm+' см':'<span class="pp-edit">Указать</span>')+'</span></div>';

        h+='<div class="section-lbl">Образ жизни</div>';
        var smokes=habits.habits&&habits.habits.smokes;
        var alcohol=habits.habits&&habits.habits.alcohol;
        var sport=habits.habits&&habits.habits.sport;
        var sleepH=habits.habits&&habits.habits.sleep_hours;

        h+='<div class="passport-i" id="ppSmoke"><span class="pp-k">🚬 Курение</span><span class="pp-v">'+(smokes?smokes:'<span class="pp-edit">Указать</span>')+'</span></div>';
        h+='<div class="passport-i" id="ppAlcohol"><span class="pp-k">🍷 Алкоголь</span><span class="pp-v">'+(alcohol?alcohol:'<span class="pp-edit">Указать</span>')+'</span></div>';
        h+='<div class="passport-i" id="ppSport"><span class="pp-k">🏃 Спорт</span><span class="pp-v">'+(sport?sport:'<span class="pp-edit">Указать</span>')+'</span></div>';
        h+='<div class="passport-i" id="ppSleep"><span class="pp-k">💤 Сон</span><span class="pp-v">'+(sleepH?sleepH+' ч':'<span class="pp-edit">Указать</span>')+'</span></div>';

        document.getElementById('passportContent').innerHTML=h;
        var ppMap={ppHeight:{a:'save-profile',f:'height'},ppWeight:{a:'save-profile',f:'weight'},ppBirth:{a:'save-profile',f:'birth'},ppWaist:{a:'save-habit',k:'waist_cm'},ppSmoke:{a:'save-habit',k:'smokes'},ppAlcohol:{a:'save-habit',k:'alcohol'},ppSport:{a:'save-habit',k:'sport'},ppSleep:{a:'save-habit',k:'sleep_hours'}};
        document.querySelectorAll('#'+Object.keys(ppMap).join(',#')).forEach(function(el){
            el.addEventListener('click',function(){
                var p=prompt('Новое значение:');if(!p)return;
                var m=ppMap[this.id],d={action:m.a};
                if(m.f){d.field=m.f;d.value=p;}
                else{d.habit_key=m.k;d.value=p;}
                apiPost('/health.php',d).then(function(r){if(r.ok){showSaved('Сохранено!');loadPassport();}});
            });
        });
    });
}

function loadSettings(){
    var h='';
    h+='<div class="section-lbl">Профиль</div>';
    h+='<div class="settings-row"><span>Имя</span><span class="settings-val"><?=htmlspecialchars($user['name'])?></span></div>';
    h+='<div class="settings-row"><span>Телефон</span><span class="settings-val"><?=htmlspecialchars($user['phone']?:'Не указан')?></span></div>';
    var subDays=<?=$subDaysLeft?>;
    h+='<div class="settings-row"><span>📅 Подписка</span><span class="settings-val" style="font-size:1rem;font-weight:800;'+(subDays>0?(subDays<7?'color:var(--rose)':'color:var(--green)'):'color:var(--muted)')+'">'+(subDays>0?subDays:'—')+'</span></div>';

    h+='<div class="section-lbl">Возможности тарифа</div>';
    h+='<div class="settings-row"><span>🔴 Напоминания о контроле</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Сегодня»</span></div>';
    h+='<div class="settings-row"><span>❤️ Трекер давления</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Сегодня»</span></div>';
    h+='<div class="settings-row"><span>📓 Дневник здоровья</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Дневник»</span></div>';
    h+='<div class="settings-row"><span>🩺 План обследований</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Обследования»</span></div>';
    h+='<div class="settings-row"><span>📚 Материалы и рекомендации</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Материалы»</span></div>';
    h+='<div style="font-size:.68rem;color:var(--muted);margin-bottom:12px;text-align:center"><a href="pay.php" style="color:var(--accent)">Управление подпиской →</a></div>';

    h+='<div class="section-lbl">Реферальная ссылка</div>';
    h+='<div class="settings-row"><code style="font-size:.68rem;color:var(--accent)">https://renovavia.ru/register?ref=<?=htmlspecialchars($user['ref_code'])?></code><span class="settings-val" id="refCopyBtn" style="cursor:pointer">Скопировать</span></div>';

<?php
$cLabels = ['personal'=>'Согласие на обработку ПДн (регистрация на сайте)','health'=>'Согласие на обработку медицинских данных','analytics'=>'Согласие на аналитические cookie','functional'=>'Согласие на функциональные cookie'];
$cIcons = ['personal'=>'📋','health'=>'🏥','analytics'=>'📊','functional'=>'⚙️'];
$cStmt = db()->prepare('SELECT consent_type, granted_at, revoked_at, ip FROM consents WHERE user_id = ? AND granted_at IS NOT NULL ORDER BY granted_at DESC');
$cStmt->execute([$userId]);
$cRows = $cStmt->fetchAll();
$cLatest = [];
foreach ($cRows as $cr) {
    $ct = $cr['consent_type'];
    if (!isset($cLatest[$ct])) $cLatest[$ct] = $cr;
}
$hasConsents = !empty($cLatest);
?>
    h+='<div class="section-lbl">Согласия</div>';
<?php if ($hasConsents): ?>
<?php foreach ($cLatest as $ct => $cr):
    $active = $cr['revoked_at'] === null;
    $dt = strtotime($cr['granted_at']);
    $dStr = date('d.m.Y', $dt);
    $tStr = date('H:i', $dt);
    $label = $cLabels[$ct] ?? $ct;
    $icon = $cIcons[$ct] ?? '📋';
    $statusClr = $active ? 'var(--green)' : 'var(--muted)';
    $statusTxt = $active ? 'Действует' : 'Отозвано';
?>
    h+='<div class="consent-row">';
    h+='<div class="consent-main"><span class="consent-icon"><?=$icon?></span><span class="consent-label"><?=htmlspecialchars($label)?></span></div>';
    h+='<div class="consent-meta"><span><?=$dStr?></span><span><?=$tStr?></span><?php if($cr['ip']){?><span class="consent-ip"><?=htmlspecialchars($cr['ip'])?></span><?php }?><span style="color:<?=$statusClr?>;font-weight:600"><?=$statusTxt?></span></div>';
    h+='</div>';
<?php endforeach; ?>
<?php else: ?>
    h+='<div style="font-size:.72rem;color:var(--muted);padding:8px 0">Согласия не найдены</div>';
<?php endif; ?>

    h+='<div class="section-lbl">Двухфакторная аутентификация (2FA)</div>';
    h+='<div id="totp-settings">';
<?php if ($user['totp_enabled']??0): ?>
    h+='<div class="settings-row"><span>Статус</span><span class="settings-val" style="color:var(--green)">Включена</span></div>';
    h+='<div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap"><button class="primary-btn" id="btn-totp-switch" style="font-size:.75rem">Переключить ключ</button><button class="danger-btn" id="btn-totp-disable-show" style="font-size:.75rem">Отключить 2FA</button></div>';
<?php else: ?>
    h+='<div style="font-size:.75rem;color:var(--muted);margin-bottom:8px">Используйте приложение-аутентификатор (Google Authenticator, Authy) для повышения безопасности входа.</div>';
    h+='<div style="margin-top:4px"><button class="primary-btn" id="btn-totp-setup" style="font-size:.75rem">Настроить 2FA</button></div>';
<?php endif; ?>
    h+='</div>';
    h+='<div id="totp-setup-area" style="display:none;background:var(--surface2);border-radius:12px;padding:16px;margin:8px 0">';
    h+='<div style="font-size:.75rem;color:var(--muted);margin-bottom:12px">Отсканируйте QR-код в приложении-аутентификаторе и введите код для подтверждения.</div>';
    h+='<div id="totp-qr" style="margin:12px 0;text-align:center"></div>';
    h+='<p id="totp-secret-text" style="font-size:.65rem;color:var(--muted);text-align:center;word-break:break-all"></p>';
    h+='<div style="margin:8px auto;max-width:160px"><input type="text" id="inp-totp-code" placeholder="6-значный код" maxlength="6" autocomplete="off" style="width:100%;padding:10px;text-align:center;letter-spacing:4px;font-size:1.1rem;border-radius:8px;border:1px solid var(--border);background:var(--bg);color:var(--text);box-sizing:border-box"></div>';
    h+='<div id="totp-backup-codes" style="display:none;margin-top:12px;padding:12px;background:#fff3cd;border-radius:8px;border:1px solid #ffc107">';
    h+='<div style="font-weight:700;color:#856404;margin-bottom:8px;font-size:.82rem">⚠️ Резервные коды для входа (сохраните их)</div>';
    h+='<div id="totp-backup-list" style="font-family:monospace;font-size:.8rem;color:#333;line-height:1.8;display:grid;grid-template-columns:1fr 1fr;gap:2px 12px"></div>';
    h+='<div style="font-size:.65rem;color:#856404;margin-top:8px">Каждый код можно использовать только один раз. Храните их в надёжном месте.</div></div>';
    h+='<div style="text-align:center;margin-top:8px"><button class="primary-btn" id="btn-totp-confirm" style="font-size:.82rem">Подтвердить и включить</button><button class="secondary-btn" id="btn-totp-cancel" style="font-size:.82rem;margin-left:8px">Отмена</button></div>';
    h+='</div>';
    h+='<div id="totp-disable-area" style="display:none;margin:8px 0;max-width:160px">';
    h+='<div style="font-size:.72rem;color:var(--muted);margin-bottom:6px">Введите код для отключения</div>';
    h+='<input type="text" id="inp-totp-disable-code" placeholder="6-значный код" maxlength="6" autocomplete="off" style="width:100%;padding:10px;text-align:center;letter-spacing:4px;font-size:1.1rem;border-radius:8px;border:1px solid var(--border);background:var(--bg);color:var(--text);box-sizing:border-box">';
    h+='<div style="margin-top:8px"><button class="danger-btn" id="btn-totp-disable-do" style="font-size:.75rem">Отключить 2FA</button></div>';
    h+='</div>';

    h+='<div class="sett-i" id="settRemind"><div class="sett-ic">🔔</div><div class="sett-info"><div class="sett-nm">Напоминания</div><div class="sett-desc">Ежедневные уведомления об измерении давления</div></div><div class="sett-tgl" id="tglRemind"><span class="tgl-off">Выкл</span></div></div>';
    h+='<div class="sett-i" id="settUnits"><div class="sett-ic">⚙️</div><div class="sett-info"><div class="sett-nm">Единицы измерения</div><div class="sett-desc">Система единиц</div></div><div class="sett-tgl">Метрическая</div></div>';
    h+='<div class="sett-i" id="settExport"><div class="sett-ic">📤</div><div class="sett-info"><div class="sett-nm">Экспорт данных</div><div class="sett-desc">Скачать все данные о здоровье</div></div><div class="sett-tgl" style="font-size:.7rem;color:var(--protect);cursor:pointer">Скачать</div></div>';

    h+='<div class="section-lbl" style="color:var(--rose)">Опасная зона</div>';
    h+='<div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap"><button class="danger-btn" id="revokeHealthBtn">Отозвать согласие на медданные</button><button class="danger-btn" id="deleteAccountBtn">Удалить аккаунт</button></div>';

    document.getElementById('settingsContent').innerHTML=h;

    document.getElementById('refCopyBtn').addEventListener('click',function(){
        navigator.clipboard.writeText('https://renovavia.ru/register?ref=<?=$user['ref_code']?>');
        this.textContent='Скопировано!';
        var self=this;setTimeout(function(){self.textContent='Скопировать';},2000);
    });
    document.getElementById('revokeHealthBtn').addEventListener('click',function(){
        if(confirm('Отозвать согласие на обработку медицинских данных?')){fetch('/consent-api.php?action=revoke',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({types:['health'],csrf:CSRF})}).then(function(r){return r.json()}).then(function(d){alert(d.ok?'Согласие отозвано.':d.error||'Ошибка')});}
    });
    document.getElementById('deleteAccountBtn').addEventListener('click',function(){
        var c=prompt('Для удаления аккаунта введите слово УДАЛИТЬ:');
        if(c==='УДАЛИТЬ'){if(confirm('Все данные будут уничтожены.')){fetch('/consent-api.php?action=revoke',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({types:['personal','health'],csrf:CSRF})}).then(function(r){return r.json()}).then(function(d){if(d.ok){document.cookie='rv_auth=;path=/;max-age=0';location.href='/index.html';}});}}
    });
    document.getElementById('settingsContent').addEventListener('click',function(e){
        var id=e.target.id;
        if(id==='btn-totp-setup'||id==='btn-totp-switch')totpSetup();
        else if(id==='btn-totp-confirm')totpConfirm();
        else if(id==='btn-totp-cancel')totpCancel();
        else if(id==='btn-totp-disable-show')totpShowDisable();
        else if(id==='btn-totp-disable-do')totpDisable();
    });
}

function loadExams(){
    apiPost('/health.php',{action:'get-habits'}).then(function(habits){
        var h='';
        h+='<div class="section-lbl">План обследований</div>';
        var exams=[
            {key:'blood',name:'Общий анализ крови',freq:'Ежегодно',done:'2026-01-15',next:'2027-01-15',urgent:false},
            {key:'biochim',name:'Биохимия крови (глюкоза, холестерин)',freq:'Ежегодно',done:'2026-01-15',next:'2027-01-15',urgent:false},
            {key:'ekg',name:'ЭКГ',freq:'Ежегодно',done:'2025-11-20',next:'2026-11-20',urgent:true},
            {key:'pressure',name:'Измерение давления',freq:'Ежедневно',done:'Сегодня',next:'Завтра',urgent:false},
            {key:'vision',name:'Проверка зрения',freq:'Раз в 2 года',done:'2025-03-10',next:'2027-03-10',urgent:false},
        ];
        var exm=habits.habits||{};
        exams.forEach(function(e){
            var saved=exm['exam_'+e.key];
            if(saved){e.done=saved;}
            h+='<div class="exam-i'+(e.urgent?' urgent':'')+'" id="exam-'+e.key+'">';
            h+='<div class="exam-info"><div class="exam-nm">'+esc(e.name)+'</div><div class="exam-freq">'+esc(e.freq)+'</div></div>';
            h+='<div class="exam-dates"><div class="exam-next">Предыдущее: <b>'+esc(e.done)+'</b></div><div class="exam-next'+(e.urgent?' urgent':'')+'">Следующее: <b>'+esc(e.next)+'</b></div></div>';
            h+='</div>';
        });
        document.getElementById('examsContent').innerHTML=h;
        exams.forEach(function(e){
            var el=document.getElementById('exam-'+e.key);
            if(el)el.addEventListener('click',function(){
                var p=prompt('Дата последнего обследования (ГГГГ-ММ-ДД):');
                if(!p)return;
                apiPost('/health.php',{action:'save-exam',exam_key:e.key,value:p}).then(function(r){
                    if(r.ok){showSaved('Сохранено!');loadExams();}
                    else{showSaved('Ошибка: '+r.error);}
                });
            });
        });
    });
}

function loadMedications(){
    apiPost('/health.php',{action:'meds-json'}).then(function(d){
        var h='';
        h+='<div class="section-lbl">Лекарства и напоминания</div>';
        var meds=d.medications||[];
        meds.forEach(function(m){
            h+='<div class="med-i" data-medid="'+m.id+'">';
            h+='<div class="med-ic">💊</div>';
            h+='<div class="med-info"><div class="med-nm">'+esc(m.name)+'</div>';
            h+='<div class="med-doses">'+esc(m.dose||'')+', '+esc(m.frequency||'')+'</div></div>';
            h+='<div class="med-chk'+(m.taken?' done':'')+'" title="Отметить приём">'+(m.taken?'✓':'')+'</div>';
            h+='</div>';
        });
        h+='<div class="add-row" style="display:flex;gap:6px;margin-top:10px;flex-wrap:wrap">';
        h+='<input type="text" class="add-input" id="addMedName" placeholder="Название" style="flex:2;min-width:120px">';
        h+='<input type="text" class="add-input" id="addMedDose" placeholder="Дозировка" style="flex:1;min-width:70px">';
        h+='<input type="text" class="add-input" id="addMedFreq" placeholder="Каждый день" style="flex:1;min-width:80px">';
        h+='<button class="add-btn" id="addMedBtn" style="background:var(--protect)">Добавить</button>';
        h+='</div>';
        document.getElementById('medicationsContent').innerHTML=h;
        document.querySelectorAll('.med-chk').forEach(function(c){
            c.addEventListener('click',function(){
                var medId=parseInt(this.parentNode.getAttribute('data-medid'));
                apiPost('/health.php',{action:'med-take',medication_id:medId}).then(function(r){if(r.ok)loadMedications();});
            });
        });
        var amb=document.getElementById('addMedBtn');
        if(amb)amb.addEventListener('click',function(){
            var nm=document.getElementById('addMedName').value.trim();
            var dose=document.getElementById('addMedDose').value.trim();
            var freq=document.getElementById('addMedFreq').value.trim();
            if(!nm)return;
            apiPost('/health.php',{action:'med-add',name:nm,dose:dose,frequency:freq}).then(function(r){if(r.ok)loadMedications();});
        });
    });
}

function loadCalendar(){
    api('history&days=31').then(function(d){
        var today=new Date();
        var y=today.getFullYear(),m=today.getMonth();
        var firstDay=new Date(y,m,1).getDay();
        if(firstDay===0)firstDay=7;
        var daysInMonth=new Date(y,m+1,0).getDate();
        var dataByDate={};
        if(d.pressure) d.pressure.forEach(function(p){var dt=p.date;if(!dataByDate[dt])dataByDate[dt]={};dataByDate[dt].pressure=true;dataByDate[dt].pVal=p.systolic+'/'+p.diastolic;});
        if(d.wellbeing) d.wellbeing.forEach(function(w){var dt=w.date;if(!dataByDate[dt])dataByDate[dt]={};dataByDate[dt].wellbeing=true;});
        if(d.weight) d.weight.forEach(function(w){var dt=w.date;if(!dataByDate[dt])dataByDate[dt]={};dataByDate[dt].weight=w.weight;});
        var h='';
        h+='<div class="section-lbl">'+today.toLocaleDateString('ru-RU',{month:'long',year:'numeric'})+'</div>';
        h+='<div class="cal-grid" style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;text-align:center">';
        var wd=['Пн','Вт','Ср','Чт','Пт','Сб','Вс'];
        wd.forEach(function(d2){h+='<div style="font-size:.65rem;padding:4px 0;color:var(--muted);font-weight:600">'+d2+'</div>';});
        for(var i=1;i<firstDay;i++)h+='<div></div>';
        var mm=String(m+1).padStart(2,'0');
        for(var day=1;day<=daysInMonth;day++){
            var isToday=day===today.getDate();
            var dd=String(day).padStart(2,'0');
            var dateKey=y+'-'+mm+'-'+dd;
            var info=dataByDate[dateKey];
            var hasData=!!info;
            var cls='cal-d';
            if(isToday)cls+=' today';
            if(hasData)cls+=' has';
            if(info&&info.pressure&&info.wellbeing)cls+=' full';
            else if(info&&info.pressure)cls+=' p';
            else if(info&&info.wellbeing)cls+=' w';
            h+='<div class="'+cls+'" data-date="'+dateKey+'"><span class="cal-num">'+day+'</span>';
            if(hasData)h+='<span class="cal-dot"></span>';
            h+='</div>';
        }
        h+='</div>';
        document.getElementById('calendarContent').innerHTML=h;
        var popup=document.getElementById('calPopup')||function(){
            var p=document.createElement('div');
            p.id='calPopup';p.style.cssText='display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:var(--card);border-radius:14px;padding:20px;z-index:9999;box-shadow:0 8px 40px rgba(0,0,0,.2);min-width:240px;max-width:90vw;font-size:.85rem';
            document.body.appendChild(p);return p;
        }();
        document.querySelectorAll('.cal-d.has,.cal-d.p,.cal-d.w').forEach(function(el){
            el.addEventListener('click',function(){
                var dt=this.getAttribute('data-date');
                var info=dataByDate[dt];
                if(!info)return;
                var html='<div style="font-weight:700;margin-bottom:10px;font-size:.9rem">'+dt+'</div>';
                if(info.pressure)html+='<div style="margin:4px 0">❤️ Давление: '+info.pVal+'</div>';
                if(info.wellbeing)html+='<div style="margin:4px 0">🙂 Самочувствие: отмечено</div>';
                if(info.weight)html+='<div style="margin:4px 0">⚖️ Вес: '+info.weight+' кг</div>';
                html+='<div style="margin-top:12px;text-align:center"><button class="add-btn" id="closeCalPopup" style="background:var(--protect)">Закрыть</button></div>';
                popup.innerHTML=html;popup.style.display='block';
                document.getElementById('closeCalPopup').addEventListener('click',function(){popup.style.display='none';});
            });
        });
        function calClose(e){if(e.target.id!=='calPopup'&&!e.target.closest('#calPopup')&&!e.target.closest('.cal-d'))popup.style.display='none';}
        document.removeEventListener('click',calClose);document.addEventListener('click',calClose);
    });
}

var _firstSection=true;
function loadFirstSection(){
    var hash=window.location.hash.replace('#','');
    if(hash&&document.getElementById('sec-'+hash)){showSection(hash);}
    else{var preferred='today';showSection(preferred);}
    _firstSection=false;
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',loadFirstSection);
else loadFirstSection();
function totpPost(a,b){b.csrf=CSRF;return fetch('/monitoring-api.php?action='+a,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':CSRF},credentials:'same-origin',body:new URLSearchParams(b).toString()}).then(function(r){if(!r.ok)return r.json().catch(function(){return{error:'HTTP '+r.status}});return r.json();}).catch(function(e){return{error:'Ошибка сети'}});}
function totpSetup(){totpPost('totp-setup',{}).then(function(r){if(!r.ok){alert(r.error);return;}document.getElementById('totp-setup-area').style.display='block';document.getElementById('totp-qr').innerHTML='<img src="'+r.qr_url+'" alt="QR" style="max-width:180px;border-radius:8px">';document.getElementById('totp-secret-text').textContent=''+r.secret;document.getElementById('totp-settings').innerHTML='';var bc=r.backup_codes;if(bc&&bc.length){var el=document.getElementById('totp-backup-codes');var lst=document.getElementById('totp-backup-list');lst.innerHTML='';for(var i=0;i<bc.length;i++){lst.innerHTML+='<div style="padding:2px 8px;background:#fff;border-radius:4px">'+bc[i].replace(/(.{4})/g,'$1-').slice(0,-1)+'</div>'}el.style.display='block'}});}
function totpShowBackupModal(codes){var m=document.createElement('div');m.id='totp-modal';m.style.cssText='position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:9999;display:flex;align-items:center;justify-content:center';var b=document.createElement('div');b.style.cssText='background:#fff;border-radius:16px;padding:32px;max-width:440px;width:90%;box-shadow:0 8px 32px rgba(0,0,0,0.3);text-align:center';b.innerHTML='<div style="font-size:1.2rem;font-weight:700;color:#d32f2f;margin-bottom:8px">\u26a0\ufe0f 2FA \u0432\u043a\u043b\u044e\u0447\u0435\u043d\u0430!</div><div style="font-size:.85rem;color:#555;margin-bottom:16px">\u0421\u043e\u0445\u0440\u0430\u043d\u0438\u0442\u0435 \u0440\u0435\u0437\u0435\u0440\u0432\u043d\u044b\u0435 \u043a\u043e\u0434\u044b. \u041e\u043d\u0438 \u043d\u0443\u0436\u043d\u044b, \u0435\u0441\u043b\u0438 \u043f\u043e\u0442\u0435\u0440\u044f\u0435\u0442\u0435 \u0434\u043e\u0441\u0442\u0443\u043f \u043a \u043f\u0440\u0438\u043b\u043e\u0436\u0435\u043d\u0438\u044e-\u0430\u0443\u0442\u0435\u043d\u0442\u0438\u0444\u0438\u043a\u0430\u0442\u043e\u0440\u0443.</div><div style="font-family:monospace;font-size:.9rem;color:#333;line-height:2;background:#fff8e1;border-radius:8px;padding:12px;margin-bottom:16px;display:grid;grid-template-columns:1fr 1fr;gap:2px 12px">';for(var i=0;i<codes.length;i++){b.innerHTML+='<div style="padding:4px 8px;background:#fff;border-radius:4px;font-weight:600">'+codes[i].replace(/(.{4})/g,'$1-').slice(0,-1)+'</div>'}b.innerHTML+='</div><div style="font-size:.75rem;color:#888;margin-bottom:16px">\u041a\u0430\u0436\u0434\u044b\u0439 \u043a\u043e\u0434 \u043c\u043e\u0436\u043d\u043e \u0438\u0441\u043f\u043e\u043b\u044c\u0437\u043e\u0432\u0430\u0442\u044c \u0442\u043e\u043b\u044c\u043a\u043e \u043e\u0434\u0438\u043d \u0440\u0430\u0437.</div><button class="primary-btn" id="btn-totp-saved" style="font-size:.9rem">\u042f \u0441\u043e\u0445\u0440\u0430\u043d\u0438\u043b(\u0430) \u043a\u043e\u0434\u044b</button>';m.appendChild(b);document.body.appendChild(m);document.getElementById('btn-totp-saved').addEventListener('click',function(){document.body.removeChild(m);location.reload();});}
function totpConfirm(){var c=document.getElementById('inp-totp-code').value.trim();if(!c||c.length!==6){alert('Введите 6-значный код');return;}totpPost('totp-enable',{code:c}).then(function(r){if(r.ok){alert('2FA включена!');location.reload()}else alert(r.error);});}
function totpCancel(){document.getElementById('totp-setup-area').style.display='none';document.getElementById('inp-totp-code').value='';}
function totpShowDisable(){document.getElementById('totp-disable-area').style.display='block';document.getElementById('totp-setup-area').style.display='none';}
function totpDisable(){var c=document.getElementById('inp-totp-disable-code').value.trim();if(!c||c.length!==6){alert('Введите 6-значный код');return;}totpPost('totp-disable',{code:c}).then(function(r){if(r.ok){alert('2FA отключена');location.reload();}else alert(r.error);});}
</script>
</body>
</html>