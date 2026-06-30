<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
require_once __DIR__ . '/lib.php';
try { rvSessionStart(); } catch (Throwable $e) { die('rvSessionStart: ' . $e->getMessage()); }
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

if (!$userId) {
    $tokenUid = verifyAuthToken();
    if ($tokenUid) {
        $userId = $tokenUid;
        $_SESSION['uid'] = $userId;
    }
}

if (!$userId) {
    $uid = $_SESSION['uid'] ?? 0;
    if ($uid) { $s = db()->prepare('SELECT id FROM users WHERE id = ? AND active = 1'); $s->execute([$uid]); $user = $s->fetch() ?: []; }
    $userId = ($user['id'] ?? 0) ?: 0;
}

$user = [];
if ($userId) {
    $s = db()->prepare('SELECT id, name, email, phone, role, mode, route, current_level, day_number, streak_days, verified, badges, ref_code, stroke_date FROM users WHERE id = ? AND active = 1');
    $s->execute([$userId]);
    $user = $s->fetch() ?: [];
    if ($user) { auditLog('read', $userId, 'users', $userId, 'self', 'consent', ['scope' => 'cabinet_me']); }
}

if (!$user) {
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
    header('Location: /login.html');
    exit;
}

// Self-contained setup: save stroke date directly, no recovery.php AJAX needed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'setup') {
    if (!verifyCsrf()) { header('Location: /me.php'); exit; }
    $skip = ($_POST['skip'] ?? '') === '1';
    $strokeDate = trim($_POST['stroke_date'] ?? '');
    if ($skip) {
        $strokeDate = date('Y-m-d');
    }
    if ($strokeDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $strokeDate) && strtotime($strokeDate) <= time()) {
        $dayNumber = max(1, (int)floor((time() - strtotime($strokeDate)) / 86400) + 1);
        db()->prepare('UPDATE users SET stroke_date = ?, day_number = ? WHERE id = ?')
            ->execute([$strokeDate, $dayNumber, $user['id']]);
        $user['stroke_date'] = $strokeDate;
        $user['day_number'] = $dayNumber;
    }
    // Redirect to clean URL (PRG pattern)
    header('Location: /me.php?welcome=1');
    exit;
}

if ($user['role'] === 'patient' && $user['route'] === null) {
    header('Location: /route-detect.php');
    exit;
}

if ($user['role'] === 'healthy') {
    header('Location: /health.php');
    exit;
}
if ($user['role'] === 'relative') {
    header('Location: /monitoring.php');
    exit;
}
if ($user['role'] !== 'patient') {
    header('Location: /index.html');
    exit;
}

$route = $user['route'];
$routeNames = ['A_light'=>'А Лёгкое','B_motor'=>'Б Двигательное','C_speech'=>'В Речевое','D_cognitive'=>'Г Когнитивное','E_complex'=>'Д Комплексное'];
$routeIcons = ['A_light'=>'🪶','B_motor'=>'🦵','C_speech'=>'🗣','D_cognitive'=>'🧠','E_complex'=>'🔄'];
$csrf = generateStatelessCsrf()['token'];

// If stroke_date not set, render setup form directly (no JS dependency)
if (empty($user['stroke_date'])) {
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Начать маршрут — RenovaVia</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'PT Sans',sans-serif;background:#f7f5f2;color:#1a1a2e;min-height:100vh;display:flex;justify-content:center;align-items:center;padding:20px}
.ob-wrap{max-width:480px;width:100%}
.ob-logo{font-family:'PT Serif',serif;font-size:1.3rem;font-weight:700;color:#1b998b;margin-bottom:20px;text-align:center}
.ob-logo span{color:#c8a84e}
.ob-progress{display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:24px}
.ob-dot{width:10px;height:10px;border-radius:50%;background:#e8e6e1;transition:all .2s}
.ob-dot.done{background:#1b998b}
.ob-dot.now{background:#2ED3A5;width:12px;height:12px}
.ob-card{padding:32px 28px;border-radius:16px;background:#fff;border:1px solid #e8e6e1;box-shadow:0 4px 24px rgba(0,0,0,.04)}
.ob-step-lbl{font-size:.72rem;font-weight:700;color:#2ED3A5;letter-spacing:1px;text-transform:uppercase;margin-bottom:8px}
.ob-title{font-family:'PT Serif',serif;font-size:1.3rem;font-weight:700;color:#1a1a2e;margin-bottom:8px}
.ob-sub{font-size:.88rem;color:#7c8290;line-height:1.5;margin-bottom:20px}
.ob-input-grp{margin-bottom:20px}
.ob-input-lbl{font-size:.78rem;font-weight:600;color:#1a1a2e;margin-bottom:6px;display:block}
input[type=date]{padding:12px 14px;border-radius:10px;border:1px solid #e8e6e1;font-size:1rem;width:100%;font-family:'PT Sans',sans-serif;background:#f7f5f2;color:#1a1a2e;transition:border-color .15s}
input[type=date]:focus{outline:none;border-color:#1b998b}
.ob-btns{display:flex;gap:10px;align-items:center}
.btn-main{flex:1;background:#1b998b;color:#fff;border:none;padding:14px 28px;border-radius:10px;font-size:.95rem;font-weight:700;cursor:pointer;transition:background .15s}
.btn-main:hover{background:#168d7d}
.btn-skip{background:transparent;color:#7c8290;border:none;padding:14px 20px;border-radius:10px;font-size:.85rem;font-weight:600;cursor:pointer;transition:color .15s}
.btn-skip:hover{color:#1a1a2e}
.ob-note{font-size:.72rem;color:#7c8290;text-align:center;margin-top:14px;line-height:1.4;font-style:italic}
.ob-route-info{padding:12px 16px;border-radius:10px;background:rgba(27,153,139,.04);border:1px solid rgba(27,153,139,.1);margin-bottom:20px;font-size:.82rem;color:#1a1a2e}
.ob-route-info b{color:#1b998b}
</style>
</head>
<body>
<div class="ob-wrap">
<div class="ob-logo"><img src="logo-56.png" alt="" style="width:28px;height:28px;margin-right:8px;vertical-align:middle">Renova<span>Via</span></div>
<div class="ob-progress">
<div class="ob-dot done"></div>
<div class="ob-dot now"></div>
<div class="ob-dot"></div>
</div>
<div class="ob-card">
<div class="ob-step-lbl">Шаг 2 из 3</div>
<div class="ob-title">Когда произошёл инсульт?</div>
<div class="ob-sub">Это нужно для расчёта вашего дня пути. Дата не видна никому, кроме вас.</div>
<div class="ob-route-info">Ваш маршрут: <b><?=htmlspecialchars($routeNames[$user['route']] ?? '')?> <?=htmlspecialchars($routeIcons[$user['route']] ?? '')?></b></div>
<form method="POST" action="/me.php" id="setupForm">
<input type="hidden" name="action" value="setup">
<input type="hidden" name="csrf" value="<?=$csrf?>">
<div class="ob-input-grp">
<label class="ob-input-lbl" for="sd">Дата инсульта</label>
<input type="date" id="sd" name="stroke_date" max="<?=date('Y-m-d')?>">
</div>
<div class="ob-btns">
<button type="submit" class="btn-main" id="setupSubmit">Продолжить →</button>
<button type="submit" class="btn-skip" id="setupSkip" name="skip" value="1">Пропустить</button>
</div>
</form>
<div class="ob-note">Следующий шаг — ваша первая задача на сегодня</div>
</div>
<div class="ob-note" style="margin-top:16px">RenovaVia не заменяет консультацию врача и не оказывает медицинские услуги</div>
</div>
<script nonce="<?=$nonce?>">
document.getElementById('setupSubmit').addEventListener('click',function(e){
if(!document.getElementById('sd').value){e.preventDefault();alert('Укажите дату или нажмите «Пропустить»');}
});
</script>



</body>
</html>
<?php
exit;
}

$levelNames = [1=>'1 Первые шаги 🌱',2=>'2 Стабильность 🌿',3=>'3 Возвращение активности 🌳',4=>'4 Независимость 🌳',5=>'5 Новый маршрут 🌲',6=>'6 Новая жизнь 🌍'];
$subDaysLeft = 0;
$subSt = db()->prepare('SELECT expires_at FROM subscriptions WHERE user_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1');
$subSt->execute([$user['id']]);
$subRow = $subSt->fetch();
if ($subRow && $subRow['expires_at']) {
    $subDaysLeft = max(0, (int)floor((strtotime($subRow['expires_at']) - time()) / 86400));
}
$welcome = isset($_GET['welcome']) ? 1 : 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Кабинет — RenovaVia</title>
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<link rel="icon" type="image/svg+xml" href="favicon.svg?<?=time()?>" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<style nonce="<?=$nonce?>">
:root{--bg:#f7f5f2;--card:#ffffff;--text:#1a1a2e;--muted:#7c8290;--border:#e8e6e1;--accent:#1b998b;--accent-l:#2ED3A5;--gold:#c8a84e;--green:#22a55b;--sky:#0e8fcc;--rose:#d94466;--silver:#a8a8b8}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'PT Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
.cab-wrap{display:flex;min-height:100vh}
.cab-left{width:220px;background:var(--card);border-right:1px solid var(--border);padding:16px 0;flex-shrink:0;display:flex;flex-direction:column;position:fixed;top:0;left:0;bottom:0;z-index:10}
.cab-user{padding:14px 18px;border-bottom:1px solid var(--border);margin-bottom:8px}
.cab-user-name{font-size:.88rem;font-weight:700;color:var(--text)}
.cab-user-sub{font-size:.68rem;color:var(--muted);margin-top:2px}
.cab-user-streak{font-size:.68rem;color:var(--gold);font-weight:700;margin-top:4px}
.cab-menu{display:flex;flex-direction:column;gap:1px;flex:1}
.cab-menu-i{display:flex;align-items:center;gap:10px;padding:11px 18px;font-size:.82rem;font-weight:600;color:var(--muted);cursor:pointer;transition:all .15s;border-left:3px solid transparent}
.cab-menu-i:hover{background:rgba(27,153,139,.03);color:var(--text)}
.cab-menu-i.on{background:rgba(27,153,139,.06);color:var(--accent);font-weight:700;border-left-color:var(--accent)}
.cab-menu-i .mi{font-size:18px;flex-shrink:0;width:24px;text-align:center}
.cab-menu-sep{height:1px;background:var(--border);margin:8px 18px}
.cab-logout{padding:14px 18px;border-top:1px solid var(--border);font-size:.78rem;color:var(--rose);cursor:pointer;font-weight:600}
.cab-logout:hover{background:rgba(217,68,102,.03)}

.cab-right{flex:1;margin-left:220px;padding:28px 32px;max-width:800px}
.cab-section{display:none}
.cab-section.on{display:block}
.cab-title{font-family:'PT Serif',serif;font-size:1.2rem;font-weight:700;color:var(--text);margin-bottom:16px;text-align:center}

.card{padding:14px;border-radius:12px;background:var(--card);border:1px solid var(--border);transition:all .15s}
.card:hover{border-color:var(--accent)}
.idx{display:flex;align-items:center;gap:16px;padding:18px;border-radius:14px;background:var(--card);border:1px solid var(--border);margin-bottom:14px}
.idx-num{font-size:2.4rem;font-weight:800;color:var(--accent);line-height:1}
.idx-of{font-size:.88rem;color:var(--muted);font-weight:600}
.idx-bar{flex:1;height:10px;background:var(--border);border-radius:5px;overflow:hidden}
.idx-fill{height:100%;border-radius:5px;background:linear-gradient(90deg,var(--accent),var(--accent-l))}
.idx-trend{font-size:.78rem;font-weight:700}
.risk{display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;margin-bottom:12px;font-size:.82rem;font-weight:700}
.risk.ok{background:rgba(34,165,91,.03);border:1px solid rgba(34,165,91,.1);color:var(--green)}
.risk.warn{background:rgba(200,168,78,.03);border:1px solid rgba(200,168,78,.1);color:var(--gold)}
.risk.attn{background:rgba(14,143,204,.03);border:1px solid rgba(14,143,204,.1);color:var(--sky)}
.micro{padding:10px 14px;border-radius:10px;background:rgba(200,168,78,.03);border:1px solid rgba(200,168,78,.08);margin-bottom:12px;font-size:.78rem;color:var(--gold);line-height:1.4}
.micro b{color:var(--gold)}
.nextstep{padding:10px 14px;border-radius:10px;background:rgba(14,143,204,.03);border:1px solid rgba(14,143,204,.08);margin-bottom:12px;font-size:.78rem;color:var(--sky);line-height:1.4}
.nextstep b{color:var(--sky)}

.todo-t{font-size:.68rem;font-weight:700;color:var(--muted);letter-spacing:.5px;text-transform:uppercase;margin-bottom:8px}
.todo-i{display:flex;align-items:flex-start;gap:8px;padding:8px 12px;border-radius:8px;margin-bottom:5px;background:var(--card);border:1px solid var(--border);cursor:pointer;transition:all .15s}
.todo-i:hover{border-color:var(--accent)}
.todo-i.done{border-color:rgba(34,165,91,.12);background:rgba(34,165,91,.02)}
.todo-chk{width:20px;height:20px;border-radius:6px;border:2px solid var(--border);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:9px;color:transparent;margin-top:1px;transition:all .15s}
.todo-i.done .todo-chk{border-color:var(--green);background:rgba(34,165,91,.08);color:var(--green)}
.todo-name{font-size:.78rem;color:var(--text);line-height:1.3}
.todo-i.done .todo-name{text-decoration:line-through;color:var(--muted)}
.todo-why{font-size:.65rem;color:var(--accent);font-style:italic;margin-top:1px}
.todo-rem{font-size:.72rem;color:var(--accent);font-weight:700;margin-top:8px}

.weekly{padding:14px;border-radius:12px;background:var(--card);border:1px solid var(--border);margin-bottom:14px}
.weekly-t{font-size:.68rem;font-weight:700;color:var(--muted);letter-spacing:.5px;text-transform:uppercase;margin-bottom:8px}
.weekly-row{display:flex;align-items:center;gap:8px;font-size:.72rem;margin-bottom:3px}
.weekly-chk{color:var(--green);font-weight:700}
.weekly-unchk{color:var(--muted)}
.weekly-pct{font-size:.82rem;font-weight:700;color:var(--accent);margin-top:6px}

.lm-i{display:flex;align-items:center;gap:10px;margin-bottom:8px;padding:10px 14px;border-radius:10px;background:var(--card);border:1px solid var(--border);cursor:pointer;transition:all .15s}
.lm-i:hover{border-color:var(--accent)}
.lm-i.chk{border-color:rgba(27,153,139,.12);background:rgba(27,153,139,.02)}
.lm-box{width:22px;height:22px;border-radius:6px;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:10px;color:transparent;transition:all .15s}
.lm-i.chk .lm-box{border-color:var(--accent);background:rgba(27,153,139,.06);color:var(--accent)}
.lm-txt{font-size:.82rem;color:var(--text)}
.lm-i.chk .lm-txt{color:var(--accent);font-weight:600;text-decoration:line-through}

.goal-i{display:flex;align-items:center;gap:8px;margin-bottom:8px;padding:10px 14px;border-radius:10px;background:var(--card);border:1px solid var(--border);cursor:pointer}
.goal-i:hover{border-color:var(--accent)}
.goal-ic{font-size:.92rem;flex-shrink:0}
.goal-nm{font-size:.78rem;color:var(--text);flex:1}
.goal-bar{height:4px;background:var(--border);border-radius:2px;overflow:hidden;margin-top:3px}
.goal-fill{height:100%;border-radius:2px;background:var(--accent)}
.goal-pct{font-size:.68rem;color:var(--accent);font-weight:700;min-width:40px;text-align:right;cursor:text;padding:2px 4px;border-radius:4px}
.analysis-i{display:flex;align-items:center;gap:8px;padding:7px 8px;border-radius:6px;border-bottom:1px solid var(--border)}
.analysis-i:last-child{border-bottom:none}
.analysis-ic{font-size:16px;flex-shrink:0}
.analysis-nm{font-size:.72rem;font-weight:600;color:var(--text)}
.analysis-dt{font-size:.6rem;color:var(--muted)}

.goal-pct:hover{background:rgba(27,153,139,.08)}
.goal-del{font-size:.72rem;color:var(--rose);cursor:pointer;font-weight:600}

.story-list{position:relative}
.story-list::before{content:'';position:absolute;left:16px;top:8px;bottom:8px;width:2px;background:var(--border);border-radius:2px}
.story-date{font-size:.6rem;font-weight:700;color:var(--muted);letter-spacing:.3px;text-transform:uppercase;padding:8px 0 4px 40px;position:relative}
.story-date::before{content:'';position:absolute;left:12px;top:50%;width:10px;height:10px;border-radius:50%;background:var(--accent);transform:translateY(-50%)}
.story-i{display:flex;gap:8px;padding:5px 8px 5px 36px;position:relative}
.story-i:hover{background:rgba(27,153,139,.03);border-radius:6px}
.story-i::before{content:'';position:absolute;left:14px;top:50%;width:6px;height:6px;border-radius:50%;background:var(--border);transform:translateY(-50%)}
.story-i:last-child{margin-bottom:0}
.story-t{font-size:.75rem;color:var(--text);line-height:1.4;flex:1}
.story-s{font-size:.65rem;color:var(--muted);line-height:1.3;margin-top:1px}
.story-ic{font-size:14px;flex-shrink:0;margin-top:1px}

.path-level{display:flex;align-items:center;gap:12px;padding:16px;border-radius:12px;margin-bottom:10px;border:1px solid var(--border)}
.path-level.done{background:rgba(34,165,91,.03);border-color:rgba(34,165,91,.1)}
.path-level.current{background:rgba(27,153,139,.03);border-color:rgba(27,153,139,.12)}
.path-level.locked{background:var(--card);opacity:.5}
.path-lv-icon{font-size:28px;flex-shrink:0}
.path-lv-name{font-size:.88rem;font-weight:700}
.path-lv-sub{font-size:.68rem;color:var(--muted);margin-top:2px}

.add-input{flex:1;padding:8px 12px;border-radius:8px;border:1px solid var(--border);font-size:.78rem;font-family:'PT Sans',sans-serif;background:var(--bg)}
.add-btn{padding:8px 14px;border-radius:8px;background:var(--accent);color:#fff;font-size:.78rem;font-weight:700;border:none;cursor:pointer}
.form-section{padding:14px;border-radius:12px;background:var(--card);border:1px solid var(--border);margin-bottom:12px}
.form-ttl{font-size:.68rem;font-weight:700;color:var(--muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px}
.saved-entries{margin-bottom:10px}
.saved-entry{font-size:.78rem;color:var(--text);padding:6px 10px;background:var(--bg);border-radius:8px;margin-bottom:4px;display:flex;align-items:center;gap:8px}
.saved-time{color:var(--muted);font-size:.72rem;min-width:40px}
.chart-box{position:relative;background:var(--card);border:1px solid var(--border);border-radius:12px;padding:18px;margin-bottom:14px}
.chart-empty{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);color:var(--muted);font-size:.78rem;text-align:center}
.form-inline{display:flex;gap:6px;align-items:end;flex-wrap:wrap}
.form-fld{display:flex;flex-direction:column;gap:2px}
.form-lbl{font-size:.58rem;color:var(--muted);font-weight:600}
.form-input{padding:8px 10px;border-radius:8px;border:1px solid var(--border);font-size:.82rem;font-family:'PT Sans',sans-serif;background:var(--bg);color:var(--text);width:80px}
.form-input:focus{outline:none;border-color:var(--accent)}
.mood-row{display:flex;align-items:center;gap:6px;margin-bottom:6px;font-size:.72rem;color:var(--text)}
.mood-btns{display:flex;gap:4px}
.mood-btn{width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--bg);cursor:pointer;font-size:14px;display:flex;align-items:center;justify-content:center;transition:all .1s}
.mood-btn:hover{border-color:var(--accent)}
.mood-btn.on{border-color:var(--accent);background:rgba(27,153,139,.08)}
.add-row{display:flex;gap:6px;margin-top:10px}

.settings-row{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:6px;font-size:.78rem;color:var(--text)}
.settings-val{font-size:.72rem;color:var(--accent);font-weight:600}
.consent-row{padding:10px 14px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:6px}
.consent-main{display:flex;align-items:center;gap:8px;margin-bottom:4px}
.consent-icon{font-size:1rem}
.consent-label{font-size:.78rem;color:var(--text);font-weight:600}
.consent-meta{display:flex;align-items:center;gap:10px;font-size:.66rem;color:var(--muted);flex-wrap:wrap}
.consent-ip{font-family:monospace;font-size:.62rem;background:rgba(255,255,255,.06);padding:1px 5px;border-radius:3px}

.passport{text-align:left}
.pp-name{font-size:1.1rem;font-weight:800;color:var(--accent);margin-bottom:12px;text-align:center}
.pp-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:14px}
.pp-st{padding:8px;border-radius:8px;background:var(--card);border:1px solid var(--border)}
.pp-lbl{font-size:.55rem;color:var(--muted)}
.pp-val{font-size:.72rem;font-weight:700;color:var(--text)}
.pp-val.ac{color:var(--accent)}
.pp-val.gl{color:var(--gold)}
.pp-section{margin-bottom:16px}
.pp-section-title{font-size:.82rem;font-weight:700;color:var(--text);margin-bottom:8px;display:flex;align-items:center;gap:6px}
.pp-card{padding:12px;border-radius:10px;background:var(--card);border:1px solid var(--border);margin-bottom:8px;font-size:.78rem;color:var(--text)}
.pp-row{display:flex;align-items:center;justify-content:space-between;padding:6px 0}
.pp-row+.pp-row{border-top:1px solid var(--border)}
.pp-row-lbl{color:var(--muted);font-size:.7rem}
.pp-row-val{font-weight:600;font-size:.78rem}
.pp-index-ring{width:72px;height:72px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.3rem;font-weight:800;margin:0 auto 6px;border:4px solid var(--accent);color:var(--accent)}
.pp-index-ring.low{border-color:var(--rose);color:var(--rose)}
.pp-index-ring.mid{border-color:var(--gold);color:var(--gold)}
.pp-index-ring.high{border-color:var(--green);color:var(--green)}
.pp-subscores{display:grid;grid-template-columns:1fr 1fr 1fr;gap:4px;margin-top:8px}
.pp-sub{text-align:center;padding:6px;border-radius:6px;background:var(--bg)}
.pp-sub-val{font-size:.78rem;font-weight:700;color:var(--text)}
.pp-sub-lbl{font-size:.5rem;color:var(--muted);margin-top:2px}
.pp-mission-row{display:flex;align-items:center;gap:8px;padding:5px 0}
.pp-mission-row+.pp-mission-row{border-top:1px solid var(--border)}
.pp-ach-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px}
.pp-ach-item{padding:8px;border-radius:8px;background:var(--card);border:1px solid var(--border);display:flex;align-items:center;gap:6px}
.pp-ach-icon{font-size:1rem;flex-shrink:0}
.pp-ach-text{font-size:.65rem;font-weight:600;color:var(--text);line-height:1.2}
.pp-ach-date{font-size:.5rem;color:var(--muted)}
.pp-goal-bar{height:4px;border-radius:2px;background:var(--border);margin-top:4px;overflow:hidden}
.pp-goal-fill{height:100%;border-radius:2px;background:var(--accent);transition:width .3s}
.pp-fam-score{font-size:1.5rem;font-weight:800;color:var(--accent);text-align:center}
.pp-story-item{padding:8px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:4px;font-size:.72rem;color:var(--text);display:flex;align-items:center;gap:8px}
.pp-chip{display:inline-block;padding:2px 8px;border-radius:10px;font-size:.55rem;font-weight:700;background:rgba(27,153,139,.1);color:var(--accent)}

.risk-card{padding:16px;border-radius:12px;background:var(--card);border:1px solid var(--border);margin-bottom:12px;text-align:center}
.risk-score{font-size:2.6rem;font-weight:800;line-height:1}
.risk-score.low{color:var(--green)}
.risk-score.medium{color:var(--gold)}
.risk-score.high{color:var(--rose)}
.risk-label{font-size:.85rem;font-weight:700;margin-top:6px}
.risk-score-sub{font-size:.6rem;color:var(--muted);margin-top:4px}
.risk-note{font-size:.72rem;color:var(--muted);margin-top:6px;line-height:1.4}
.risk-factors{margin-top:12px}
.risk-factor{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:6px;font-size:.78rem}
.risk-factor .rf-status{font-size:.65rem;font-weight:700;padding:3px 8px;border-radius:6px}
.risk-factor .rf-status.ok{color:var(--green);background:rgba(34,165,91,.08)}
.risk-factor .rf-status.attention{color:var(--gold);background:rgba(200,168,78,.08)}
.risk-factor .rf-status.missing{color:var(--muted);background:rgba(124,130,144,.08)}
.risk-factor .rf-val{font-size:.7rem;color:var(--muted);margin-top:2px}
.risk-empty{font-size:.78rem;color:var(--muted);text-align:center;padding:20px}

.disclaimer{font-size:.62rem;color:var(--muted);text-align:center;margin-top:20px;line-height:1.4;font-style:italic}

.section-lbl{font-size:.78rem;font-weight:700;color:var(--accent);margin-bottom:8px;margin-top:18px}
.section-lbl2{font-size:.78rem;font-weight:700;color:var(--sky);margin-bottom:8px;margin-top:18px}

.primary-btn{font-size:.82rem;padding:10px 20px;background:var(--accent);color:#fff;border:none;border-radius:8px;cursor:pointer;display:inline-block}.primary-btn:hover{opacity:.85}.secondary-btn{font-size:.78rem;padding:8px 16px;background:transparent;border:1px solid var(--border);color:var(--muted);border-radius:8px;cursor:pointer;display:inline-block}.secondary-btn:hover{background:var(--surface2)}.danger-btn{font-size:.78rem;padding:8px 16px;background:transparent;border:1px solid rgba(217,68,102,.4);color:var(--rose);border-radius:8px;cursor:pointer;margin-right:8px}
.danger-btn:hover{background:rgba(217,68,102,.05)}

@media(max-width:768px){
.cab-left{display:none}
.cab-right{margin-left:0;padding:14px 16px}
.mob-bar{display:flex!important}
}

.mob-bar{display:none;position:fixed;bottom:0;left:0;right:0;height:56px;background:var(--card);border-top:1px solid var(--border);align-items:center;justify-content:space-around;z-index:100;padding:0 4px}
.mob-tab{text-align:center;font-size:.52rem;font-weight:700;color:var(--muted);cursor:pointer;padding:4px 6px;flex:1}
.mob-tab.on{color:var(--accent)}
.mob-tab-ic{font-size:18px;margin-bottom:1px}

.mob-more{position:fixed;bottom:56px;left:0;right:0;background:var(--card);border-top:1px solid var(--border);padding:10px 16px;display:none;z-index:99}
.mob-more.open{display:block}
.mob-more-i{display:flex;align-items:center;gap:10px;padding:10px 0;font-size:.82rem;font-weight:600;color:var(--muted);cursor:pointer}
.mob-more-i:hover,.mob-more-i.on{color:var(--accent)}

/* ===== Блок 1: 6 зон маршрута ===== */
.zone-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:14px}
.zone-card{padding:16px;border-radius:12px;background:var(--card);border:1px solid var(--border);transition:border-color .15s;display:flex;flex-direction:column}
.zone-card:hover{border-color:var(--accent)}
.zone-label{font-size:.6rem;font-weight:700;color:var(--muted);letter-spacing:.6px;text-transform:uppercase;margin-bottom:10px}
.zone-big{font-size:2rem;font-weight:800;line-height:1;color:var(--accent)}
.zone-sub{font-size:.74rem;color:var(--muted);line-height:1.4}
.zone-greet-name{font-family:'PT Serif',serif;font-size:1.12rem;font-weight:700;color:var(--text);line-height:1.2}
.zone-greet-day{font-size:.82rem;color:var(--accent);font-weight:700;margin-top:8px}
.zone-greet-phase{font-size:.72rem;color:var(--muted);margin-top:4px;font-style:italic}
.route-head{display:flex;align-items:center;gap:8px;margin-bottom:8px}
.route-ic{font-size:1.6rem;line-height:1}
.route-nm{font-size:.86rem;font-weight:700;color:var(--text);line-height:1.2}
.level-current{font-size:.74rem;color:var(--accent);font-weight:700;margin-bottom:10px}
.level-bar{position:relative;display:flex;align-items:center;justify-content:space-between;cursor:pointer;padding:16px 4px 4px}
.level-bar::before{content:"";position:absolute;top:50%;left:12%;right:12%;height:2px;background:var(--border);z-index:0;transform:translateY(3px)}
.level-step{position:relative;z-index:1;display:flex;flex-direction:column;align-items:center;flex:1}
.level-step-ico{font-size:1.15rem;line-height:1;filter:grayscale(1);opacity:.3;transition:all .15s}
.level-step.done .level-step-ico{filter:none;opacity:.75}
.level-step.current .level-step-ico{filter:none;opacity:1;transform:scale(1.3)}
.level-step-arr{font-size:.6rem;color:var(--accent);font-weight:700;line-height:1;position:absolute;top:-14px;visibility:hidden}
.level-step.current .level-step-arr{visibility:visible}
.level-expand{margin-top:12px;display:none;flex-direction:column;gap:5px}
.level-expand.open{display:flex}
.level-row{display:flex;align-items:center;gap:8px;font-size:.68rem;padding:6px 8px;border-radius:6px;background:var(--bg);color:var(--text)}
.level-row.now{background:rgba(27,153,139,.08);color:var(--accent);font-weight:700}
.level-row.done{color:var(--green)}
.level-row-ic{font-size:.85rem;flex-shrink:0}
.level-row .lr-tag{margin-left:auto;font-size:.62rem}
.idx-zone{cursor:pointer}
.idx-zone .idx-bar{margin-top:10px}
.idx-trend-row{font-size:.72rem;font-weight:700;margin-top:8px}
.idx-trend-up{color:var(--green)}
.idx-trend-down{color:var(--gold)}
.idx-trend-flat{color:var(--muted)}
.idx-graph-ph{margin-top:10px;display:none;height:110px;border-radius:8px;border:1px dashed var(--border);align-items:center;justify-content:center;color:var(--muted);font-size:.72rem;text-align:center}
.idx-graph-ph.open{display:flex}
.nextstep-txt{font-size:.8rem;color:var(--text);line-height:1.4;margin-bottom:8px}
.mission-mini{display:flex;align-items:center;gap:6px;font-size:.72rem;padding:3px 0;color:var(--text)}
.mission-mini .mm-chk{width:15px;height:15px;border-radius:4px;border:2px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:8px;flex-shrink:0;color:transparent}
.mission-mini.done .mm-chk{border-color:var(--green);background:rgba(34,165,91,.08);color:var(--green)}
.mission-mini.done .mm-txt{text-decoration:line-through;color:var(--muted)}
.level-ready{font-size:.74rem;color:var(--green);font-weight:700;margin-top:8px;margin-bottom:6px}
.level-up-btn{width:100%;padding:9px 10px;border-radius:8px;background:var(--accent);color:#fff;font-size:.76rem;font-weight:700;border:none;cursor:pointer;margin-top:6px}
.level-up-btn:hover{background:var(--accent-l)}
.milestone-card{display:flex;flex-direction:column;gap:8px}
.milestone-target{display:flex;align-items:flex-start;gap:8px;font-size:.84rem;color:var(--text);line-height:1.3}
.milestone-target .mt-ic{font-size:1.1rem;flex-shrink:0}
.milestone-left{font-size:.7rem;color:var(--accent);font-weight:700}
.milestone-empty{font-size:.76rem;color:var(--muted);line-height:1.4}
.milestone-empty .ms-link{color:var(--accent);text-decoration:underline;cursor:pointer}
.micro-zone{background:linear-gradient(135deg,rgba(200,168,78,.12),rgba(200,168,78,.04));border-color:rgba(200,168,78,.28)}
.micro-zone:hover{border-color:var(--gold)}
.micro-zone .zone-label{color:var(--gold)}
.micro-zone-ic{font-size:1.8rem;line-height:1}
.micro-zone-txt{font-size:.9rem;color:var(--text);font-weight:600;line-height:1.4;margin-top:8px}
.route-details{margin-bottom:14px}
.route-details-toggle{display:flex;align-items:center;justify-content:space-between;width:100%;padding:11px 14px;border-radius:10px;background:var(--card);border:1px solid var(--border);cursor:pointer;font-size:.78rem;font-weight:700;color:var(--accent)}
.route-details-toggle:hover{border-color:var(--accent)}
.route-details-toggle .rd-arr{transition:transform .15s;font-size:.7rem}
.route-details-toggle.open .rd-arr{transform:rotate(180deg)}
.route-details-body{display:none;padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--border);border-top:none;font-size:.78rem;color:var(--text);line-height:1.55}
.route-details-body.open{display:block}
.path-tabs{display:flex;gap:8px;margin-bottom:14px}
.path-tab{padding:8px 16px;border-radius:8px;background:var(--card);border:1px solid var(--border);cursor:pointer;font-size:.78rem;font-weight:600;color:var(--muted);transition:all .15s;user-select:none}
.path-tab.on{background:var(--accent);color:#fff;border-color:var(--accent)}
.path-tab:hover:not(.on){border-color:var(--accent);color:var(--text)}
.ms-progress{display:flex;align-items:center;gap:12px;padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--border);margin-bottom:14px}
.ms-progress-bar{flex:1;height:8px;border-radius:4px;background:var(--border);overflow:hidden}
.ms-progress-fill{height:100%;border-radius:4px;background:linear-gradient(90deg,var(--accent),var(--green));transition:width .5s}
.ms-progress-txt{font-size:.72rem;color:var(--muted);white-space:nowrap}
.ms-level{padding:10px 12px;border-radius:10px;margin-bottom:10px;background:var(--card);border:1px solid var(--border)}
.ms-level.done{border-color:var(--green);background:rgba(34,165,91,.04)}
.ms-level.current{border-color:var(--accent)}
.ms-level-title{font-size:.8rem;font-weight:700;color:var(--text);display:flex;align-items:center;gap:6px}
.ms-level-sub{font-size:.68rem;color:var(--muted);margin-top:2px}
.ms-stage{margin-bottom:10px;background:var(--card);border:1px solid var(--border);border-radius:10px;overflow:hidden}
.ms-stage-header{display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:var(--bg-alt);cursor:pointer;font-size:.76rem;font-weight:600;color:var(--text)}
.ms-stage-header:hover{background:var(--bg)}
.ms-stage-arr{transition:transform .15s;font-size:.6rem;color:var(--muted)}
.ms-stage.open .ms-stage-arr{transform:rotate(180deg)}
.ms-stage-body{display:none;padding:6px 14px 12px}
.ms-stage.open .ms-stage-body{display:block}
.ms-item{display:flex;align-items:center;gap:10px;padding:7px 6px;border-radius:6px;transition:background .15s}
.ms-item:hover{background:var(--bg-alt)}
.ms-item.locked{opacity:.4}
.ms-item-icon{font-size:1.1rem;width:24px;text-align:center;flex-shrink:0}
.ms-item-info{flex:1;min-width:0}
.ms-item-title{font-size:.75rem;font-weight:600;color:var(--text)}
.ms-item-desc{font-size:.64rem;color:var(--muted);margin-top:1px}
.ms-item-num{font-size:.6rem;color:var(--muted);width:24px;text-align:center;flex-shrink:0}
.ms-item.done .ms-item-num{color:var(--green);font-weight:700}
.ms-unlock-btn{padding:4px 10px;border-radius:6px;border:1px solid var(--accent);background:transparent;color:var(--accent);font-size:.65rem;font-weight:600;cursor:pointer;white-space:nowrap;flex-shrink:0}
.ms-unlock-btn:hover{background:var(--accent);color:#fff}
.ms-empty{text-align:center;padding:40px 20px;color:var(--muted);font-size:.82rem;line-height:1.5}
@media(max-width:768px){.zone-grid{grid-template-columns:1fr}}

.ob-welcome{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(10,15,26,.6);backdrop-filter:blur(4px);z-index:200;display:flex;align-items:center;justify-content:center;padding:20px}
.ob-welcome-card{max-width:420px;width:100%;background:#fff;border-radius:20px;padding:32px 28px;text-align:center;box-shadow:0 12px 60px rgba(0,0,0,.2)}
.ob-welcome-icon{font-size:48px;margin-bottom:12px}
.ob-welcome-title{font-family:'PT Serif',serif;font-size:1.3rem;font-weight:700;color:#1a1a2e;margin-bottom:8px}
.ob-welcome-sub{font-size:.88rem;color:#7c8290;line-height:1.5;margin-bottom:20px}
.ob-welcome-task{padding:16px;border-radius:12px;background:rgba(27,153,139,.04);border:1px solid rgba(27,153,139,.1);margin-bottom:20px;text-align:left}
.ob-welcome-task-lbl{font-size:.68rem;font-weight:700;color:#2ED3A5;letter-spacing:.5px;text-transform:uppercase;margin-bottom:6px}
.ob-welcome-task-txt{font-size:.88rem;color:#1a1a2e;font-weight:600}
.ob-welcome-dots{display:flex;align-items:center;justify-content:center;gap:8px;margin-bottom:20px}
.ob-welcome-dot{width:10px;height:10px;border-radius:50%;background:#e8e6e1}
.ob-welcome-dot.done{background:#1b998b}
.ob-welcome-dot.now{background:#2ED3A5;width:12px;height:12px}
.ob-welcome-btn{width:100%;padding:14px;border-radius:12px;background:#1b998b;color:#fff;font-size:.95rem;font-weight:700;border:none;cursor:pointer;transition:background .15s}
.ob-welcome-btn:hover{background:#168d7d}
</style>
</head>
<body>

<div id="welcomeOverlay" class="ob-welcome" style="display:none">
<div class="ob-welcome-card">
<div class="ob-welcome-dots">
<div class="ob-welcome-dot done"></div>
<div class="ob-welcome-dot done"></div>
<div class="ob-welcome-dot now"></div>
</div>
<div class="ob-welcome-icon">🎉</div>
<div class="ob-welcome-title">Добро пожаловать!</div>
<div class="ob-welcome-sub">Ваш маршрут восстановления настроен. Вот с чего начнём сегодня.</div>
<div class="ob-welcome-task">
<div class="ob-welcome-task-lbl">Ваша первая задача</div>
<div class="ob-welcome-task-txt" id="welcomeTask">Загрузка...</div>
</div>
<button class="ob-welcome-btn" id="welcomeBtn">Поехали! →</button>
</div>
</div>

<div class="cab-wrap">
<div class="cab-left">
<div class="cab-user">
<div class="cab-user-name"><?=htmlspecialchars($user['name'])?></div>
<div class="cab-user-sub">День №<?=htmlspecialchars($user['day_number'] ?? '?')?> · <?=htmlspecialchars($routeNames[$route] ?? '')?> <?=htmlspecialchars($routeIcons[$route] ?? '')?></div>
<div class="cab-user-streak">🔥 <?=$user['streak_days']?> дней подряд</div>
</div>
<div class="cab-menu">
<div class="cab-menu-i on" data-sec="today"><span class="mi">✅</span>Сегодня</div>
<div class="cab-menu-i" data-sec="path"><span class="mi">🛤</span>Мой путь</div>
<div class="cab-menu-i" data-sec="goals"><span class="mi">🎯</span>Мои цели</div>
<div class="cab-menu-i" data-sec="story"><span class="mi">📖</span>Моя история</div>
<div class="cab-menu-i" data-sec="diary"><span class="mi">📓</span>Дневник</div>
<div class="cab-menu-i" data-sec="risk"><span class="mi">🛡</span>Карта рисков</div>
<div class="cab-menu-i" data-sec="tree"><span class="mi">🌳</span>Дерево восстановления</div>
<div class="cab-menu-i" data-sec="family"><span class="mi">👨‍👩‍👧</span>Семья</div>
<div class="cab-menu-i" data-sec="materials"><span class="mi">📚</span>Материалы</div>
<div class="cab-menu-i" data-sec="passport"><span class="mi">🪪</span>Паспорт</div>
<div class="cab-menu-i" data-sec="newlife" id="newLifeMenuItem" style="display:none"><span class="mi">🌍</span>Новая жизнь <span style="font-size:.55rem;color:var(--accent);margin-left:auto">✨</span></div>
<div class="cab-menu-sep"></div>
<div class="cab-menu-i" data-sec="settings"><span class="mi">⚙</span>Настройки</div>
</div>
<a href="/index.html" style="display:flex;padding:14px 18px;border-top:none;font-size:.78rem;color:var(--muted);cursor:pointer;font-weight:600;text-decoration:none">На главную</a>
<form method="POST" action="/auth.php?action=logout" class="cab-logout" style="display:block"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><button type="submit" style="background:none;border:none;color:inherit;font-size:inherit;font-family:inherit;cursor:pointer;width:100%;text-align:left;padding:0">Выйти</button></form>
</div>

<div class="cab-right">

<!-- ====== СЕГОДНЯ ====== -->
<div class="cab-section on" id="sec-today">
<div class="cab-title">Добро пожаловать, <span style="color:var(--accent)"><?=htmlspecialchars($user['name'])?></span></div>
<div style="font-size:.72rem;color:var(--muted);margin-bottom:14px">День пути №<?=$user['day_number']?> · <?=$routeNames[$route]??''?> <?=$routeIcons[$route]??''?></div>
<div id="todayContent"><div id="jsTest" style="color:var(--muted)">Загрузка...</div></div>
<iframe name="rvsave" id="rvsave" style="display:none;position:absolute;left:-9999px;width:1px;height:1px;border:none"></iframe>
</div>

<!-- ====== МОЙ ПУТЬ ====== -->
<div class="cab-section" id="sec-path">
<div class="cab-title">Мой путь · <?=$routeNames[$route]??''?> <?=$routeIcons[$route]??''?></div>
<div class="path-tabs"><div class="path-tab on" data-pt="lvls">🛤 Уровни</div><div class="path-tab" data-pt="milestones">🏆 100 вех</div></div>
<div id="pathContent"></div>
</div>

<!-- ====== МОИ ЦЕЛИ ====== -->
<div class="cab-section" id="sec-goals">
<div class="cab-title">Мои цели</div>
<div style="font-size:.72rem;color:var(--muted);margin-bottom:16px;font-style:italic">Не давление ради. Жизнь ради.</div>
<div id="goalsContent"></div>
</div>

<!-- ====== МОЯ ИСТОРИЯ ====== -->
<div class="cab-section" id="sec-story">
<div class="cab-title">Моя история</div>
<div id="storyContent"></div>
</div>

<!-- ====== ДНЕВНИК ====== -->
<div class="cab-section" id="sec-diary">
<div class="cab-title">Дневник здоровья</div>
<div id="diaryContent"><div style="padding:20px;text-align:center;color:var(--muted)">Загрузка...</div></div>
</div>

<!-- ====== ДЕРЕВО ====== -->
<div class="cab-section" id="sec-tree">
<div class="cab-title">Дерево восстановления RenovaVia</div>
<div id="treeContent"><div style="padding:20px;text-align:center;color:var(--muted)">Загрузка дерева...</div></div>
</div>

<!-- ====== СЕМЬЯ ====== -->
<div class="cab-section" id="sec-family">
<div class="cab-title">Семья</div>
<div id="familyContent"><div style="padding:20px;text-align:center;color:var(--muted)">Загрузка...</div></div>
</div>

<!-- ====== КАРТА РИСКОВ ====== -->
<div class="cab-section" id="sec-risk">
<div class="cab-title">Карта рисков</div>
<div id="riskContent"><div style="padding:20px;text-align:center;color:var(--muted)">Загрузка...</div></div>
</div>

<!-- ====== МАТЕРИАЛЫ ====== -->
<div class="cab-section" id="sec-materials">
<div class="cab-title">Материалы и рекомендации</div>
<div id="materialsContent"><div style="padding:20px;text-align:center;color:var(--muted)">Загрузка...</div></div>
</div>

<!-- ====== ПАСПОРТ ====== -->
<div class="cab-section" id="sec-passport">
<div class="cab-title">Паспорт восстановления</div>
<div id="passportContent"><div style="padding:20px;text-align:center;color:var(--muted)">Загрузка...</div></div>
</div>

<!-- ====== НОВАЯ ЖИЗНЬ ====== -->
<div class="cab-section" id="sec-newlife">
<div class="cab-title">🌍 Новая жизнь</div>
<div id="newlifeContent"><div style="padding:20px;text-align:center;color:var(--muted)">Загрузка...</div></div>
</div>

<!-- ====== НАСТРОЙКИ ====== -->
<div class="cab-section" id="sec-settings">
<div class="cab-title">Настройки</div>
<div id="settingsContent"></div>
</div>

<div class="disclaimer">RenovaVia не заменяет консультацию врача и не оказывает медицинские услуги.<br>ООО «РеноваВиа» · ИНН 5029299978</div>
</div>
</div>

<!-- MOBILE BOTTOM BAR -->
<div class="mob-bar">
<div class="mob-tab on" data-sec="today"><div class="mob-tab-ic">✅</div>Сегодня</div>
<div class="mob-tab" data-sec="path"><div class="mob-tab-ic">🛤</div>Мой путь</div>
<div class="mob-tab" data-sec="goals"><div class="mob-tab-ic">🎯</div>Цели</div>
<div class="mob-tab" data-sec="story"><div class="mob-tab-ic">📖</div>История</div>
<div class="mob-tab" data-sec="diary"><div class="mob-tab-ic">📓</div>Дневник</div>
<div class="mob-tab" data-sec="more" id="mobMoreTab"><div class="mob-tab-ic">☰</div>Ещё</div>
</div>
<div class="mob-more" id="mobMore">
<div class="mob-more-i" data-sec="risk"><span>🛡</span> Карта рисков</div>
<div class="mob-more-i" data-sec="tree"><span>🌳</span> Дерево восстановления</div>
<div class="mob-more-i" data-sec="family"><span>👨‍👩‍👧</span> Семья</div>
<div class="mob-more-i" data-sec="materials"><span>📚</span> Материалы</div>
<div class="mob-more-i" data-sec="passport"><span>🪪</span> Паспорт</div>
<div class="mob-more-i" data-sec="newlife" id="mobNewLifeMenuItem" style="display:none"><span>🌍</span> Новая жизнь</div>
<div class="mob-more-i" data-sec="settings"><span>⚙</span> Настройки</div>
<a href="/index.html" style="text-decoration:none;display:flex;align-items:center;gap:10px;padding:10px 0;font-size:.82rem;font-weight:600;color:var(--muted)"><span>🏠</span> На главную</a>
<form method="POST" action="/auth.php?action=logout" class="mob-more-i" id="mobLogout" style="display:flex;align-items:center"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><button type="submit" style="background:none;border:none;color:inherit;font-size:inherit;font-family:inherit;cursor:pointer;display:flex;align-items:center;gap:4px;padding:0;width:100%"><span style="color:var(--rose)">🚪</span><span style="color:var(--rose)">Выйти</span></button></form>
</div>

<script nonce="<?=$nonce?>">
var CSRF='<?=$csrf?>';
var WELCOME=<?=$welcome?>;
var TOTP_ENABLED=<?=($user['totp_enabled']??0)?'true':'false'?>;
var API='/recovery.php?action=';
document.getElementById('jsTest').textContent='JS работает...';

function api(action,data){
    var opts={credentials:'same-origin',headers:{'X-RV-Token':CSRF}};
    if(data){opts.method='POST';var fd=new URLSearchParams();Object.keys(data).forEach(function(k){fd.append(k,data[k]);});opts.body=fd;}
    else{opts.method='GET';}
    return fetch(API+action,opts).then(function(r){
        if(!r.ok){return r.json().catch(function(){return {ok:false,error:'HTTP '+r.status};});}
        return r.json();
    }).catch(function(e){console.error('api error:',action,e);return {ok:false,error:'Network error'}});
}

function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}

function showSection(sec){
    document.querySelectorAll('.cab-section').forEach(function(s){s.classList.remove('on')});
    var el=document.getElementById('sec-'+sec);
    if(el)el.classList.add('on');
    document.querySelectorAll('.cab-menu-i').forEach(function(m){m.classList.toggle('on',m.getAttribute('data-sec')===sec)});
    document.querySelectorAll('.mob-tab').forEach(function(t){t.classList.toggle('on',t.getAttribute('data-sec')===sec)});
    document.getElementById('mobMore').classList.remove('open');
    window.scrollTo(0,0);
    if(sec==='today')loadToday();
    if(sec==='path')loadPathTab();
    if(sec==='goals')loadGoals();
    if(sec==='story')loadStory();
    if(sec==='diary')loadDiary();
    if(sec==='risk')loadRiskMap();
    if(sec==='tree')loadTree();
    if(sec==='family')loadFamily();
    if(sec==='materials')loadMaterials();
    if(sec==='passport')loadPassport();
    if(sec==='settings')loadSettings();
    if(sec==='newlife')loadNewLife();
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
// document.getElementById('logoutBtn').addEventListener('click',doLogout);  // handled by href
// logout handled by form POST

document.querySelectorAll('.path-tab').forEach(function(t){
    t.addEventListener('click',function(){
        document.querySelectorAll('.path-tab').forEach(function(pt){pt.classList.remove('on')});
        this.classList.add('on');
        var pt=this.getAttribute('data-pt');
        if(pt==='lvls')loadPath();
        if(pt==='milestones')loadMilestones();
    });
});

function doLogout(){
    var f=document.createElement('form');
    f.method='POST';f.action='/auth.php?action=logout';f.style.display='none';
    var i=document.createElement('input');i.type='hidden';i.name='csrf';i.value=CSRF;
    f.appendChild(i);document.body.appendChild(f);f.submit();
}

function drawIdxSparkline(hist){
    var cv=document.getElementById('idxSparkline');
    if(!cv)return;
    var ctx=cv.getContext('2d');
    var w=cv.width,h=cv.height;
    ctx.clearRect(0,0,w,h);
    var pts=(hist||[]).map(function(r){return r.total||0;});
    if(pts.length<2){
        ctx.fillStyle='#7c8290';ctx.font='10px PT Sans';ctx.textAlign='center';
        ctx.fillText('Динамика появится через 2 дня',w/2,h/2);
        return;
    }
    var mx=Math.max.apply(null,pts),mn=Math.min.apply(null,pts);
    var range=mx-mn||1,pad=8;
    var stepX=(w-pad*2)/(pts.length-1);
    function py(v){return h-pad-((v-mn)/range)*(h-pad*2);}
    ctx.beginPath();
    pts.forEach(function(v,i){var x=pad+i*stepX,y=py(v);if(i===0)ctx.moveTo(x,y);else ctx.lineTo(x,y);});
    ctx.strokeStyle='#2ED3A5';ctx.lineWidth=2;ctx.lineJoin='round';ctx.lineCap='round';ctx.stroke();
    ctx.beginPath();ctx.moveTo(pad,py(pts[0]));ctx.lineTo(pad,h-pad);ctx.lineTo(pad+(pts.length-1)*stepX,h-pad);ctx.closePath();
    ctx.fillStyle='rgba(46,211,165,0.07)';ctx.fill();
    pts.forEach(function(v,i){var x=pad+i*stepX,y=py(v);ctx.beginPath();ctx.arc(x,y,3,0,Math.PI*2);ctx.fillStyle=v===mx?'#c8a84e':'#1b998b';ctx.fill();});
    ctx.fillStyle='#7c8290';ctx.font='9px PT Sans';ctx.textAlign='left';
    ctx.fillText(mx,pad+2,pad+4);ctx.textAlign='right';ctx.fillText(mn,w-pad-2,h-pad-2);
}

function loadToday(){
    api('today').then(function(d){
        if(!d.ok){document.getElementById('todayContent').innerHTML='<div style="color:var(--rose);padding:14px" id="todayError"></div>';document.getElementById('todayError').textContent=(d.error||'Ошибка загрузки');return;}
        var h='';
        var u=d.user;
        var idx=d.index;

        // Если дата инсульта не задана (резерв — PHP уже должен был показать форму)
        if(!u.stroke_date){
            document.getElementById('todayContent').innerHTML='<div style="color:var(--rose);padding:14px;text-align:center">Дата инсульта не указана. <a href="/me.php" style="color:var(--accent)">Попробуйте снова</a>.</div>';
            return;
        }

        // ===== БЛОК 1: Мой маршрут — 6 зон =====
        function zEsc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
        var dn=u.day_number||1;
        var curLv=u.level||1;
        var lvIco=['','🌱','🌿','🌳','🌳','🌲','🌍'];
        var lvShort=['','Первые шаги','Стабильность','Возвращение активности','Независимость','Новый маршрут','Новая жизнь'];
        var phaseTxt=lvShort[curLv]||'Новый маршрут';

        // Динамика индекса (локальная история в localStorage)
        var trendHtml='';
        if(idx&&typeof idx.total==='number'){
            var hk='rv_idx_hist',ih={};
            try{ih=JSON.parse(localStorage.getItem(hk)||'{}');}catch(e){}
            var tStr=new Date().toISOString().slice(0,10);
            ih[tStr]=idx.total;
            try{localStorage.setItem(hk,JSON.stringify(ih));}catch(e){}
            var refVal=null;
            for(var bk=30;bk<=45;bk++){
                var dKey=new Date(Date.now()-bk*86400000).toISOString().slice(0,10);
                if(ih[dKey]!==undefined){refVal=ih[dKey];break;}
            }
            if(refVal!==null){
                var dDelta=idx.total-refVal;
                if(dDelta>0)trendHtml='<div class="idx-trend-row idx-trend-up">+'+dDelta+' за 30 дней</div>';
                else if(dDelta<0)trendHtml='<div class="idx-trend-row idx-trend-down">Темп замедлился</div>';
                else trendHtml='<div class="idx-trend-row idx-trend-flat">Стабильно</div>';
            }else{
                trendHtml='<div class="idx-trend-row idx-trend-flat">Отслеживаем динамику</div>';
            }
        }

        // Чек-лист миссий для Зоны 4
        var zMissions=d.missions||[];
        var zRemaining=0,missionListHtml='';
        zMissions.forEach(function(m){
            var mdn=m.is_done==1;
            if(!mdn)zRemaining++;
            missionListHtml+='<div class="mission-mini'+(mdn?' done':'')+'"><span class="mm-chk">'+(mdn?'✓':'')+'</span><span class="mm-txt">'+zEsc(m.title)+'</span></div>';
        });
        var allDone=zMissions.length>0&&zRemaining===0;
        var nextStepHtml=(d.next_step&&d.next_step.text)?'<div class="nextstep-txt">'+zEsc(d.next_step.text)+'</div>':'';
        var levelUpHtml='';
        var msLocked=d.milestones_level_locked||0;
        if(allDone){
            if(curLv<5){
                if(msLocked>0){
                    levelUpHtml='<div class="level-ready" style="color:var(--muted)">🔒 Завершите вехи уровня</div><div class="level-ready-sub" style="font-size:.68rem;color:var(--muted);margin-top:4px">Осталось вех: '+msLocked+' · откройте вкладку «🏆 100 вех»</div>';
                }else{
                    levelUpHtml='<div class="level-ready">Уровень готов к переходу</div><button class="level-up-btn" id="levelUpBtn">Перейти на следующий уровень</button>';
                }
            }else if(curLv<6){
                if(msLocked>0){
                    levelUpHtml='<div class="level-ready" style="color:var(--muted)">🔒 Завершите вехи уровня</div>';
                }else{
                    levelUpHtml='<div class="level-ready">Уровень готов к переходу</div><button class="level-up-btn" id="levelUpBtn">Перейти на следующий уровень</button>';
                }
            }else{
                levelUpHtml='<div class="level-ready">Все уровни пройдены! 🎉</div><div style="margin-top:8px"><button class="add-btn" id="goNewLifeBtn" style="width:100%">🌍 Открыть «Новую жизнь»</button></div>';
            }
        }

        // Шаги уровней для Зоны 2
        var levelStepsHtml='',levelExpandHtml='';
        for(var li=1;li<=6;li++){
            var lcls=li<curLv?'done':(li===curLv?'current':'');
            levelStepsHtml+='<div class="level-step '+lcls+'"><span class="level-step-arr">▼</span><span class="level-step-ico">'+lvIco[li]+'</span></div>';
            var eCls=li===curLv?'now':(li<curLv?'done':'');
            var eTag=li===curLv?'← Вы здесь':(li<curLv?'✓ Пройден':'🔒');
            levelExpandHtml+='<div class="level-row '+eCls+'"><span class="level-row-ic">'+lvIco[li]+'</span><span>'+li+'. '+lvShort[li]+'</span><span class="lr-tag">'+eTag+'</span></div>';
        }

        var routeDescMap={'A_light':'Лёгкий маршрут: минимальные остаточные явления. Фокус на возвращении к привычной активности и профилактике повторного инсульта.','B_motor':'Двигательный маршрут: акцент на восстановление движений, координации и повседневной моторики.','C_speech':'Речевой маршрут: упражнения на восстановление речи, артикуляции и коммуникативных навыков.','D_cognitive':'Когнитивный маршрут: тренировка памяти, внимания и исполнительных функций.','E_complex':'Комплексный маршрут: сочетает двигательные, речевые и когнитивные задачи.'};
        var routeDesc=routeDescMap[u.route]||'Ваш персональный маршрут восстановления.';

        // Ряд 1: Зоны 1–3
        h+='<div class="zone-grid">';
        // Зона 1: Приветствие
        h+='<div class="zone-card">';
        h+='<div class="zone-label">Мой маршрут</div>';
        h+='<div class="zone-greet-name">Здравствуйте, '+zEsc(u.name)+'</div>';
        h+='<div class="zone-greet-day">День пути №'+dn+'</div>';
        h+='<div class="zone-greet-phase">'+phaseTxt+'</div>';
        h+='</div>';
        // Зона 2: Статус маршрута
        h+='<div class="zone-card">';
        h+='<div class="zone-label">Маршрут и уровень</div>';
        h+='<div class="route-head"><span class="route-ic">'+u.route_icon+'</span><span class="route-nm">'+zEsc(u.route_name)+'</span></div>';
        h+='<div class="level-current">'+zEsc(u.level_name)+'</div>';
        var msUnlocked=d.milestones_unlocked||0;
        h+='<div class="level-milestones" style="font-size:.7rem;color:var(--muted);margin-top:6px">🏆 '+msUnlocked+' / 100 жизненных вех</div>';
        h+='<div class="level-bar" id="levelBar">'+levelStepsHtml+'</div>';
        h+='<div class="level-expand" id="levelExpand">'+levelExpandHtml+'</div>';
        h+='</div>';
        // Зона 3: Индекс восстановления
        h+='<div class="zone-card idx-zone" id="idxZone">';
        h+='<div class="zone-label">Индекс восстановления</div>';
        if(idx){
            h+='<div class="zone-big">'+(idx.total||0)+'<span class="idx-of">/100</span></div>';
            h+='<div class="idx-bar"><div class="idx-fill" style="width:'+(idx.total||0)+'%"></div></div>';
            h+=trendHtml;
            h+='<canvas id="idxSparkline" width="280" height="60" style="width:100%;height:60px;margin-top:8px;border-radius:8px"></canvas>';
        }else{
            h+='<div class="zone-sub">Индекс рассчитывается...</div>';
        }
        h+='</div>';
        h+='</div>';

        // Ряд 2: Зоны 4–6
        h+='<div class="zone-grid">';
        // Зона 4: Следующий шаг
        h+='<div class="zone-card">';
        h+='<div class="zone-label">Следующий шаг</div>';
        h+=nextStepHtml;
        h+=missionListHtml;
        h+=levelUpHtml;
        h+='</div>';
        // Зона 5: Ближайшая веха
        h+='<div class="zone-card">';
        h+='<div class="zone-label">Ближайшая веха</div>';
        h+='<div class="milestone-card" id="zoneMilestone"><div class="zone-sub">Загрузка...</div></div>';
        h+='</div>';
        // Зона 6: Микро-победа дня
        h+='<div class="zone-card'+(d.micro_victory?' micro-zone':'')+'">';
        h+='<div class="zone-label">Микро-победа дня</div>';
        if(d.micro_victory){
            h+='<div class="micro-zone-ic">'+(d.micro_victory.icon||'☀️')+'</div>';
            h+='<div class="micro-zone-txt">'+zEsc(d.micro_victory.text)+'</div>';
        }else{
            h+='<div class="zone-sub">Каждый день — шаг вперёд. Даже маленький.</div>';
        }
        h+='</div>';
        h+='</div>';

        // Подробности маршрута (раскрывающийся блок)
        h+='<div class="route-details">';
        h+='<div class="route-details-toggle" id="routeDetailsToggle"><span>Подробности маршрута</span><span class="rd-arr">▾</span></div>';
        h+='<div class="route-details-body" id="routeDetailsBody"><b>'+zEsc(u.route_name)+' '+u.route_icon+'</b><br>'+routeDesc+'<br><span style="color:var(--muted);font-size:.72rem">Текущий уровень: '+zEsc(u.level_name)+' · День №'+dn+' · 🔥 '+(u.streak_days||0)+' дней подряд</span></div>';
        h+='</div>';

        // БЛОК 2: Что делать сегодня — карточки
        h+='<div style="font-size:.68rem;color:var(--muted);font-weight:700;letter-spacing:.5px;text-transform:uppercase;margin:18px 0 10px">Что делать сегодня</div>';
        h+='<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">';
        var missions=d.missions||[];
        var pressureDone=d.pressure_today && d.pressure_today.length;
        var wbDone=d.wellbeing_today && d.wellbeing_today.length;
        // Определяем, выполнены ли активные миссии
        function findMission(types){for(var i=0;i<missions.length;i++){if(types.indexOf(missions[i].mission_type)>=0)return missions[i];}return null;}
        function missionDone(types){var m=findMission(types);return m && m.is_done==1;}
        function missionId(types){var m=findMission(types);return m?m.id:0;}
        var exerciseDone=missionDone(['exercises','activity','speech_cog']);
        var walkDone=missionDone(['walk','activity']);
        var cards=[
            {id:'cardPressure',icon:'🩸',title:'Давление',val:pressureDone?d.pressure_today[0].systolic+'/'+d.pressure_today[0].diastolic:'Измерить',done:pressureDone,why:'Контроль давления снижает риск повторного инсульта',action:'scroll',target:'pressureForm'},
            {id:'cardWellbeing',icon:'🙂',title:'Самочувствие',val:wbDone?'Отмечено':'Оценить',done:wbDone,why:'Позволяет отслеживать изменения состояния',action:'scroll',target:'wellbeingForm'},
            {id:'cardExercise',icon:'🦵',title:'Упражнения',val:exerciseDone?'Выполнено':'Выполнить',done:exerciseDone,why:'Регулярная практика поддерживает восстановление функций',action:'mission',types:['exercises','activity','speech_cog']},
            {id:'cardWalk',icon:'🚶',title:'Прогулка',val:walkDone?'Выполнена':'Выполнить',done:walkDone,why:'Физическая активность улучшает исходы после инсульта',action:'mission',types:['walk','activity']},
        ];
        cards.forEach(function(c){
            h+='<div class="card" id="'+c.id+'" style="cursor:pointer;border:'+(c.done?'1px solid var(--green)':'1px solid var(--border)')+'">';
            h+='<div style="font-size:1.4rem">'+c.icon+'</div>';
            h+='<div style="font-weight:700;font-size:.85rem;margin-top:4px">'+c.title+'</div>';
            h+='<div style="font-size:.75rem;color:'+(c.done?'var(--green)':'var(--accent)')+';font-weight:700;margin-top:2px">'+(c.done?'✓ '+c.val:c.val)+'</div>';
            h+='<div style="font-size:.65rem;color:var(--muted);margin-top:4px;line-height:1.3">'+c.why+'</div>';
            h+='</div>';
        });
        h+='</div>';

        // Питание и вес
        var nutr=d.nutrition||{};
        var nutrDone=nutr.has_data && (nutr.calories>0||nutr.carbs_g>0||nutr.fats_g>0||nutr.proteins_g>0);
        var nutrLabel=nutrDone?'🍽 '+nutr.calories+' ккал · б '+nutr.proteins_g+' / ж '+nutr.fats_g+' / у '+nutr.carbs_g:'🍽 Заполнить';
        h+='<div class="card" style="margin-top:12px;display:flex;align-items:center;gap:12px;cursor:pointer;border:'+(nutrDone?'1px solid var(--green)':'1px solid var(--border)')+'" id="todayNutritionCard">';
        h+='<div style="font-size:1.6rem">🍽</div><div style="flex:1"><div style="font-size:.75rem;font-weight:700">Питание</div><div style="font-size:.65rem;color:var(--muted)">белки · жиры · углеводы · калории</div></div><div style="font-size:.8rem;font-weight:700;color:'+(nutrDone?'var(--green)':'var(--accent)')+'" id="todayNutrLabel">'+nutrLabel+'</div>';
        h+='</div>';
        if(nutr.weight_kg){
            h+='<div class="card" style="margin-top:6px;display:flex;align-items:center;gap:12px;border:1px solid var(--green)" id="todayWeightCard">';
            var bmiStr=nutr.bmi?'<span style="font-size:.65rem;color:var(--muted)"> · ИМТ '+nutr.bmi+'</span><span style="font-size:.65rem;margin-left:4px;padding:1px 6px;border-radius:8px;font-weight:600;'+(nutr.bmi>=18.5&&nutr.bmi<25?'color:var(--green);background:rgba(46,211,165,.1)':nutr.bmi<18.5?'color:var(--rose);background:rgba(235,87,87,.1)':'color:var(--accent);background:rgba(255,204,0,.1)')+'">'+nutr.bmi_label+'</span>':'';
            h+='<div style="font-size:1.6rem">⚖️</div><div style="flex:1"><div style="font-size:.75rem;font-weight:700">Вес</div><div style="font-size:.65rem;color:var(--muted)">сегодня</div></div><div style="font-size:.9rem;font-weight:700;color:var(--green);display:flex;align-items:center;gap:2px;flex-wrap:wrap">'+nutr.weight_kg+' кг'+bmiStr+'</div></div>';
        }

        // Блок риск-флаг и индекс семьи
        if(d.risk_flag && d.risk_flag.status !== 'ok'){
            var rcl=d.risk_flag.status==='attention'?'attn':'warn';
            var rtxt=d.risk_flag.text;
            h+='<div class="risk '+rcl+'" style="margin-top:14px;cursor:pointer" id="todayRiskFlag">'+rtxt+' — <span style="text-decoration:underline">перейти к карте рисков</span></div>';
        }
        h+='<div class="card" style="margin-top:12px;display:flex;align-items:center;gap:12px;cursor:pointer" id="todayFamilyIndex">';
        h+='<div style="font-size:1.6rem">👨‍👩‍👧</div><div style="flex:1"><div style="font-size:.75rem;font-weight:700">Семейный индекс</div><div style="font-size:.65rem;color:var(--muted)">поддержка близких</div></div><div style="font-size:1rem;font-weight:800;color:var(--accent)" id="todayFamIndexVal">—</div>';
        h+='</div>';

        // Миссии
        h+='<div class="todo-t" style="margin-top:18px">Миссии дня</div>';
        var remaining=0;
        missions.forEach(function(m){
            var dn=m.is_done==1;
            if(!dn)remaining++;
            h+='<div class="todo-i'+(dn?' done':'')+'" data-mid="'+m.id+'" data-type="'+m.mission_type+'"><div class="todo-chk">'+(dn?'✓':'')+'</div><div><div class="todo-name">'+m.title+'</div><div class="todo-why">'+m.why_text+'</div></div></div>';
        });
        if(remaining>0)h+='<div class="todo-rem">Осталось '+remaining+' '+plRu(remaining,'миссия','миссии','миссий')+'</div>';

        // Формы давления/самочувствия
        h+='<div class="form-section" id="pressureForm">';
        h+='<div class="form-ttl">🩸 Давление</div>';
        if(d.pressure_today && d.pressure_today.length){
            h+='<div class="saved-entries">';
            d.pressure_today.forEach(function(p){
                var ae=p.after_exercise?' <span style="color:var(--accent);font-weight:600">после нагрузки</span>':'';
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
        h+='<div class="form-fld" style="flex:1;min-width:100%"><label style="display:flex;align-items:center;gap:6px;font-size:.72rem;color:var(--muted);cursor:pointer"><input type="checkbox" name="after_exercise" value="1" style="accent-color:var(--accent)"> После нагрузки</label></div>';
        h+='<button class="add-btn" id="pressureBtn" type="button">Сохранить</button>';
        h+='</div></form></div>';

        h+='<div class="form-section" id="wellbeingForm">';
        h+='<div class="form-ttl">🙂 Самочувствие</div>';
        if(d.wellbeing_today && d.wellbeing_today.length){
            var moodLabels=['','😢','😟','😐','🙂','😊'];
            var energyLabels=['','💤','😴','🙂','💪','⚡'];
            var sleepLabels=['','🌙','😴','😐','😊','🌟'];
            h+='<div class="saved-entries">';
            d.wellbeing_today.forEach(function(w){
                h+='<div class="saved-entry"><span class="saved-time">'+w.time+'</span> '+moodLabels[w.mood]+' '+energyLabels[w.energy]+' '+sleepLabels[w.sleep]+'</div>';
            });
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
        h+='<button class="add-btn" id="wellbeingBtn" type="button">Сохранить</button>';
        h+='</form></div>';

        // Активность дня
        var act=d.activity_today||{walk_min:0,steps:0,water_l:0};
        h+='<div class="form-section" id="activityForm">';
        h+='<div class="form-ttl">🚶 Активность дня</div>';
        h+='<div class="form-inline" style="flex-wrap:wrap">';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Прогулка, мин</span><input type="number" class="form-input" id="afWalkMin" placeholder="30" min="0" max="600" value="'+(act.walk_min||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Шаги</span><input type="number" class="form-input" id="afSteps" placeholder="5000" min="0" max="99999" value="'+(act.steps||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Вода, л</span><input type="number" class="form-input" id="afWater" placeholder="2.0" min="0" max="10" step="0.1" value="'+(act.water_l||'')+'" style="width:100%"></div>';
        h+='<button class="add-btn" id="activityBtn" type="button" style="margin-top:6px">Сохранить</button>';
        h+='</div></div>';

        // Питание и вес — форма
        h+='<div class="form-section" id="nutritionForm">';
        h+='<div class="form-ttl">🍽 Питание и вес</div>';
        h+='<div class="form-inline" style="flex-wrap:wrap">';
        h+='<div class="form-fld" style="flex:1;min-width:60px"><span class="form-lbl">Калории</span><input type="number" class="form-input" id="nfCalories" placeholder="1800" min="0" value="'+(nutr.calories||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:60px"><span class="form-lbl">Белки, г</span><input type="number" class="form-input" id="nfProteins" placeholder="90" min="0" step="0.1" value="'+(nutr.proteins_g||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:60px"><span class="form-lbl">Жиры, г</span><input type="number" class="form-input" id="nfFats" placeholder="60" min="0" step="0.1" value="'+(nutr.fats_g||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:60px"><span class="form-lbl">Углеводы, г</span><input type="number" class="form-input" id="nfCarbs" placeholder="200" min="0" step="0.1" value="'+(nutr.carbs_g||'')+'" style="width:100%"></div>';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Вес, кг</span><input type="number" class="form-input" id="nfWeight" placeholder="75" min="20" max="300" step="0.1" value="'+(nutr.weight_kg!==null&&nutr.weight_kg!==undefined?nutr.weight_kg:'')+'" style="width:100%"></div>';
        var myH=u&&u.height_cm?u.height_cm:'';
        h+='<div class="form-fld" style="flex:1;min-width:80px"><span class="form-lbl">Рост, см</span><input type="number" class="form-input" id="nfHeight" placeholder="170" min="50" max="250" step="1" value="'+(myH||'')+'" style="width:100%"></div>';
        h+='<button class="add-btn" id="nutritionBtn" type="button" style="margin-top:6px">Сохранить</button>';
        h+='</div></div>';

        document.getElementById('todayContent').innerHTML=h;

        // Обработчики для 6 зон маршрута
        var lbEl=document.getElementById('levelBar');
        if(lbEl)lbEl.addEventListener('click',function(){var ex=document.getElementById('levelExpand');if(ex)ex.classList.toggle('open');});
        var ixEl=document.getElementById('idxZone');
        if(ixEl)ixEl.addEventListener('click',function(){showSection('path');});
        drawIdxSparkline(d.index_history);
        var luEl=document.getElementById('levelUpBtn');
        if(luEl)luEl.addEventListener('click',function(){
            api('level-up', {}).then(function(r){if(r.ok)loadToday();});
        });
        var gnlEl=document.getElementById('goNewLifeBtn');
        if(gnlEl)gnlEl.addEventListener('click',function(){showSection('newlife');});
        var rdtEl=document.getElementById('routeDetailsToggle');
        if(rdtEl)rdtEl.addEventListener('click',function(){this.classList.toggle('open');var b=document.getElementById('routeDetailsBody');if(b)b.classList.toggle('open');});
        // Зона 5: ближайшая веха из 100 жизненных вех
        (function(){
            var msEl=document.getElementById('zoneMilestone');
            if(!msEl)return;
            var nm=d.next_milestone;
            var mu=d.milestones_unlocked||0;
            var mh='';
            if(nm){
                mh+='<div class="milestone-target"><span class="mt-ic">'+nm.icon+'</span><span>#'+nm.num+' '+zEsc(nm.title)+'</span></div>';
                mh+='<div class="milestone-left">'+mu+' / 100 вех · уровень '+(d.user.level)+'</div>';
            }else{
                mh+='<div class="milestone-empty">Все 100 вех пройдены! 🏆</div>';
            }
            msEl.innerHTML=mh;
        })();

        cards.forEach(function(c){
            var el=document.getElementById(c.id);
            if(!el)return;
            el.addEventListener('click',function(){
                if(c.action==='scroll'){var t=document.getElementById(c.target);if(t){t.scrollIntoView({behavior:'smooth',block:'center'});}}
                if(c.action==='mission'){var mid=missionId(c.types);if(mid){api('mission-done',{mission_id:mid}).then(function(r){if(r.ok)loadToday();});}}
            });
        });

        var rf=document.getElementById('todayRiskFlag');if(rf){rf.addEventListener('click',function(){showSection('risk');});}
        var fi=document.getElementById('todayFamilyIndex');if(fi){fi.addEventListener('click',function(){showSection('family');});}
        api('family-index').then(function(fd){if(fd.ok){var el=document.getElementById('todayFamIndexVal');if(el)el.textContent=fd.index;}});
        if(d.is_graduate){
            var nl=document.getElementById('newLifeMenuItem');if(nl)nl.style.display='';
            var mnl=document.getElementById('mobNewLifeMenuItem');if(mnl)mnl.style.display='';
        }

        document.querySelectorAll('.todo-i').forEach(function(el){
            el.addEventListener('click',function(){
                var type=this.getAttribute('data-type');
                if(type==='pressure'){var el2=document.getElementById('pressureForm');if(el2){el2.scrollIntoView({behavior:'smooth',block:'center'});var sysInput=document.querySelector('#pressureForm [name=systolic]');if(sysInput)sysInput.focus();}return;}
                if(type==='wellbeing'){var el2=document.getElementById('wellbeingForm');if(el2){el2.scrollIntoView({behavior:'smooth',block:'center'});}return;}
                var mid=this.getAttribute('data-mid');
                api('mission-done',{mission_id:parseInt(mid)}).then(function(r){if(r.ok)loadToday();});
            });
        });
        document.querySelectorAll('.mood-btn').forEach(function(btn){
            btn.addEventListener('click',function(){pickMood(this);});
        });
         var pb=document.getElementById('pressureBtn');if(pb)pb.addEventListener('click',savePressure);
         var wb=document.getElementById('wellbeingBtn');if(wb)wb.addEventListener('click',saveWellbeing);
         var ab=document.getElementById('activityBtn');if(ab)ab.addEventListener('click',saveActivity);
         var nb=document.getElementById('nutritionBtn');if(nb)nb.addEventListener('click',saveNutrition);
        var nc=document.getElementById('todayNutritionCard');if(nc)nc.addEventListener('click',function(){var f=document.getElementById('nutritionForm');if(f)f.scrollIntoView({behavior:'smooth',block:'center'});});
        var wc=document.getElementById('todayWeightCard');if(wc)wc.addEventListener('click',function(){var f=document.getElementById('nutritionForm');if(f)f.scrollIntoView({behavior:'smooth',block:'center'});});
        var ap=document.getElementById('nfProteins');if(ap)ap.addEventListener('input',autoCalories);
        var af=document.getElementById('nfFats');if(af)af.addEventListener('input',autoCalories);
        var ac=document.getElementById('nfCarbs');if(ac)ac.addEventListener('input',autoCalories);

    });
}

function loadPathTab(){
    var pt=document.querySelector('.path-tab.on');
    if(pt&&pt.getAttribute('data-pt')==='milestones'){loadMilestones();return;}
    loadPath();
}

function loadPath(){
    api('path').then(function(d){
        if(!d.ok)return;
        var h='';
        d.levels.forEach(function(lv){
            var cls=lv.status==='done'?'done':(lv.status==='current'?'current':'locked');
            var icon=lv.status==='done'?'✅':(lv.status==='current'?'← Вы здесь':'🔒');
            h+='<div class="path-level '+cls+'"><div class="path-lv-icon">'+(lv.level<=2?'🌱🌿'[lv.level-1]:'🌳')+'</div><div><div class="path-lv-name" style="color:'+(lv.status==='done'?'var(--green)':(lv.status==='current'?'var(--accent)':'var(--text)'))+'">'+lv.name+'</div><div class="path-lv-sub">'+icon+'</div></div></div>';
        });
        document.getElementById('pathContent').innerHTML=h;
    });
}

function loadMilestones(){
    api('milestones').then(function(d){
        if(!d.ok)return;
        var h='';
        var pct=d.total>0?Math.round(d.total_unlocked/d.total*100):0;
        h+='<div class="ms-progress"><div class="ms-progress-bar"><div class="ms-progress-fill" style="width:'+pct+'%"></div></div><div class="ms-progress-txt">'+d.total_unlocked+' / '+d.total+'</div></div>';

        var levelNames=['','Первые шаги','Стабильность','Возвращение активности','Независимость','Новый маршрут'];
        var levelIcons=['','🌱','🌿','🌳','🌳','🌲'];
        for(var lv=1;lv<=5;lv++){
            var lvMs=d.milestones.filter(function(m){return parseInt(m.level_num)===lv;});
            if(lvMs.length===0)continue;
            var lvUnlocked=lvMs.filter(function(m){return parseInt(m.is_unlocked)===1;}).length;
            var lvAll=lvMs.length;
            var lvPct=Math.round(lvUnlocked/lvAll*100);
            var levelStatus=d.level>=lv?'done':'current';
            h+='<div class="ms-level '+levelStatus+'"><div class="ms-level-title">'+levelIcons[lv]+' '+levelNames[lv]+'</div><div class="ms-level-sub">'+lvUnlocked+' / '+lvAll+' · '+lvPct+'%</div></div>';

            // Stages within this level
            var stagesInLevel=d.stages.filter(function(s){return parseInt(s.level_num)===lv;});
            stagesInLevel.forEach(function(st){
                var stageMs=lvMs.filter(function(m){return parseInt(m.stage_num)===st.stage_num;});
                if(stageMs.length===0)return;
                var stageDone=stageMs.filter(function(m){return parseInt(m.is_unlocked)===1;}).length;
                h+='<div class="ms-stage"><div class="ms-stage-header"><span>✨ '+st.title+' ('+stageDone+'/'+st.total+')</span><span class="ms-stage-arr">▼</span></div><div class="ms-stage-body">';
                stageMs.forEach(function(m){
                    var msDone=parseInt(m.is_unlocked)===1;
                    var btnHtml='';
                    if(!msDone && parseInt(m.milestone_num)!==100)btnHtml='<button class="ms-unlock-btn" data-msnum="'+m.milestone_num+'">Отметить выполненным</button>';
                    h+='<div class="ms-item'+(msDone?' done':' locked')+'"><span class="ms-item-num">#'+m.milestone_num+'</span><span class="ms-item-icon">'+m.icon+'</span><div class="ms-item-info"><div class="ms-item-title">'+m.title+'</div><div class="ms-item-desc">'+m.description+'</div></div>'+btnHtml+'</div>';
                });
                h+='</div></div>';
            });
        }
        document.getElementById('pathContent').innerHTML=h;

        document.querySelectorAll('.ms-stage-header').forEach(function(sh){
            sh.addEventListener('click',function(){
                this.parentNode.classList.toggle('open');
            });
        });
        document.querySelectorAll('.ms-unlock-btn').forEach(function(btn){
            btn.addEventListener('click',function(){
                unlockMilestone(parseInt(this.getAttribute('data-msnum')));
            });
        });
    });
}

function loadGoals(){
    api('goals').then(function(d){
        if(!d.ok)return;
        var h='';
        if(d.micro_victory){
            h+='<div class="micro-zone" style="padding:14px;border-radius:10px;border:1px solid rgba(200,168,78,.28);margin-bottom:12px;background:linear-gradient(135deg,rgba(200,168,78,.12),rgba(200,168,78,.04))">';
            h+='<div style="display:flex;align-items:center;gap:10px"><span style="font-size:1.6rem">'+(d.micro_victory.icon||'☀️')+'</span><div><div style="font-size:.68rem;font-weight:700;color:#c8a84e;letter-spacing:.5px;text-transform:uppercase">Микро-победа дня</div><div style="font-size:.88rem;font-weight:600;color:var(--text);margin-top:4px">'+esc(d.micro_victory.text)+'</div></div></div>';
            h+='</div>';
        }
        h+='<div class="section-lbl">── Личные цели ──</div>';
        (d.goals||[]).forEach(function(item){
            var chk=item.is_checked==1;
            h+='<div class="lm-i'+(chk?' chk':'')+'" data-lmid="'+item.id+'"><div class="lm-box">'+(chk?'✓':'')+'</div><div class="lm-txt">'+esc(item.item_text)+'</div></div>';
        });
        h+='<div class="add-row"><input type="text" class="add-input" id="addLifeInput" placeholder="+ Новая личная цель"><button class="add-btn" id="addLifeBtn">Добавить</button></div>';
        document.getElementById('goalsContent').innerHTML=h;

        document.querySelectorAll('.lm-i').forEach(function(el){
            el.addEventListener('click',function(){
                var lmid=parseInt(this.getAttribute('data-lmid'));
                var chk=!this.classList.contains('chk');
                api('life-map-check',{item_id:lmid,is_checked:chk?1:0}).then(function(r){if(r.ok)loadGoals();});
            });
        });
        document.getElementById('addLifeBtn').addEventListener('click',function(){
            var txt=document.getElementById('addLifeInput').value.trim();
            if(!txt)return;
            api('life-map-add',{text:txt}).then(function(r){if(r.ok)loadGoals();});
        });
    });
}

function loadStory(){
    api('story').then(function(d){
        if(!d.ok)return;
        var h='<div class="story-list">';
        var months=['янв','фев','мар','апр','май','июн','июл','авг','сен','окт','ноя','дек'];
        var lastDate='';
        (d.entries||[]).forEach(function(e){
            var dt=e.created_at||'';
            var dd=dt.substr(8,2),mm=parseInt(dt.substr(5,2))-1,dLabel=dd+' '+months[mm];
            if(dLabel!==lastDate){
                if(lastDate)h+='</div></div>';
                h+='<div class="story-date">'+dLabel+'</div><div>';
                lastDate=dLabel;
            }
            var desc=e.description?'<div class="story-s">'+esc(e.description)+'</div>':'';
            h+='<div class="story-i"><span class="story-ic">'+(e.icon||'✨')+'</span><div><div class="story-t">'+esc(e.title)+'</div>'+desc+'</div></div>';
        });
        if(lastDate)h+='</div></div>';
        h+='</div>';
        h+='<div style="margin-top:16px;padding:10px 14px;border-radius:10px;background:var(--card);border:1px dashed var(--border)">';
        h+='<div style="font-size:.68rem;font-weight:700;color:var(--muted);margin-bottom:4px">Сегодня я впервые...</div>';
        h+='<div class="add-row"><input type="text" class="add-input" id="addStoryInput" placeholder="поднялся по лестнице без помощи"><button class="add-btn" id="addStoryBtn">✎</button></div></div>';
        document.getElementById('storyContent').innerHTML=h;
        document.getElementById('addStoryBtn').addEventListener('click',function(){
            var txt=document.getElementById('addStoryInput').value.trim();
            if(!txt)return;
            api('story-add',{title:txt,icon:'✨'}).then(function(r){if(r.ok)loadStory();});
        });
    });
}

function loadSettings(){
    renderSettings();
}
function renderSettings(){
    var h='';
    h+='<div class="section-lbl">Профиль</div>';
    h+='<div class="settings-row"><span>Имя</span><span class="settings-val"><?=htmlspecialchars($user['name'])?></span></div>';
    h+='<div class="settings-row"><span>Маршрут</span><span class="settings-val"><?=htmlspecialchars(($routeIcons[$route]??'').' '.($routeNames[$route]??''))?></span></div>';
    h+='<div class="settings-row"><span>Уровень</span><span class="settings-val"><?=htmlspecialchars($levelNames[$user['current_level']]??'1 Первые шаги 🌱')?></span></div>';
    h+='<div class="settings-row"><span>Телефон</span><span class="settings-val"><?=htmlspecialchars($user['phone']?:'Не указан')?></span></div>';
    var subDays=<?=$subDaysLeft?>;
    h+='<div class="settings-row"><span>📅 Подписка</span><span class="settings-val" style="font-size:1rem;font-weight:800;'+(subDays>0?(subDays<7?'color:var(--rose)':'color:var(--green)'):'color:var(--muted)')+'">'+(subDays>0?subDays:'—')+'</span></div>';

    h+='<div class="section-lbl">Паспорт восстановления</div>';
    h+='<div class="passport"><div class="pp-name">Паспорт · <?=htmlspecialchars($user['name'])?></div>';
    h+='<div class="pp-grid">';
    h+='<div class="pp-st"><div class="pp-lbl">Маршрут</div><div class="pp-val ac"><?=htmlspecialchars($routeNames[$route]??'')?></div></div>';
    h+='<div class="pp-st"><div class="pp-lbl">Уровень</div><div class="pp-val ac"><?=htmlspecialchars($levelNames[$user['current_level']]??'1')?></div></div>';
    h+='<div class="pp-st"><div class="pp-lbl">День пути</div><div class="pp-val"><?=$user['day_number']?></div></div>';
    h+='<div class="pp-st"><div class="pp-lbl">Стрик</div><div class="pp-val gl">🔥 <?=$user['streak_days']?> дней</div></div>';
    h+='</div></div>';

    h+='<div class="section-lbl">Возможности тарифа</div>';
    h+='<div class="settings-row"><span>🔴 Напоминания о контроле</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Сегодня»</span></div>';
    h+='<div class="settings-row"><span>🏋️ Ежедневные упражнения</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Сегодня»</span></div>';
    h+='<div class="settings-row"><span>❤️ Трекер давления</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Сегодня»</span></div>';
    h+='<div class="settings-row"><span>📓 Дневник здоровья</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Дневник»</span></div>';
    h+='<div class="settings-row"><span>📚 Материалы и рекомендации</span><span class="settings-val" style="color:var(--green)">✅ В разделе «Материалы»</span></div>';
    h+='<div style="font-size:.68rem;color:var(--muted);margin-bottom:12px;text-align:center"><a href="pay.php" style="color:var(--accent)">Управление подпиской →</a></div>';

    h+='<div class="section-lbl">Реферальная ссылка</div>';
    h+='<div class="settings-row"><code style="font-size:.68rem;color:var(--accent)">https://renovavia.ru/register?ref=<?=htmlspecialchars($user['ref_code'])?></code><span class="settings-val" id="refCopyBtn" style="cursor:pointer">Скопировать</span></div>';

    h+='<div class="section-lbl">Согласия</div>';
<?php
    $cLabels = ['personal'=>'Согласие на обработку ПДн (регистрация на сайте)','health'=>'Согласие на обработку медицинских данных','analytics'=>'Согласие на аналитические cookie','functional'=>'Согласие на функциональные cookie'];
    $cIcons = ['personal'=>'📋','health'=>'🏥','analytics'=>'📊','functional'=>'⚙️'];
    db()->exec("CREATE TABLE IF NOT EXISTS consents (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL,consent_type ENUM('personal','health','analytics','functional') NOT NULL,granted TINYINT(1) NOT NULL DEFAULT 1,ip VARCHAR(45) NOT NULL DEFAULT '',user_agent VARCHAR(500) NOT NULL DEFAULT '',granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,revoked_at DATETIME DEFAULT NULL,INDEX idx_user_type (user_id, consent_type),INDEX idx_granted (granted),INDEX idx_revoked_at (revoked_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $cStmt = db()->prepare("SELECT consent_type, granted_at, revoked_at, ip FROM consents WHERE user_id = ? AND granted_at IS NOT NULL ORDER BY granted_at DESC");
    $cStmt->execute([$userId]);
    $cRows = $cStmt->fetchAll();
    $cLatest = [];
    foreach ($cRows as $cr) {
        $ct = $cr['consent_type'];
        if (!isset($cLatest[$ct])) $cLatest[$ct] = $cr;
    }
    $hasConsents = false;
    foreach ($cLatest as $ct => $cr):
        $hasConsents = true;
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
<?php if (!$hasConsents): ?>
    h+='<div style="font-size:.72rem;color:var(--muted);padding:8px 0">Согласия не найдены</div>';
<?php endif; ?>

    h+='<div class="section-lbl">Двухфакторная аутентификация (2FA)</div>';
    h+='<div id="totp-settings">';
    if (TOTP_ENABLED) {
        h+='<div class="settings-row"><span>Статус</span><span class="settings-val" style="color:var(--green)">Включена</span></div>';
        h+='<div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap"><button class="primary-btn" id="btn-totp-switch" style="font-size:.75rem">Переключить ключ</button><button class="danger-btn" id="btn-totp-disable-show" style="font-size:.75rem">Отключить 2FA</button></div>';
    } else {
        h+='<div style="font-size:.75rem;color:var(--muted);margin-bottom:8px">Используйте приложение-аутентификатор (Google Authenticator, Authy) для повышения безопасности входа.</div>';
        h+='<div style="margin-top:4px"><button class="primary-btn" id="btn-totp-setup" style="font-size:.75rem">Настроить 2FA</button></div>';
    }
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

    h+='<div class="section-lbl" style="color:var(--rose)">Опасная зона</div>';
    h+='<div style="margin-top:8px"><button class="danger-btn" id="revokeHealthBtn">Отозвать согласие на медданные</button><button class="danger-btn" id="deleteAccountBtn">Удалить аккаунт</button></div>';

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
}

function loadRiskMap(){
    api('risk-map').then(function(d){
        if(!d.ok){document.getElementById('riskContent').innerHTML='<div style="padding:20px;text-align:center;color:var(--muted)">Ошибка загрузки</div>';return;}
        var h='';
        var riskIcons={pressure:'🩸',wellbeing:'🙂',weight:'⚖️',activity:'🚶',analyses:'🩺',sleep:'😴'};
        h+='<div class="risk-card">';
        h+='<div class="risk-score '+d.level+'">'+d.score+'</div>';
        h+='<div class="risk-label">'+d.label+'</div>';
        h+='<div class="risk-score-sub">0 — низкий · 100 — высокий</div>';
        h+='<div class="risk-note">Основано на давлении, самочувствии, весе, активности и сроках анализов. RenovaVia не ставит диагноз — обратитесь к врачу при ухудшении.</div>';
        h+='</div>';
        if(d.factors && d.factors.length){
            h+='<div class="todo-t" style="margin-top:16px">Факторы риска</div><div class="risk-factors">';
            d.factors.forEach(function(f){
                h+='<div class="risk-factor"><div style="display:flex;align-items:center;gap:8px"><span style="font-size:1.1rem">'+(riskIcons[f.key]||'📋')+'</span><div><div style="font-weight:700;font-size:.8rem">'+f.label+'</div><div class="rf-val">'+f.desc+' · '+f.value+'</div></div></div><span class="rf-status '+f.status+'">'+(f.status==='ok'?'✓ Норма':(f.status==='attention'?'! Внимание':'✕ Нет данных'))+'</span></div>';
            });
            h+='</div>';
        }
        document.getElementById('riskContent').innerHTML=h;
    });
}

function loadFamily(){
    Promise.all([api('family-index'),api('today')]).then(function(results){
        var d=results[0],td=results[1];
        if(!d.ok){document.getElementById('familyContent').innerHTML='<div style="padding:20px;text-align:center;color:var(--muted)">Ошибка загрузки</div>';return;}
        var idx=td&&td.ok?td.index:null;
        var u=td&&td.ok?td.user:{};
        var h='';
        h+='<div class="card" style="text-align:center;padding:22px;margin-bottom:14px">';
        h+='<div style="font-size:2rem">👨‍👩‍👧</div>';
        h+='<div style="font-weight:700;margin-top:6px">Семейный индекс</div>';
        if(d.members>0){
            h+='<div style="font-size:2rem;font-weight:800;color:var(--accent);margin-top:8px">'+d.index+'</div>';
            h+='<div style="font-size:.75rem;color:var(--muted);margin-top:4px">из 100 · '+d.members+' '+plRu(d.members,'участник','участника','участников')+'</div>';
        }else{
            h+='<div style="font-size:.8rem;color:var(--muted);margin-top:8px;line-height:1.4">Семья пока не подключена. Пригласите близких, чтобы они видели ваш маршрут и могли поддерживать.</div>';
            h+='<button class="add-btn" style="margin-top:12px" disabled>Скоро: пригласить родственника</button>';
        }
        h+='</div>';

        if(idx){
            var ax=['Движение','Давление','Дневник','ИМТ','Настроение','Миссии'];
            var av=[idx.activity_score||0,idx.pressure_score||0,idx.diary_score||0,idx.bmi_score||0,idx.mood_score||0,idx.missions_score||0];
            var N=6,cx=100,cy=100,maxR=70;
            var pts=av.map(function(v,i){
                var ang=-Math.PI/2+i*2*Math.PI/N;
                var r=(v/100)*maxR;
                return [cx+Math.cos(ang)*r,cy+Math.sin(ang)*r];
            });
            var polyStr=pts.map(function(p){return p[0].toFixed(1)+','+p[1].toFixed(1);}).join(' ');
            var gridRings=[25,50,75,100];
            var gridSvg='';
            gridRings.forEach(function(g){
                var gp=[];
                for(var i=0;i<N;i++){var ang=-Math.PI/2+i*2*Math.PI/N;var r=(g/100)*maxR;gp.push((cx+Math.cos(ang)*r).toFixed(1)+','+(cy+Math.sin(ang)*r).toFixed(1));}
                gridSvg+='<polygon points="'+gp.join(' ')+'" fill="none" stroke="#e8e6e1" stroke-width="1"/>';
            });
            var axisSvg='';
            for(var i=0;i<N;i++){var ang=-Math.PI/2+i*2*Math.PI/N;axisSvg+='<line x1="'+cx+'" y1="'+cy+'" x2="'+(cx+Math.cos(ang)*maxR).toFixed(1)+'" y2="'+(cy+Math.sin(ang)*maxR).toFixed(1)+'" stroke="#e8e6e1" stroke-width="1"/>';}
            var labels='';
            ax.forEach(function(l,i){var ang=-Math.PI/2+i*2*Math.PI/N;var lx=cx+Math.cos(ang)*(maxR+14);var ly=cy+Math.sin(ang)*(maxR+14);labels+='<text x="'+lx.toFixed(1)+'" y="'+ly.toFixed(1)+'" text-anchor="middle" dominant-baseline="middle" font-size="8" fill="#7c8290" font-family="PT Sans">'+l+'</text>';});

            h+='<div class="card" style="padding:18px;margin-bottom:14px">';
            h+='<div style="font-size:.78rem;font-weight:700;color:var(--accent);margin-bottom:8px;text-align:center">Колесо восстановления</div>';
            h+='<svg viewBox="0 0 200 200" style="width:100%;max-width:240px;margin:0 auto;display:block">'+gridSvg+axisSvg+'<polygon points="'+polyStr+'" fill="rgba(46,211,165,.15)" stroke="#2ED3A5" stroke-width="2"/>'+pts.map(function(p){return '<circle cx="'+p[0].toFixed(1)+'" cy="'+p[1].toFixed(1)+'" r="3" fill="#1b998b"/>';}).join('')+labels+'</svg>';
            h+='<div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin-top:8px">';
            ax.forEach(function(l,i){h+='<div style="font-size:.62rem;color:var(--muted)">'+l+': <b style="color:var(--accent)">'+av[i]+'%</b></div>';});
            h+='</div>';
            h+='</div>';
        }

        document.getElementById('familyContent').innerHTML=h;
    });
}

function loadTree(){
    Promise.all([api('today'), api('milestones'), api('goals')]).then(function(results){
        var d=results[0],ms=results[1],gl=results[2];
        if(!d.ok){document.getElementById('treeContent').innerHTML='<div style="padding:20px;text-align:center;color:var(--muted)">Ошибка загрузки</div>';return;}
        var u=d.user||{};
        var lv=u.level||1;
        var missions=d.missions||[];
        var doneToday=0;
        missions.forEach(function(m){if(m.is_done==1)doneToday++;});

        var msUnlocked=ms.ok?ms.total_unlocked:0;
        var goalsDone=0;
        if(gl.ok){gl.goals.forEach(function(g){if(g.is_checked==1)goalsDone++;});}

        var leafScore=doneToday+(u.streak_days||0);
        var fruitScore=goalsDone+Math.floor((u.day_number||0)/7);
        var silver=msUnlocked;
        var treePct=Math.round(msUnlocked/100*100);
        var routeIcons={'A_light':'☀️','B_motor':'🦵','C_speech':'🗣️','D_cognitive':'🧠','E_complex':'🔄'};

        var treeSvgs={
            1:'<ellipse cx="100" cy="210" rx="40" ry="6" fill="rgba(27,153,139,.08)"/><path d="M100 208 L100 160" stroke="#2ED3A5" stroke-width="5" stroke-linecap="round"/><circle cx="100" cy="155" r="14" fill="rgba(46,211,165,.12)" stroke="rgba(46,211,165,.3)" stroke-width="1.5"/>',
            2:'<ellipse cx="100" cy="210" rx="50" ry="6" fill="rgba(27,153,139,.08)"/><path d="M100 208 C98 185 96 160 97 135 C98 110 99 85 100 65" stroke="#2ED3A5" stroke-width="5" stroke-linecap="round" opacity=".6"/><path d="M97 130 C88 122 78 118 68 116" stroke="#2ED3A5" stroke-width="3" stroke-linecap="round" opacity=".4"/><path d="M100 100 C108 92 118 88 128 86" stroke="#1b998b" stroke-width="3" stroke-linecap="round" opacity=".4"/>',
            3:'<ellipse cx="100" cy="210" rx="60" ry="7" fill="rgba(27,153,139,.08)"/><path d="M97 208 C94 180 92 150 95 120 C97 95 99 75 100 55" stroke="#2ED3A5" stroke-width="6" stroke-linecap="round" opacity=".6"/><path d="M103 208 C106 180 108 150 105 120 C103 95 101 75 100 55" stroke="#1b998b" stroke-width="6" stroke-linecap="round" opacity=".5"/><path d="M98 130 C85 118 70 112 55 108" stroke="#2ED3A5" stroke-width="3" stroke-linecap="round" opacity=".35"/><path d="M102 115 C115 103 130 97 145 94" stroke="#1b998b" stroke-width="3" stroke-linecap="round" opacity=".35"/><path d="M99 85 C88 75 78 70 65 66" stroke="#2ED3A5" stroke-width="2" stroke-linecap="round" opacity=".3"/><path d="M101 75 C112 65 125 60 135 58" stroke="#1b998b" stroke-width="2" stroke-linecap="round" opacity=".3"/>',
            4:'<ellipse cx="100" cy="210" rx="70" ry="7" fill="rgba(27,153,139,.08)"/><path d="M96 208 C92 180 88 150 92 115 C95 88 98 65 100 45" stroke="#2ED3A5" stroke-width="7" stroke-linecap="round" opacity=".65"/><path d="M104 208 C108 180 112 150 108 115 C105 88 102 65 100 45" stroke="#1b998b" stroke-width="7" stroke-linecap="round" opacity=".55"/><path d="M97 140 C82 128 65 120 48 116" stroke="#2ED3A5" stroke-width="4" stroke-linecap="round" opacity=".4"/><path d="M103 120 C118 108 135 100 152 96" stroke="#1b998b" stroke-width="4" stroke-linecap="round" opacity=".4"/><path d="M98 90 C85 80 72 74 58 70" stroke="#2ED3A5" stroke-width="3" stroke-linecap="round" opacity=".35"/><path d="M102 78 C115 68 128 62 142 58" stroke="#1b998b" stroke-width="3" stroke-linecap="round" opacity=".35"/><path d="M99 55 C90 48 80 44 70 42" stroke="#2ED3A5" stroke-width="2" stroke-linecap="round" opacity=".3"/><path d="M101 50 C110 43 120 39 130 37" stroke="#1b998b" stroke-width="2" stroke-linecap="round" opacity=".3"/>',
            5:'<ellipse cx="100" cy="210" rx="75" ry="8" fill="rgba(27,153,139,.1)"/><path d="M95 208 C90 180 85 150 90 110 C94 82 97 58 100 38" stroke="#2ED3A5" stroke-width="8" stroke-linecap="round" opacity=".7"/><path d="M105 208 C110 180 115 150 110 110 C106 82 103 58 100 38" stroke="#1b998b" stroke-width="8" stroke-linecap="round" opacity=".6"/><path d="M96 145 C78 132 58 124 40 120" stroke="#2ED3A5" stroke-width="4" stroke-linecap="round" opacity=".45"/><path d="M104 125 C122 112 142 104 160 100" stroke="#1b998b" stroke-width="4" stroke-linecap="round" opacity=".45"/><path d="M97 95 C82 85 66 79 50 75" stroke="#2ED3A5" stroke-width="3" stroke-linecap="round" opacity=".4"/><path d="M103 82 C118 72 134 66 150 62" stroke="#1b998b" stroke-width="3" stroke-linecap="round" opacity=".4"/><path d="M98 60 C86 52 74 48 62 46" stroke="#2ED3A5" stroke-width="2" stroke-linecap="round" opacity=".35"/><path d="M102 55 C114 47 126 43 138 41" stroke="#1b998b" stroke-width="2" stroke-linecap="round" opacity=".35"/>'
        };

        // Dynamic leaf/fruit positions per level
        var leafSpots={
            1:[],2:[[68,108],[128,78]],3:[[55,99],[145,85],[80,79],[120,69]],4:[[48,107],[152,87],[70,64],[130,52],[85,49],[115,44]],5:[[40,111],[160,91],[62,40],[138,35],[50,67],[150,54],[75,49],[125,46]]
        };
        var fruitSpots={
            1:[],2:[[68,114],[128,84]],3:[[55,105],[145,91],[100,50]],4:[[48,113],[152,93],[100,40],[58,70],[142,58]],5:[[40,117],[160,97],[100,35],[50,73],[150,60]]
        };
        var crownCenters={
            1:[100,155],2:[100,60],3:[100,50],4:[100,40],5:[100,35]
        };

        // Compute how many leaves & fruits to draw
        var maxLeaves=Math.min(leafScore,8);
        var maxFruits=Math.min(fruitScore,5);
        var actualLeaves=Math.min(maxLeaves,(leafSpots[lv]||[]).length);
        var actualFruits=Math.min(maxFruits,(fruitSpots[lv]||[]).length);
        // Crown radius grows with progress
        var crownR=10+Math.round(msUnlocked/100*16);

        var svgParts=[treeSvgs[lv]||treeSvgs[1]];
        // Crown circle
        var cc=crownCenters[lv]||crownCenters[1];
        svgParts.push('<circle cx="'+cc[0]+'" cy="'+cc[1]+'" r="'+crownR+'" fill="rgba(46,211,165,'+(0.08+msUnlocked/100*0.1)+')" stroke="rgba(46,211,165,'+(0.12+msUnlocked/100*0.15)+')" stroke-width="1"/>');
        // Draw leaves
        var lsp=leafSpots[lv]||[];
        for(var li=0;li<actualLeaves&&li<lsp.length;li++){
            var sz=5+Math.floor(Math.random()*4);
            svgParts.push('<ellipse cx="'+lsp[li][0]+'" cy="'+lsp[li][1]+'" rx="'+sz+'" ry="'+(sz-2)+'" fill="rgba(46,211,165,.35)" transform="rotate('+(li*45)+','+lsp[li][0]+','+lsp[li][1]+')"/>');
        }
        // Draw fruits
        var fsp=fruitSpots[lv]||[];
        for(var fi=0;fi<actualFruits&&fi<fsp.length;fi++){
            svgParts.push('<circle cx="'+fsp[fi][0]+'" cy="'+fsp[fi][1]+'" r="6" fill="rgba(200,168,78,.5)" stroke="rgba(200,168,78,.7)" stroke-width="1"/>');
            svgParts.push('<circle cx="'+(fsp[fi][0]-2)+'" cy="'+(fsp[fi][1]-2)+'" r="2" fill="rgba(255,255,200,.4)"/>');
        }

        var lvNames=['','Первые шаги','Стабильность','Возвращение активности','Независимость','Новый маршрут'];
        var lvIcons=['','🌱','🌿','🌳','🌳','🌲'];

        var h='';
        h+='<div style="text-align:center;padding:12px 0">';
        h+='<svg viewBox="0 0 200 220" style="width:220px;height:240px" fill="none">'+svgParts.join('')+'</svg>';
        h+='</div>';

        h+='<div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">';
        h+='<div style="padding:6px 12px;border-radius:8px;background:var(--card);border:1px solid var(--border);text-align:center"><div style="font-size:.88rem;font-weight:800;color:var(--accent)">'+leafScore+'</div><div style="font-size:.52rem;color:var(--muted)">🌿 Листья</div></div>';
        h+='<div style="padding:6px 12px;border-radius:8px;background:var(--card);border:1px solid var(--border);text-align:center"><div style="font-size:.88rem;font-weight:800;color:var(--gold)">'+fruitScore+'</div><div style="font-size:.52rem;color:var(--muted)">🍎 Плоды</div></div>';
        h+='<div style="padding:6px 12px;border-radius:8px;background:var(--card);border:1px solid var(--border);text-align:center"><div style="font-size:.88rem;font-weight:800;color:#a0aec0">'+silver+'</div><div style="font-size:.52rem;color:var(--muted)">⭐ Вехи</div></div>';
        h+='</div>';

        h+='<div style="padding:14px;border-radius:12px;background:var(--card);border:1px solid var(--border);margin-bottom:12px">';
        h+='<div style="display:flex;align-items:center;gap:8px;margin-bottom:8px"><span style="font-size:1.2rem">'+(routeIcons[u.route]||'🌿')+'</span><span style="font-weight:700;font-size:.82rem">Маршрут: '+(u.route_name||'')+'</span></div>';
        h+='<div style="display:flex;align-items:center;gap:8px"><span style="font-size:1.1rem">'+lvIcons[lv]+'</span><span style="font-size:.78rem">Уровень '+lv+' · '+lvNames[lv]+'</span></div>';
        h+='<div style="margin-top:8px">';
        h+='<div style="display:flex;justify-content:space-between;font-size:.62rem;color:var(--muted);margin-bottom:2px"><span>🏆 '+msUnlocked+' / 100 вех</span><span>'+treePct+'%</span></div>';
        h+='<div style="height:6px;border-radius:3px;background:var(--bg-alt);overflow:hidden"><div style="height:100%;width:'+treePct+'%;border-radius:3px;background:linear-gradient(90deg,var(--accent),#2ED3A5);transition:width .5s"></div></div>';
        h+='</div></div>';

        // Next levels preview
        h+='<div style="padding:14px;border-radius:12px;background:var(--card);border:1px solid var(--border);margin-bottom:12px">';
        h+='<div style="font-size:.72rem;font-weight:700;color:var(--muted);margin-bottom:8px">🌳 Рост дерева</div>';
        var levelMs=[20,40,60,80,100];
        for(var li=1;li<=5;li++){
            var msNeed=levelMs[li-1];
            var unlocked=msUnlocked>=msNeed;
            var fillW=li===lv?(msUnlocked-((li-1)*20))/20*100:0;
            if(fillW>100)fillW=100;
            h+='<div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;opacity:'+(unlocked?1:0.5)+'">';
            h+='<span style="font-size:14px;flex-shrink:0">'+(unlocked?'✅':'🔜')+'</span>';
            h+='<span style="font-size:.7rem;flex:1">'+lvIcons[li]+' '+lvNames[li]+'</span>';
            h+='<span style="font-size:.65rem;color:var(--muted)">'+msNeed+' вех</span>';
            if(li===lv){
                h+='<div style="width:40px;height:4px;border-radius:2px;background:var(--bg-alt);overflow:hidden"><div style="height:100%;width:'+fillW+'%;background:var(--accent);border-radius:2px"></div></div>';
            }
            h+='</div>';
        }
        h+='</div>';

        // Goals on tree
        h+='<div style="padding:14px;border-radius:12px;background:var(--card);border:1px solid var(--border)">';
        h+='<div style="font-size:.72rem;font-weight:700;color:var(--muted);margin-bottom:8px">🎯 Цели на дереве</div>';
        if(gl.ok){
            (gl.goals||[]).forEach(function(g){
                var chk=g.is_checked==1;
                h+='<div style="display:flex;align-items:center;gap:6px;padding:3px 0;font-size:.7rem;opacity:'+(chk?1:0.6)+'">';
                h+='<span>'+(chk?'🍎':'○')+'</span><span style="flex:1">'+esc(g.item_text)+'</span>';
                if(chk)h+='<span style="color:var(--green);font-size:.6rem">✓</span>';
                h+='</div>';
            });
            if(!gl.goals.length)h+='<div style="font-size:.65rem;color:var(--muted)">Добавьте цели в разделе «Мои цели»</div>';
        }
        h+='</div>';

        document.getElementById('treeContent').innerHTML=h;
    });
}

function loadPassport(){
    api('passport').then(function(d){
        if(!d.ok){
            document.getElementById('passportContent').innerHTML='<div style="color:var(--rose);padding:14px;text-align:center">'+(d.error||'Ошибка')+'</div>';
            return;
        }
        var h='<div class="passport">';

        // --- Section 1: Личная карточка ---
        var u=d.user;
        h+='<div class="pp-section"><div class="pp-section-title">📋 Личная карточка</div>';
        h+='<div class="pp-grid">';
        h+='<div class="pp-st"><div class="pp-lbl">Имя</div><div class="pp-val">'+(u.name||'—')+'</div></div>';
        h+='<div class="pp-st"><div class="pp-lbl">Маршрут</div><div class="pp-val ac">'+(u.route_name||'—')+'</div></div>';
        h+='<div class="pp-st"><div class="pp-lbl">Уровень</div><div class="pp-val ac">'+(u.level_name||'—')+'</div></div>';
        h+='<div class="pp-st"><div class="pp-lbl">День пути</div><div class="pp-val">'+(u.day_number||1)+'</div></div>';
        h+='<div class="pp-st"><div class="pp-lbl">Стрик</div><div class="pp-val gl">🔥 '+(u.streak_days||0)+' '+plRu(u.streak_days||0,'день','дня','дней')+'</div></div>';
        h+='<div class="pp-st"><div class="pp-lbl">Статус</div><div class="pp-val">'+(u.verified?'✅ Верифицирован':'⏳ Не верифицирован')+'</div></div>';
        h+='</div></div>';

        // --- Section 2: Индекс восстановления ---
        var idx=d.index;
        h+='<div class="pp-section"><div class="pp-section-title">📊 Индекс восстановления</div>';
        h+='<div class="pp-card" style="text-align:center">';
        if(idx&&idx.total!==null){
            var idxCls='low';
            if(idx.total>=70)idxCls='high';else if(idx.total>=40)idxCls='mid';
            h+='<div class="pp-index-ring '+idxCls+'">'+idx.total+'</div>';
            h+='<div style="font-size:.72rem;color:var(--muted);margin-bottom:4px">из 100</div>';
            h+='<div class="pp-subscores">';
            h+='<div class="pp-sub"><div class="pp-sub-val">'+idx.pressure+'</div><div class="pp-sub-lbl">Давление</div></div>';
            h+='<div class="pp-sub"><div class="pp-sub-val">'+idx.activity+'</div><div class="pp-sub-lbl">Активность</div></div>';
            h+='<div class="pp-sub"><div class="pp-sub-val">'+idx.mood+'</div><div class="pp-sub-lbl">Настроение</div></div>';
            h+='<div class="pp-sub"><div class="pp-sub-val">'+idx.diary+'</div><div class="pp-sub-lbl">Дневник</div></div>';
            h+='<div class="pp-sub"><div class="pp-sub-val">'+idx.missions+'</div><div class="pp-sub-lbl">Миссии</div></div>';
            h+='<div class="pp-sub"><div class="pp-sub-val">'+idx.bmi+'</div><div class="pp-sub-lbl">ИМТ</div></div>';
            h+='</div>';
        } else {
            h+='<div style="padding:20px;color:var(--muted)">Нет данных для расчёта индекса</div>';
        }
        h+='</div></div>';

        // --- Section 3: Динамика индекса ---
        h+='<div class="pp-section"><div class="pp-section-title">📈 Динамика индекса (7 дней)</div>';
        h+='<div class="pp-card">';
        if(d.index_history&&d.index_history.length>0){
            var maxVal=100;
            d.index_history.forEach(function(r){
                var pct=(r.total/maxVal*100)||0;
                var dayLabel=r.date.slice(5);
                var barColors=['rose','gold','green'];
                var barIdx=r.total>=70?2:(r.total>=40?1:0);
                h+='<div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">';
                h+='<div style="font-size:.55rem;color:var(--muted);min-width:36px">'+dayLabel+'</div>';
                h+='<div style="flex:1;height:12px;border-radius:6px;background:var(--border);overflow:hidden">';
                h+='<div style="height:100%;width:'+pct+'%;border-radius:6px;background:var(--'+barColors[barIdx]+');transition:width .3s"></div></div>';
                h+='<div style="font-size:.65rem;font-weight:700;color:var(--text);min-width:20px;text-align:right">'+r.total+'</div>';
                h+='</div>';
            });
        } else {
            h+='<div style="color:var(--muted);text-align:center;padding:10px">Недостаточно данных</div>';
        }
        h+='</div></div>';

        // --- Section 4: Прогресс по вехам ---
        var ms=d.milestones;
        h+='<div class="pp-section"><div class="pp-section-title">🏆 Прогресс по вехам</div>';
        h+='<div class="pp-card">';
        h+='<div class="pp-row"><span class="pp-row-lbl">Всего разблокировано</span><span class="pp-row-val">'+ms.unlocked+' / '+ms.total+' ('+ms.pct+'%)</span></div>';
        h+='<div style="height:8px;border-radius:4px;background:var(--border);margin:6px 0 8px;overflow:hidden">';
        h+='<div style="height:100%;width:'+ms.pct+'%;border-radius:4px;background:var(--accent)"></div></div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Уровень '+u.level+':</span><span class="pp-row-val">'+ms.level_progress.unlocked+' / '+ms.level_progress.total+' вех</span></div>';
        if(ms.next){
            h+='<div class="pp-row"><span class="pp-row-lbl">Следующая веха #'+ms.next.num+':</span><span class="pp-row-val">'+ms.next.icon+' '+ms.next.title+'</span></div>';
        }
        h+='</div></div>';

        // --- Section 5: Ключевые метрики ---
        var m=d.metrics;
        h+='<div class="pp-section"><div class="pp-section-title">❤️ Ключевые метрики</div>';
        h+='<div class="pp-card">';
        h+='<div style="font-weight:600;margin-bottom:4px;font-size:.72rem">Давление</div>';
        if(m.pressure&&m.pressure.length>0){
            m.pressure.forEach(function(p){
                h+='<div class="pp-row"><span class="pp-row-lbl">'+(p.after_exercise?'🏃 После нагрузки':'🛌 В покое')+' · '+p.time+'</span><span class="pp-row-val">'+p.systolic+'/'+p.diastolic+(p.pulse?' · '+p.pulse+' уд/мин':'')+'</span></div>';
            });
        } else { h+='<div style="color:var(--muted);font-size:.7rem;margin-bottom:6px">Нет измерений сегодня</div>'; }

        h+='<div style="font-weight:600;margin:6px 0 4px;font-size:.72rem">Самочувствие</div>';
        if(m.wellbeing&&m.wellbeing.length>0){
            m.wellbeing.forEach(function(w){
                h+='<div class="pp-row"><span class="pp-row-lbl">'+w.time+'</span><span class="pp-row-val">Настроение '+w.mood+'/5 · Энергия '+w.energy+'/5 · Сон '+w.sleep+'/5</span></div>';
            });
        } else { h+='<div style="color:var(--muted);font-size:.7rem;margin-bottom:6px">Нет записей сегодня</div>'; }

        h+='<div style="font-weight:600;margin:6px 0 4px;font-size:.72rem">Активность</div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Шаги</span><span class="pp-row-val">'+m.activity.steps+'</span></div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Прогулка</span><span class="pp-row-val">'+m.activity.walk_min+' мин</span></div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Вода</span><span class="pp-row-val">'+m.activity.water_l+' л</span></div>';

        h+='<div style="font-weight:600;margin:6px 0 4px;font-size:.72rem">Миссии</div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Выполнено</span><span class="pp-row-val">'+m.missions.done+' / '+m.missions.total+'</span></div>';
        if(m.missions.list&&m.missions.list.length>0){
            m.missions.list.forEach(function(mi){
                var doneIcon=mi.is_done==1?'✅':'⬜';
                h+='<div class="pp-mission-row"><span>'+doneIcon+'</span><span style="font-size:.7rem">'+(mi.title||'')+'</span></div>';
            });
        }
        h+='</div></div>';

        // --- Section 6: Достижения ---
        h+='<div class="pp-section"><div class="pp-section-title">🏅 Достижения ('+d.achievements.length+')</div>';
        if(d.achievements&&d.achievements.length>0){
            h+='<div class="pp-ach-grid">';
            d.achievements.forEach(function(a){
                var dt=a.unlocked_at?a.unlocked_at.slice(0,10):'';
                h+='<div class="pp-ach-item"><div class="pp-ach-icon">'+a.icon+'</div><div><div class="pp-ach-text">'+a.title+'</div><div class="pp-ach-date">'+(dt||'')+'</div></div></div>';
            });
            h+='</div>';
        } else {
            h+='<div class="pp-card" style="color:var(--muted);text-align:center">Пока нет достижений</div>';
        }
        h+='</div>';

        // --- Section 7: Карта жизни ---
        h+='<div class="pp-section"><div class="pp-section-title">🗺️ Карта жизни</div>';
        if(d.life_map&&d.life_map.items&&d.life_map.items.length>0){
            h+='<div class="pp-card">';
            h+='<div class="pp-row"><span class="pp-row-lbl">Выполнено пунктов</span><span class="pp-row-val">'+d.life_map.checked+' / '+d.life_map.total+'</span></div>';
            d.life_map.items.forEach(function(it){
                var ck=it.is_checked==1?'✅':'⬜';
                h+='<div class="pp-mission-row"><span>'+ck+'</span><span style="font-size:.7rem">'+(it.item_text||'')+'</span></div>';
            });
            h+='</div>';
        } else {
            h+='<div class="pp-card" style="color:var(--muted);text-align:center">Карта жизни не заполнена</div>';
        }
        h+='</div>';

        // --- Section 8: Цели ---
        h+='<div class="pp-section"><div class="pp-section-title">🎯 Цели</div>';
        if(d.goals&&d.goals.length>0){
            d.goals.forEach(function(g){
                h+='<div class="pp-card">';
                h+='<div style="display:flex;align-items:center;gap:6px;margin-bottom:4px">';
                h+='<span>'+(g.icon||'🎯')+'</span><span style="font-weight:600;font-size:.78rem">'+g.title+'</span>';
                h+='</div>';
                h+='<div class="pp-row"><span class="pp-row-lbl">Прогресс</span><span class="pp-row-val">'+g.current+' / '+g.target+' '+g.unit+'</span></div>';
                h+='<div class="pp-goal-bar"><div class="pp-goal-fill" style="width:'+g.progress_pct+'%"></div></div>';
                h+='</div>';
            });
        } else {
            h+='<div class="pp-card" style="color:var(--muted);text-align:center">Цели не поставлены</div>';
        }
        h+='</div>';

        // --- Section 9: Карта рисков ---
        var rm=d.risk_map;
        h+='<div class="pp-section"><div class="pp-section-title">🛡️ Карта рисков</div>';
        h+='<div class="risk-card">';
        h+='<div class="risk-score '+rm.level+'">'+rm.score+'</div>';
        h+='<div class="risk-label">'+rm.label+'</div>';
        h+='<div class="risk-score-sub">из 100</div>';
        h+='</div>';
        if(rm.factors&&rm.factors.length>0){
            h+='<div class="risk-factors">';
            rm.factors.forEach(function(f){
                h+='<div class="risk-factor"><div><div style="font-weight:600">'+f.label+'</div><div class="rf-val">'+f.value+' · '+f.desc+'</div></div><span class="rf-status '+f.status+'">'+({'ok':'Норма','attention':'Внимание','missing':'Нет данных'}[f.status]||f.status)+'</span></div>';
            });
            h+='</div>';
        }
        h+='</div>';

        // --- Section 10: Паспорт маршрута ---
        var rd=d.route_details;
        h+='<div class="pp-section"><div class="pp-section-title">🧭 Паспорт маршрута</div>';
        h+='<div class="pp-card">';
        h+='<div class="pp-row"><span class="pp-row-lbl">Код маршрута</span><span class="pp-row-val">'+(rd.code||'—')+'</span></div>';
        h+='<div style="font-size:.7rem;color:var(--muted);margin:4px 0 8px">'+(rd.description||'')+'</div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Миссий выполнено</span><span class="pp-row-val">'+(rd.missions_done||0)+'</span></div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Измерений давления</span><span class="pp-row-val">'+(rd.pressure_measurements||0)+'</span></div>';
        h+='<div class="pp-row"><span class="pp-row-lbl">Записей дневника</span><span class="pp-row-val">'+(rd.diary_entries||0)+'</span></div>';
        h+='</div></div>';

        // --- Section 11: Семейный индекс ---
        h+='<div class="pp-section"><div class="pp-section-title">👨‍👩‍👧‍👦 Семейный индекс</div>';
        h+='<div class="pp-card" style="text-align:center">';
        h+='<div class="pp-fam-score">'+d.family_index.score+'</div>';
        h+='<div style="font-size:.7rem;color:var(--muted)">из 100 · Активных участников: '+(d.family_index.members||0)+'</div>';
        if(d.family_index.members==0){
            h+='<div style="font-size:.7rem;color:var(--muted);margin-top:6px">Нет привязанных родственников</div>';
        }
        h+='</div></div>';

        // --- Section 12: История ---
        h+='<div class="pp-section"><div class="pp-section-title">📖 История восстановления</div>';
        if(d.story&&d.story.length>0){
            d.story.forEach(function(s){
                var icon=s.icon||'📝';
                h+='<div class="pp-story-item"><span>'+icon+'</span><div><div style="font-weight:600;font-size:.72rem">'+s.title+'</div><div style="font-size:.6rem;color:var(--muted)">'+(s.description||'')+' · День '+(s.day_number||'?')+'</div></div></div>';
            });
        } else {
            h+='<div class="pp-card" style="color:var(--muted);text-align:center">Нет записей в истории</div>';
        }
        h+='</div>';

        // --- Section 13: Микро-победа ---
        h+='<div class="pp-section"><div class="pp-section-title">☀️ Микро-победа</div>';
        if(d.micro_victory){
            h+='<div class="pp-card">';
            h+='<div style="display:flex;align-items:center;gap:8px">';
            h+='<span style="font-size:1.5rem">'+(d.micro_victory.icon||'☀️')+'</span>';
            h+='<span style="font-size:.8rem;line-height:1.4">'+(d.micro_victory.text||'')+'</span>';
            h+='</div></div>';
        } else {
            h+='<div class="pp-card" style="color:var(--muted);text-align:center">Микро-победа пока не сформирована</div>';
        }
        h+='</div>';

        // --- Section 14: Дальнейший шаг ---
        h+='<div class="pp-section"><div class="pp-section-title">🚀 Дальнейший шаг</div>';
        if(d.next_step){
            var nsIcons={missions:'✅',life_map:'🗺️',level_up:'⬆️',complete:'🎉'};
            h+='<div class="pp-card">';
            h+='<div style="display:flex;align-items:center;gap:8px">';
            h+='<span style="font-size:1.2rem">'+(nsIcons[d.next_step.type]||'➡️')+'</span>';
            h+='<span style="font-size:.8rem">'+(d.next_step.text||'')+'</span>';
            h+='</div></div>';
        } else {
            h+='<div class="pp-card" style="color:var(--muted);text-align:center">Все шаги пройдены</div>';
        }
        h+='</div>';

        // --- Section 15: Код доступа ---
        h+='<div class="pp-section"><div class="pp-section-title">🔑 Код доступа</div>';
        h+='<div class="pp-card">';
        h+='<div style="display:flex;align-items:center;gap:10px">';
        h+='<code style="font-size:1rem;font-weight:800;color:var(--accent);background:var(--bg);padding:8px 14px;border-radius:8px;letter-spacing:2px">'+(d.share_token||'—')+'</code>';
        h+='<span style="font-size:.65rem;color:var(--muted)">Поделитесь этим кодом с врачом</span>';
        h+='</div></div></div>';

        h+='</div>';
        document.getElementById('passportContent').innerHTML=h;
    });
}

function loadNewLife(){
    api('new-life').then(function(d){
        var h='';
        if(!d.ok){
            h+='<div class="card" style="padding:24px;text-align:center">';
            h+='<div style="font-size:3rem;margin-bottom:12px">🌍</div>';
            h+='<div style="font-size:.85rem;color:var(--muted);line-height:1.5">Раздел откроется после завершения всех 100 вех восстановления.<br>Сейчас пройдено: <b>'+(d.milestones_unlocked||0)+'</b>/100</div>';
            h+='</div>';
            document.getElementById('newlifeContent').innerHTML=h;
            return;
        }
        h+='<div class="card" style="padding:24px;text-align:center">';
        h+='<div style="font-size:3rem;margin-bottom:12px">🌍</div>';
        h+='<div style="font-size:1rem;font-weight:700;color:var(--accent);margin-bottom:6px">Добро пожаловать в новую жизнь!</div>';
        h+='<div style="font-size:.72rem;color:var(--muted);line-height:1.6;margin-bottom:16px">Вы прошли все 100 вех восстановления. Впереди — активная жизнь, профилактика и новые цели.</div>';
        h+='<div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center">';
        h+='<div class="card" style="padding:12px;flex:1;min-width:120px;text-align:center"><div style="font-size:.72rem;color:var(--muted)">Дней пути</div><div style="font-size:1.2rem;font-weight:700">'+(d.user.day_number||'—')+'</div></div>';
        h+='<div class="card" style="padding:12px;flex:1;min-width:120px;text-align:center"><div style="font-size:.72rem;color:var(--muted)">Стрик</div><div style="font-size:1.2rem;font-weight:700">🔥 '+(d.user.streak_days||0)+'</div></div>';
        h+='</div>';
        h+='<div style="margin-top:16px;padding:14px;border-radius:10px;background:var(--bg-alt);text-align:left">';
        h+='<div style="font-size:.72rem;color:var(--muted);font-weight:600;margin-bottom:8px">Скоро в этом разделе:</div>';
        h+='<ul style="margin:0;padding-left:18px;font-size:.72rem;color:var(--muted);line-height:1.8">';
        h+='<li>Контроль давления и ежегодные обследования</li>';
        h+='<li>Физическая активность и профилактика</li>';
        h+='<li>Сосудистое здоровье</li>';
        h+='<li>Новые цели и наставничество</li>';
        h+='<li>Сообщество RenovaVia</li>';
        h+='</ul>';
        h+='</div>';
        h+='<div style="margin-top:16px;font-size:.68rem;color:var(--muted);font-style:italic">Раздел пополняется. Следите за обновлениями.</div>';
        h+='</div>';
        document.getElementById('newlifeContent').innerHTML=h;
    });
}

function loadDiary(){
    api('history&days=30').then(function(d){
        if(!d.ok){document.getElementById('diaryContent').innerHTML='<div style="padding:20px;text-align:center;color:var(--muted)">Ошибка загрузки</div>';return;}
        var h='';
        h+='<div class="todo-t">Давление за 30 дней</div>';
        h+='<div class="chart-box"><canvas id="pressureChart"></canvas>';
        if(!d.pressure.length)h+='<div class="chart-empty">Нет данных. Начните записывать давление в разделе «Сегодня».</div>';
        h+='</div>';
        h+='<div class="todo-t" style="margin-top:16px">Самочувствие за 30 дней</div>';
        h+='<div class="chart-box"><canvas id="wbChart"></canvas>';
        if(!d.wellbeing.length)h+='<div class="chart-empty">Нет данных. Начните записывать самочувствие в разделе «Сегодня».</div>';
        h+='</div>';
        h+='<div class="todo-t" style="margin-top:16px">Вес за 30 дней</div>';
        h+='<div class="chart-box"><canvas id="weightChart"></canvas>';
        if(!d.weight||!d.weight.length)h+='<div class="chart-empty">Нет данных. Записывайте вес в разделе «Сегодня» → Питание и вес.</div>';
        h+='</div>';

        // Analyses
        h+='<div class="todo-t" style="margin-top:16px">Анализы и диагностика</div>';
        h+='<div id="analysesList"></div>';
        h+='<button class="add-btn" id="addAnalysisBtn" style="width:100%;margin-top:6px">+ Добавить анализ или диагностику</button>';

        h+='<div class="section-lbl">Экспорт данных</div>';
        h+='<button class="add-btn" id="exportDiaryBtn" style="width:100%">Скачать дневник (CSV)</button>';
        document.getElementById('diaryContent').innerHTML=h;

        if(d.pressure.length)drawPressureChart(d.pressure);
        if(d.wellbeing.length)drawWbChart(d.wellbeing);
        if(d.weight&&d.weight.length)drawWeightChart(d.weight);

        loadAnalysesList();
        document.getElementById('addAnalysisBtn').addEventListener('click',showAnalysisForm);
        document.getElementById('exportDiaryBtn').addEventListener('click',function(){location.href='/auth.php?action=diary-export';});
    });
}

function loadAnalysesList(){
    api('analyses').then(function(d){
        if(!d.ok)return;
        var el=document.getElementById('analysesList');
        if(!el)return;
        var h='';
        (d.analyses||[]).forEach(function(a){
            var nextHtml=a.next_date?'<span style="font-size:.6rem;color:var(--muted);margin-left:6px">→ '+a.next_date.substr(8,2)+'.'+a.next_date.substr(5,2)+'.'+a.next_date.substr(2,2)+'</span>':'';
            h+='<div class="analysis-i"><span class="analysis-ic">'+analysisIcon(a.analysis_type)+'</span><div style="flex:1"><div class="analysis-nm">'+esc(a.analysis_name)+nextHtml+'</div><div class="analysis-dt">'+a.analysis_date.substr(8,2)+'.'+a.analysis_date.substr(5,2)+'.'+a.analysis_date.substr(2,2)+'</div></div></div>';
        });
        if(!h)h='<div style="font-size:.7rem;color:var(--muted);padding:8px 0">Анализов пока нет. Добавьте первый.</div>';
        el.innerHTML=h;
    });
}

function analysisIcon(type){
    var icons={blood:'🩸',mri:'🧠',ct:'🔬',ecg:'💓',ultrasound:'📡',analysis:'🔬',other:'📋'};
    return icons[type]||'📋';
}

function showAnalysisForm(){
    var el=document.getElementById('analysesList');
    if(!el)return;
    el.innerHTML+= '<div id="analysisForm" style="margin-top:10px;padding:12px;border-radius:10px;background:var(--card);border:1px solid var(--border)">'
        +'<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">'
        +'<select class="form-input" id="afType" style="padding:8px;font-size:.75rem"><option value="blood">🩸 Анализ крови</option><option value="mri">🧠 МРТ</option><option value="ct">🔬 КТ</option><option value="ecg">💓 ЭКГ</option><option value="ultrasound">📡 УЗИ</option><option value="analysis">🔬 Общий анализ</option><option value="other">📋 Другое</option></select>'
        +'<input type="text" class="form-input" id="afName" placeholder="Название" style="padding:8px;font-size:.75rem">'
        +'<input type="date" class="form-input" id="afDate" style="padding:8px;font-size:.75rem">'
        +'<input type="date" class="form-input" id="afNext" placeholder="Следующая дата" style="padding:8px;font-size:.75rem">'
        +'</div>'
        +'<textarea class="form-input" id="afResult" placeholder="Результат (необязательно)" style="width:100%;padding:8px;font-size:.75rem;margin-top:8px;resize:vertical;min-height:40px"></textarea>'
        +'<div style="display:flex;gap:8px;margin-top:8px"><button class="add-btn" id="afSave" style="flex:1">Сохранить</button><button class="add-btn" id="afCancel" style="flex:1;background:var(--bg-alt);color:var(--muted)">Отмена</button></div>'
        +'</div>';
    document.getElementById('afSave').addEventListener('click',saveAnalysis);
    document.getElementById('afCancel').addEventListener('click',function(){loadAnalysesList();});
    document.getElementById('afDate').focus();
}

function saveAnalysis(){
    var type=document.getElementById('afType').value;
    var name=document.getElementById('afName').value.trim();
    var date=document.getElementById('afDate').value;
    var next=document.getElementById('afNext').value;
    var result=document.getElementById('afResult').value.trim();
    if(!name||!date){alert('Заполните название и дату');return;}
    api('analyses-add',{type:type,name:name,date:date,next_date:next,result:result}).then(function(r){
        if(r.ok){loadAnalysesList();}
        else{alert(r.error||'Ошибка');}
    });
}

function drawPressureChart(data){
    var canvas=document.getElementById('pressureChart');
    if(!canvas)return;
    var ctx=canvas.getContext('2d');
    var cw=canvas.parentElement.offsetWidth-4;
    canvas.width=cw;canvas.height=260;
    ctx.clearRect(0,0,canvas.width,canvas.height);
    var pad=45,padB=32;
    var w=canvas.width-pad*2,h=canvas.height-pad-padB;

    // separate rest and exercise data by date
    var restMap={},exMap={};
    data.forEach(function(d){
        if(d.after_exercise)exMap[d.date]={s:d.systolic,dia:d.diastolic};
        else restMap[d.date]={s:d.systolic,dia:d.diastolic};
    });
    var allDates=[];
    data.forEach(function(d){if(allDates.indexOf(d.date)<0)allDates.push(d.date);});
    var restData=[],exData=[];
    allDates.forEach(function(dt){
        restData.push(restMap[dt]?{s:restMap[dt].s,d:restMap[dt].dia,dt:dt}:null);
        exData.push(exMap[dt]?{s:exMap[dt].s,d:exMap[dt].dia,dt:dt}:null);
    });

    var allVals=[];
    restData.forEach(function(p){if(p){allVals.push(p.s);allVals.push(p.d);}});
    exData.forEach(function(p){if(p){allVals.push(p.s);allVals.push(p.d);}});
    var minV=Math.min.apply(null,allVals)-10;
    var maxV=Math.max.apply(null,allVals)+10;
    if(maxV-minV<40){maxV=minV+40;}
    var n=allDates.length;

    ctx.strokeStyle='rgba(168,168,184,.12)';ctx.lineWidth=1;
    for(var v=Math.ceil(minV/10)*10;v<=maxV;v+=10){
        var yy=pad+h-((v-minV)/(maxV-minV))*h;
        ctx.beginPath();ctx.moveTo(pad,yy);ctx.lineTo(pad+w,yy);ctx.stroke();
        ctx.fillStyle='rgba(124,130,144,.55)';ctx.font='9px PT Sans';ctx.textAlign='right';
        ctx.fillText(v,pad-6,yy+3);
    }

    function xPos(i){return pad+(n===1?w/2:(i/(n-1))*w);}
    function yPos(val){return pad+h-((val-minV)/(maxV-minV))*h;}

    function drawLines(arr,color,field,isDash){
        ctx.setLineDash(isDash?[4,3]:[]);ctx.strokeStyle=color;ctx.lineWidth=2;ctx.beginPath();var started=false;
        arr.forEach(function(p,i){
            if(!p)return;
            var xx=xPos(i),yy=yPos(p[field]);
            if(!started){ctx.moveTo(xx,yy);started=true;}else ctx.lineTo(xx,yy);
        });
        if(started)ctx.stroke();
        ctx.setLineDash([]);
        arr.forEach(function(p,i){
            if(!p)return;
            var xx=xPos(i),yy=yPos(p[field]);
            ctx.fillStyle=color;ctx.beginPath();ctx.arc(xx,yy,3,0,Math.PI*2);ctx.fill();
        });
    }
    drawLines(exData,'#e76f51','s',true); drawLines(exData,'#2563eb','d',true);
    drawLines(restData,'#e76f51','s',false); drawLines(restData,'#2563eb','d',false);

    ctx.fillStyle='rgba(124,130,144,.55)';ctx.font='9px PT Sans';ctx.textAlign='center';
    allDates.forEach(function(dt,i){
        if(i%Math.ceil(n/6)===0||i===n-1){ctx.fillText(dt.substr(5),xPos(i),canvas.height-6);}
    });

    ctx.textAlign='left';ctx.font='8px PT Sans';
    var lx=pad,ly=pad-14,row2=false;
    function leg(color,label,dash){
        var lw=label.length*7+20;
        if(lx+lw>pad+w){lx=pad;ly+=14;row2=true;}
        if(dash){ctx.setLineDash([4,3]);ctx.strokeStyle=color;ctx.lineWidth=2;ctx.beginPath();ctx.moveTo(lx,ly+1);ctx.lineTo(lx+16,ly+1);ctx.stroke();ctx.setLineDash([]);}
        else{ctx.fillStyle=color;ctx.fillRect(lx,ly-1,16,3);}
        ctx.fillStyle='rgba(26,26,46,.7)';ctx.fillText(label,lx+20,ly+2);lx+=lw;
    }
    leg('#e76f51','Сист. покой');
    leg('#2563eb','Диаст. покой');
    leg('#e76f51','Сист. нагрузка',true);
    leg('#2563eb','Диаст. нагрузка',true);
}

function drawWbChart(data){
    var canvas=document.getElementById('wbChart');
    if(!canvas)return;
    var ctx=canvas.getContext('2d');
    var cw=canvas.parentElement.offsetWidth-4;
    canvas.width=cw;canvas.height=220;
    ctx.clearRect(0,0,canvas.width,canvas.height);
    var pad=40,padB=30;
    var w=canvas.width-pad*2,h=canvas.height-pad-padB;
    ctx.strokeStyle='rgba(168,168,184,.2)';ctx.lineWidth=1;
    for(var v=1;v<=5;v++){
        var y=pad+h-((v-1)/4)*h;
        ctx.beginPath();ctx.moveTo(pad,y);ctx.lineTo(pad+w,y);ctx.stroke();
        ctx.fillStyle='rgba(124,130,144,.6)';ctx.font='10px PT Sans';ctx.textAlign='right';
        var labels=['','😢','😟','😐','🙂','😊'];
        ctx.fillText(labels[v],pad-6,y+4);
    }
    var fields=[{key:'mood',color:'#1b998b',label:'Настроение'},{key:'energy',color:'#e9c46a',label:'Энергия'},{key:'sleep',color:'#7c3aed',label:'Сон'}];
    fields.forEach(function(f){
        ctx.strokeStyle=f.color;ctx.lineWidth=2;ctx.beginPath();
        data.forEach(function(d,i){
            var x=pad+(data.length===1?w/2:(i/(data.length-1))*w);
            var y=pad+h-((d[f.key]-1)/4)*h;
            if(i===0)ctx.moveTo(x,y);else ctx.lineTo(x,y);
        });
        ctx.stroke();
        data.forEach(function(d,i){
            var x=pad+(data.length===1?w/2:(i/(data.length-1))*w);
            var y=pad+h-((d[f.key]-1)/4)*h;
            ctx.fillStyle=f.color;ctx.beginPath();ctx.arc(x,y,3,0,Math.PI*2);ctx.fill();
        });
    });
    ctx.fillStyle='rgba(124,130,144,.6)';ctx.font='10px PT Sans';ctx.textAlign='center';
    data.forEach(function(d,i){
        if(i%Math.ceil(data.length/6)===0||i===data.length-1){
            var x=pad+(data.length===1?w/2:(i/(data.length-1))*w);
            ctx.fillText(d.date.substr(5),x,canvas.height-8);
        }
    });
    ctx.textAlign='left';
    var lx=pad;
    fields.forEach(function(f){
        ctx.fillStyle=f.color;ctx.fillRect(lx,pad-14,10,3);
        ctx.fillStyle='rgba(26,26,46,.7)';ctx.font='10px PT Sans';ctx.fillText(f.label,lx+14,pad-8);
        lx+=f.label.length*7+30;
    });
}

function drawWeightChart(data){
    var canvas=document.getElementById('weightChart');
    if(!canvas)return;
    var ctx=canvas.getContext('2d');
    var cw=canvas.parentElement.offsetWidth-4;
    canvas.width=cw;canvas.height=180;
    ctx.clearRect(0,0,canvas.width,canvas.height);
    var pad=45,padB=30;
    var w=canvas.width-pad*2,h=canvas.height-pad-padB;
    if(!data||data.length<1)return;
    var vals=data.map(function(d){return d.weight;});
    var minV=Math.min.apply(null,vals),maxV=Math.max.apply(null,vals);
    var range=maxV-minV;
    if(range<2){minV-=1;maxV+=1;range=maxV-minV;}
    minV=Math.floor(minV);maxV=Math.ceil(maxV);
    ctx.strokeStyle='rgba(168,168,184,.15)';ctx.lineWidth=1;
    for(var v=minV;v<=maxV;v++){
        var yy=pad+h-((v-minV)/(maxV-minV))*h;
        ctx.beginPath();ctx.moveTo(pad,yy);ctx.lineTo(pad+w,yy);ctx.stroke();
        ctx.fillStyle='rgba(124,130,144,.55)';ctx.font='9px PT Sans';ctx.textAlign='right';
        ctx.fillText(v,pad-6,yy+3);
    }
    ctx.strokeStyle='#1b998b';ctx.lineWidth=2;ctx.beginPath();
    data.forEach(function(d,i){
        var x=pad+(data.length===1?w/2:(i/(data.length-1))*w);
        var y=pad+h-((d.weight-minV)/(maxV-minV))*h;
        if(i===0)ctx.moveTo(x,y);else ctx.lineTo(x,y);
    });
    ctx.stroke();
    data.forEach(function(d,i){
        var x=pad+(data.length===1?w/2:(i/(data.length-1))*w);
        var y=pad+h-((d.weight-minV)/(maxV-minV))*h;
        ctx.fillStyle='#1b998b';ctx.beginPath();ctx.arc(x,y,4,0,Math.PI*2);ctx.fill();
        ctx.fillStyle='#fff';ctx.beginPath();ctx.arc(x,y,2,0,Math.PI*2);ctx.fill();
        ctx.fillStyle='rgba(124,130,144,.7)';ctx.font='9px PT Sans';ctx.textAlign='center';
        ctx.fillText(d.weight.toFixed(1)+' кг',x,y-10);
    });
    ctx.fillStyle='rgba(124,130,144,.5)';ctx.font='9px PT Sans';ctx.textAlign='center';
    data.forEach(function(d,i){
        if(i%Math.ceil(data.length/5)===0||i===data.length-1){
            var x=pad+(data.length===1?w/2:(i/(data.length-1))*w);
            ctx.fillText(d.date.substr(5),x,canvas.height-6);
        }
    });
}

function loadMaterials(){
    var h='';
    h+='<div class="section-lbl">Рекомендации по профилактике</div>';
    h+='<div style="padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--border);margin-bottom:12px;font-size:.78rem;line-height:1.5">';
    h+='<b style="color:var(--accent)">Контроль давления</b><br>Измеряйте давление ежедневно в одно и то же время. Норма: 120-130 / 80-85 мм рт. ст.';
    h+='</div>';
    h+='<div style="padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--border);margin-bottom:12px;font-size:.78rem;line-height:1.5">';
    h+='<b style="color:var(--accent)">Физическая активность</b><br>Ежедневная ходьба 10-15 минут + лёгкие упражнения. Регулярность важнее интенсивности.';
    h+='</div>';
    h+='<div style="padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--border);margin-bottom:12px;font-size:.78rem;line-height:1.5">';
    h+='<b style="color:var(--accent)">Питание</b><br>Снизьте соль до 5 г/день. Овощи и фрукты — не менее 400 г/день. Жирная рыба 2 раза в неделю.';
    h+='</div>';
    h+='<div class="section-lbl">Полезные статьи</div>';
    h+='<div style="padding:10px 14px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:6px;font-size:.78rem"><a href="harm-assessment.html" style="color:var(--accent);text-decoration:none;display:block">📄 Оценка вреда здоровью при обработке ПД</a></div>';
    h+='<div style="padding:10px 14px;border-radius:8px;background:var(--card);border:1px solid var(--border);margin-bottom:6px;font-size:.78rem"><a href="pd-regulation.html" style="color:var(--accent);text-decoration:none;display:block">📄 Положение об обработке персональных данных</a></div>';
    h+='<div class="section-lbl">Партнёры</div>';
    h+='<div style="padding:14px;border-radius:10px;background:var(--card);border:1px solid var(--border);text-align:center;font-size:.78rem;color:var(--muted)">Список партнёров готовится</div>';
    document.getElementById('materialsContent').innerHTML=h;
}

function plRu(n,one,few,many){var m10=n%10,m100=n%100;if(m100>=11&&m100<=19)return many;if(m10===1)return one;if(m10>=2&&m10<=4)return few;return many;}

function pickMood(el){
    var parent=el.parentNode;
    parent.querySelectorAll('.mood-btn').forEach(function(b){b.classList.remove('on');});
    el.classList.add('on');
}
var _saving=false;
function showSaved(msg){
    var t=document.createElement('div');
    t.textContent=msg;
    t.style.cssText='position:fixed;top:20px;left:50%;transform:translateX(-50%);background:#1b998b;color:#fff;padding:12px 24px;border-radius:8px;font-size:.9rem;z-index:9999;box-shadow:0 4px 12px rgba(0,0,0,.2)';
    document.body.appendChild(t);
    setTimeout(function(){t.style.opacity='0';t.style.transition='opacity .3s';setTimeout(function(){t.remove();},300);},2000);
}
function savePressure(){
    if(_saving)return;
    var frm=document.getElementById('frmPressure');
    if(!frm){console.error('frmPressure not found');return;}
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
        else{alert(d.error||'Ошибка сохранения');}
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
        else{alert(d.error||'Ошибка сохранения');}
    }).catch(function(){_saving=false;alert('Ошибка соединения');});
}

function autoCalories(){
    var p=parseFloat(document.getElementById('nfProteins').value)||0;
    var f=parseFloat(document.getElementById('nfFats').value)||0;
    var c=parseFloat(document.getElementById('nfCarbs').value)||0;
    document.getElementById('nfCalories').value=Math.round(p*4+f*9+c*4);
}
function unlockMilestone(num){
    if(_saving)return;
    _saving=true;
    api('unlock-milestone',{milestone_num:num}).then(function(r){
        _saving=false;
        if(r.ok){showSaved('✅ Веха отмечена!');loadMilestones();}
        else{alert(r.error||'Ошибка');}
    });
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
        else{alert(r.error||'Ошибка сохранения');}
    });
}
function saveNutrition(){
    if(_saving)return;
    var cal=parseInt(document.getElementById('nfCalories').value)||0;
    var pro=parseFloat(document.getElementById('nfProteins').value)||0;
    var fat=parseFloat(document.getElementById('nfFats').value)||0;
    var carb=parseFloat(document.getElementById('nfCarbs').value)||0;
    var wgt=document.getElementById('nfWeight').value;
    wgt=wgt!==''&&wgt!==null?parseFloat(wgt):null;
    var hgt=document.getElementById('nfHeight').value;
    hgt=hgt!==''&&hgt!==null?parseFloat(hgt):null;
    _saving=true;
    api('nutrition',{calories:cal,proteins_g:pro,fats_g:fat,carbs_g:carb,weight_kg:wgt}).then(function(r){
        if(!r.ok){_saving=false;alert(r.error||'Ошибка');return;}
        if(hgt!==null){
            api('update-height',{height_cm:hgt}).then(function(r2){
                _saving=false;
                if(r2.ok){showSaved('Сохранено!');loadToday();}
                else{alert(r2.error||'Ошибка');}
            });
        }else{
            _saving=false;
            showSaved('Сохранено!');loadToday();
        }
    });
}
try{loadToday();}catch(e){console.error('loadToday error:',e);document.getElementById('todayContent').innerHTML='<div style="color:var(--rose);padding:14px" id="loadTodayErr"></div>';document.getElementById('loadTodayErr').textContent='Ошибка: '+e.message;}

if(WELCOME){
    var wov=document.getElementById('welcomeOverlay');
    if(wov)wov.style.display='flex';
    api('today').then(function(d){
        if(d.ok&&d.missions&&d.missions.length>0){
            var tEl=document.getElementById('welcomeTask');
            if(tEl)tEl.textContent=d.missions[0].title;
        }else if(d.ok){
            var tEl=document.getElementById('welcomeTask');
            if(tEl)tEl.textContent='Измерьте давление и отметьте самочувствие';
        }
    });
    var wb=document.getElementById('welcomeBtn');
    if(wb)wb.addEventListener('click',function(){
        var w=document.getElementById('welcomeOverlay');
        if(w)w.style.display='none';
        if(window.history&&window.history.replaceState)window.history.replaceState({},'', '/me.php');
    });
}

</script>

<script nonce="<?=$nonce?>">
// TOTP
document.addEventListener('click',function(e){
var id=e.target&&e.target.id;
if(id==='btn-totp-setup'||id==='btn-totp-switch')totpSetup();
else if(id==='btn-totp-confirm')totpConfirm();
else if(id==='btn-totp-cancel')totpCancel();
else if(id==='btn-totp-disable-show')totpShowDisable();
else if(id==='btn-totp-disable-do')totpDisable();
});
function totpGet(a){return fetch('/monitoring-api.php?action='+a,{headers:{'X-CSRF-Token':CSRF},credentials:'same-origin'}).then(function(r){if(!r.ok)return r.json().catch(function(){return{error:'HTTP '+r.status}});return r.json();}).catch(function(e){return{error:'Ошибка сети'}});}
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