<?php
require_once __DIR__ . '/lib.php';
rvSessionStart();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$userId = 0;
$pendingRvt = $_SESSION['pending_rvt'] ?? '';
if ($pendingRvt && strlen($pendingRvt) >= 16) {
    try {
        $pendingUid = (int)($_SESSION['pending_rvt_uid'] ?? 0);
        $pendingIp = $_SESSION['pending_rvt_ip'] ?? '';
        $pendingUa = $_SESSION['pending_rvt_ua'] ?? '';
        if ($pendingUid && $pendingIp === ($_SERVER['REMOTE_ADDR'] ?? '') && $pendingUa === ($_SERVER['HTTP_USER_AGENT'] ?? '') && consumeLoginToken($pendingUid, $pendingRvt)) {
            $userId = $pendingUid;
            setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'domain' => '.renovavia.ru', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
            setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); // без domain — сброс cookie без домена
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

$user = startSession();
if (!$user) { header('Location: /login.html'); exit; }
auditLog('read', (int)$user['id'], 'users', (int)$user['id'], 'self', 'consent', ['scope' => 'cabinet_monitoring']);
if ($user['role'] === 'patient') { header('Location: /me.php'); exit; }
if (!in_array($user['role'], ['relative', 'healthy'])) { header('Location: /login.html'); exit; }
$uid = (int)$user['id'];
$csrf = generateStatelessCsrf()['token'];
$nonce = cspNonce();
cspHeader(true);
$subStmt = db()->prepare("SELECT service, subscription_active, subscription_expires FROM payments WHERE user_id = ? AND service IN ('monitoring','monitoring_year','prevention','flagman') AND subscription_active = 1 AND status = 'succeeded' AND subscription_expires > NOW() ORDER BY created_at DESC LIMIT 1");
$subStmt->execute([$uid]);
$sub = $subStmt->fetch();
$hasSub = $sub ? true : false;
$subExpires = $sub ? date('d.m.Y', strtotime($sub['subscription_expires'])) : '';
$subName = $sub ? $sub['service'] : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Слежу за здоровьем — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<link rel="stylesheet" href="/style.css?v=65">
<style nonce="<?=$nonce?>">
:root{--bg:#f7f5f2;--bg2:#ede9e3;--card:#ffffff;--accent:#1b998b;--accent2:#168a7e;--danger:#e74c3c;--warn:#f39c12;--text:#1a1a2e;--muted:#7c8290;--border:#e8e6e1;--radius:14px;--shadow:0 2px 12px rgba(0,0,0,.06)}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--bg);color:var(--text);font-family:'PT Sans',sans-serif;min-height:100vh}
.topnav{background:var(--card);border-bottom:1px solid var(--border);padding:0 24px;display:flex;align-items:center;height:56px;position:sticky;top:0;z-index:100}

.topnav .logo{font-size:20px;font-weight:700;color:var(--accent);text-decoration:none;margin-right:32px;display:flex;align-items:center;gap:4px}
.topnav-links{display:flex;gap:8px;flex:1}
.topnav-links a{color:var(--muted);text-decoration:none;padding:6px 14px;border-radius:8px;font-size:14px;transition:all .2s}
.topnav-links a:hover,.topnav-links a.active{color:var(--text);background:var(--bg)}
.topnav-user{font-size:13px;color:var(--muted)}
.container{max-width:960px;margin:0 auto;padding:24px 16px}
.tabs{display:flex;gap:4px;margin-bottom:24px;background:var(--bg2);border-radius:var(--radius);padding:4px;overflow-x:auto}
.tabs button{flex:1;padding:12px 8px;border:none;background:transparent;color:var(--muted);font-size:14px;border-radius:10px;cursor:pointer;transition:all .25s;white-space:nowrap;font-family:inherit}
.tabs button.active{background:var(--accent);color:#fff;font-weight:600}
.tabs button:hover:not(.active){background:var(--card);color:var(--text)}
.tab-pane{display:none}
.tab-pane.active{display:block}
.card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:16px;box-shadow:var(--shadow)}
.card h3{font-size:16px;margin-bottom:16px;color:var(--accent);font-weight:600}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form-grid .full{grid-column:1/-1}
.form-group{display:flex;flex-direction:column;gap:4px}
.form-group label{font-size:12px;color:var(--muted);font-weight:500}
.form-group input,.form-group select,.form-group textarea{background:#fff;border:1px solid var(--border);color:var(--text);padding:10px 12px;border-radius:8px;font-size:14px;font-family:inherit;outline:none;transition:border .2s}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--accent)}
.form-group input::placeholder{color:var(--muted)}
.btn{text-decoration:none;display:inline-flex;align-items:center;justify-content:center;padding:10px 20px;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;font-family:inherit}
.btn-primary{background:var(--accent);color:#fff}
.btn-primary:hover{background:var(--accent2)}
.btn-secondary{background:var(--card);color:var(--text);border:1px solid var(--border)}
.btn-secondary:hover{border-color:var(--accent)}
.btn-danger{background:var(--danger);color:#fff}
.btn-danger:hover{background:#c0392b}
.btn-sm{padding:6px 14px;font-size:12px}
.mt12{margin-top:12px}
.mt16{margin-top:16px}
.text-center{text-align:center}
.score-circle{width:160px;height:160px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-direction:column;margin:0 auto 20px}
.score-circle .score-num{font-size:48px;font-weight:700;line-height:1}
.score-circle .score-label{font-size:13px;color:var(--muted);margin-top:4px}
.score-circle.low{background:rgba(27,153,139,.12);color:var(--accent)}
.score-circle.medium{background:rgba(243,156,18,.12);color:var(--warn)}
.score-circle.high{background:rgba(231,76,60,.12);color:var(--danger)}
.factor-item{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border)}
.factor-item:last-child{border-bottom:none}
.factor-name{font-size:14px}
.factor-impact{font-size:12px;padding:4px 10px;border-radius:6px;font-weight:600}
.factor-impact.high{background:rgba(231,76,60,.2);color:var(--danger)}
.factor-impact.medium{background:rgba(243,156,18,.2);color:var(--warn)}
.factor-impact.low{background:rgba(27,153,139,.2);color:var(--accent)}
.chart-wrap{position:relative;width:100%;height:260px;margin:16px 0}
.chart-wrap canvas{width:100%!important;height:100%!important}
.analyses-table{width:100%;border-collapse:collapse;font-size:13px}
.analyses-table th{text-align:left;color:var(--muted);padding:8px 6px;border-bottom:1px solid var(--border);font-weight:500}
.analyses-table td{padding:8px 6px;border-bottom:1px solid var(--border)}
.profile-row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border);font-size:14px}
.profile-row:last-child{border-bottom:none}
.profile-row .lbl{color:var(--muted)}
.profile-row .val{font-weight:500}
.sub-badge{display:inline-block;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600}
.sub-badge.active{background:rgba(27,153,139,.2);color:var(--accent)}
.sub-badge.inactive{background:rgba(231,76,60,.15);color:var(--danger)}
.no-sub{text-align:center;padding:40px 20px}
.no-sub h3{color:var(--danger);margin-bottom:12px}
.no-sub p{color:var(--muted);margin-bottom:20px}
.scale-group{display:flex;gap:6px;align-items:center}
.scale-group .scale-btn{width:44px;height:44px;border-radius:10px;border:1px solid var(--border);background:#fff;color:var(--text);font-size:20px;font-weight:600;cursor:pointer;transition:all .2s;font-family:inherit;line-height:1}
.scale-group .scale-btn:hover{border-color:var(--accent)}
.scale-group .scale-btn.selected{background:var(--accent);color:#fff;border-color:var(--accent)}
.scale-group .scale-label{font-size:11px;color:var(--muted)}
.export-row{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
@media(max-width:600px){
.form-grid{grid-template-columns:1fr}
.tabs button{padding:10px 6px;font-size:12px}
.container{padding:16px 8px}
.topnav{padding:0 12px}
.topnav-links{gap:2px}
.topnav-links a{padding:6px 8px;font-size:12px}
.chart-wrap{height:200px}
.score-circle{width:120px;height:120px}
.score-circle .score-num{font-size:36px}
}
.toast{position:fixed;bottom:24px;right:24px;background:var(--card);border:1px solid var(--border);color:var(--text);padding:14px 20px;border-radius:10px;font-size:14px;box-shadow:var(--shadow);z-index:999;opacity:0;transform:translateY(20px);transition:all .3s;pointer-events:none}
.toast.show{opacity:1;transform:translateY(0)}
.toast.success{border-color:var(--accent)}
.toast.error{border-color:var(--danger)}
</style>
</head>
<body>
<nav class="topnav">
<a href="/index.html" class="logo"><img src="logo-56.png" alt="" style="width:28px;height:28px;margin-right:8px;vertical-align:middle">RenovaVia</a>
<div class="topnav-links">
<a href="/monitoring.php" class="active">Кабинет</a>
<a href="/pay.php">Тарифы</a>
</div>
<div class="topnav-user"><?php echo htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?> &middot; <form method="POST" action="/auth.php?action=logout" style="display:inline"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><button type="submit" style="background:none;border:none;color:var(--accent);font-size:12px;cursor:pointer;font-family:inherit">Выйти</button></form></div>
</nav>
<div class="container">
<?php if (!$hasSub): ?>
<div class="no-sub card">
<h3>Подписка не активна</h3>
<p>Для доступа к мониторингу здоровья необходима активная подписка на тариф «Мониторинг» или «Профилактика».</p>
<a href="/pay.php" class="btn btn-primary">Оформить подписку</a>
</div>
<?php endif; ?>
<?php if ($hasSub): ?>
<div class="tabs" id="tabs">
<button class="active" data-tab="today">Сегодня</button>
<button data-tab="diary">Дневник</button>
<button data-tab="risk">Риск-карта</button>
<button data-tab="profile">Профиль</button>
</div>

<div id="tab-today" class="tab-pane active">
<div class="card">
<h3>Давление</h3>
<div class="form-grid">
<div class="form-group">
<label>Систолическое (верхнее)</label>
<input type="number" id="inp-systolic" placeholder="120" min="60" max="250">
</div>
<div class="form-group">
<label>Диастолическое (нижнее)</label>
<input type="number" id="inp-diastolic" placeholder="80" min="40" max="150">
</div>
<div class="form-group">
<label>Пульс</label>
<input type="number" id="inp-pulse" placeholder="72" min="30" max="220">
</div>
<div class="form-group" style="align-self:end">
<button class="btn btn-primary full" id="btn-save-pressure">Сохранить</button>
</div>
</div>
</div>

<div class="card">
<h3>Самочувствие</h3>
<div class="form-grid">
<div class="form-group full">
<label>Настроение</label>
<div class="scale-group" data-field="mood">
<button class="scale-btn" data-val="1">😢</button>
<button class="scale-btn" data-val="2">😕</button>
<button class="scale-btn" data-val="3">😐</button>
<button class="scale-btn" data-val="4">🙂</button>
<button class="scale-btn" data-val="5">😄</button>
<span class="scale-label">1 — плохо, 5 — отлично</span>
</div>
</div>
<div class="form-group full">
<label>Энергия</label>
<div class="scale-group" data-field="energy">
<button class="scale-btn" data-val="1">🪫</button>
<button class="scale-btn" data-val="2">😓</button>
<button class="scale-btn" data-val="3">🚶</button>
<button class="scale-btn" data-val="4">💪</button>
<button class="scale-btn" data-val="5">⚡</button>
<span class="scale-label">1 — нет сил, 5 — полон сил</span>
</div>
</div>
<div class="form-group full">
<label>Качество сна</label>
<div class="scale-group" data-field="sleep_quality">
<button class="scale-btn" data-val="1">😵</button>
<button class="scale-btn" data-val="2">😩</button>
<button class="scale-btn" data-val="3">😴</button>
<button class="scale-btn" data-val="4">🌙</button>
<button class="scale-btn" data-val="5">✨</button>
<span class="scale-label">1 — бессонница, 5 — отлично</span>
</div>
</div>
<div class="form-group full mt12">
<button class="btn btn-primary" id="btn-save-wellbeing">Сохранить</button>
</div>
</div>
</div>

<div class="card">
<h3>Активность</h3>
<div class="form-grid">
<div class="form-group">
<label>Прогулка (мин)</label>
<input type="number" id="inp-walk" placeholder="30" min="0" max="600">
</div>
<div class="form-group">
<label>Шаги</label>
<input type="number" id="inp-steps" placeholder="5000" min="0" max="100000">
</div>
<div class="form-group">
<label>Вода (литры)</label>
<input type="number" id="inp-water" placeholder="2.0" min="0" max="10" step="0.1">
</div>
<div class="form-group" style="align-self:end">
<button class="btn btn-primary full" id="btn-save-activity">Сохранить</button>
</div>
</div>
</div>

<div class="card">
<h3>Питание</h3>
<div class="form-grid">
<div class="form-group">
<label>Калории</label>
<input type="number" id="inp-calories" placeholder="2000" min="0" max="10000">
</div>
<div class="form-group">
<label>Белки (г)</label>
<input type="number" id="inp-proteins" placeholder="80" min="0" max="500">
</div>
<div class="form-group">
<label>Жиры (г)</label>
<input type="number" id="inp-fats" placeholder="70" min="0" max="400">
</div>
<div class="form-group">
<label>Углеводы (г)</label>
<input type="number" id="inp-carbs" placeholder="250" min="0" max="800">
</div>
<div class="form-group">
<label>Вес (кг)</label>
<input type="number" id="inp-weight" placeholder="70.0" min="20" max="300" step="0.1">
<div id="bmi-display"></div>
</div>
<div class="form-group" style="align-self:end">
<button class="btn btn-primary full" id="btn-save-nutrition">Сохранить</button>
</div>
</div>
</div>
</div>

<div id="tab-diary" class="tab-pane">
<div class="card">
<h3>Давление за 30 дней</h3>
<div class="chart-wrap"><canvas id="chart-pressure"></canvas></div>
</div>
<div class="card">
<h3>Самочувствие за 30 дней</h3>
<div class="chart-wrap"><canvas id="chart-wellbeing"></canvas></div>
</div>
<div class="card">
<h3>Вес за 30 дней</h3>
<div class="chart-wrap"><canvas id="chart-weight"></canvas></div>
</div>
<div class="card">
<h3>Анализы</h3>
<div id="analyses-list"></div>
<div class="form-grid mt16">
<div class="form-group">
<label>Тип</label>
<select id="inp-ana-type">
<option value="blood">Кровь</option>
<option value="urine">Моча</option>
<option value="other">Другое</option>
</select>
</div>
<div class="form-group">
<label>Название</label>
<input type="text" id="inp-ana-name" placeholder="Общий анализ крови">
</div>
<div class="form-group">
<label>Дата сдачи</label>
<input type="date" id="inp-ana-date">
</div>
<div class="form-group">
<label>Следующая дата</label>
<input type="date" id="inp-ana-next">
</div>
<div class="form-group full">
<label>Результат</label>
<input type="text" id="inp-ana-result" placeholder="В норме">
</div>
<div class="form-group full">
<button class="btn btn-primary" id="btn-save-analysis">Добавить анализ</button>
</div>
</div>
</div>
<div class="export-row">
<button class="btn btn-secondary btn-sm" id="btn-export-csv">Экспорт CSV</button>
<button class="btn btn-secondary btn-sm" id="btn-export-pdf">Экспорт PDF</button>
</div>
</div>

<div id="tab-risk" class="tab-pane">
<div class="card">
<h3>Оценка рисков</h3>
<div class="score-circle" id="risk-circle">
<div class="score-num" id="risk-score">—</div>
<div class="score-label" id="risk-label">загрузка…</div>
</div>
<div id="risk-factors"></div>
</div>
</div>

<div id="tab-profile" class="tab-pane">
<div class="card">
<h3>Профиль</h3>
<div id="profile-info"></div>
</div>
<div class="card">
<h3>Подписка</h3>
<div id="profile-sub"></div>
<div class="card mt16" id="totp-card">
<h3>Двухфакторная аутентификация (2FA)</h3>
<div id="totp-status"></div>
<div id="totp-setup-area" style="display:none">
<p style="font-size:13px;color:var(--muted);margin-bottom:12px">
Отсканируйте QR-код в приложении-аутентификаторе (Google Authenticator, Authy и др.)
и введите код для подтверждения.</p>
<div id="totp-qr" class="text-center" style="margin:16px 0"></div>
<p id="totp-secret-text" style="font-size:12px;color:var(--muted);text-align:center;word-break:break-all"></p>
<div class="form-group" style="max-width:200px;margin:12px auto">
<input type="text" id="inp-totp-code" placeholder="6-значный код" maxlength="6" autocomplete="off">
</div>
<div class="text-center">
<button class="btn btn-primary" id="btn-confirm-totp">Подтвердить и включить</button>
<button class="btn btn-secondary" id="btn-cancel-totp" style="margin-left:8px">Отмена</button>
</div>
</div>
<div class="form-group" id="totp-disable-area" style="display:none;max-width:200px;margin:12px auto">
<label>Введите код для отключения</label>
<input type="text" id="inp-totp-disable-code" placeholder="6-значный код" maxlength="6" autocomplete="off">
<div class="text-center mt12">
<button class="btn btn-danger" id="btn-disable-totp">Отключить 2FA</button>
</div>
</div>
</div>
</div>
<div class="card text-center">
<form method="POST" action="/auth.php?action=logout" style="display:inline"><input type="hidden" name="csrf" value="<?php echo $csrf; ?>"><button type="submit" class="btn btn-danger" style="cursor:pointer">Выйти из аккаунта</button></form>
</div>
</div>
<?php endif; ?>
</div>

<div class="toast" id="toast"></div>

<script nonce="<?php echo $nonce; ?>">
var CSRF='<?php echo $csrf; ?>';
var USER_HEIGHT=0;
var wellbeingData={mood:0,energy:0,sleep_quality:0};

document.querySelectorAll('.scale-group').forEach(function(g){
var field=g.dataset.field;
g.querySelectorAll('.scale-btn').forEach(function(b){
b.addEventListener('click',function(){
g.querySelectorAll('.scale-btn').forEach(function(x){x.classList.remove('selected');});
b.classList.add('selected');
wellbeingData[field]=parseInt(b.dataset.val);
});
});
});

document.querySelectorAll('.tabs button').forEach(function(b){
b.addEventListener('click',function(){
document.querySelectorAll('.tabs button').forEach(function(x){x.classList.remove('active');});
b.classList.add('active');
document.querySelectorAll('.tab-pane').forEach(function(p){p.classList.remove('active');});
document.getElementById('tab-'+b.dataset.tab).classList.add('active');
if(b.dataset.tab==='diary')loadDiary();
if(b.dataset.tab==='risk')loadRisk();
if(b.dataset.tab==='profile')loadProfile();
});
});

function toast(msg,type){
var t=document.getElementById('toast');
t.textContent=msg;
t.className='toast '+(type||'success')+' show';
setTimeout(function(){t.classList.remove('show');},3000);
}

function apiGet(action){
return fetch('/monitoring-api.php?action='+action,{headers:{'X-CSRF-Token':CSRF},credentials:'same-origin'}).then(function(r){if(!r.ok)return r.json().catch(function(){return{error:'HTTP '+r.status}});return r.json();}).catch(function(e){toast('Ошибка сети','error');return{ok:false};});
}

function apiPost(action,body){
body.csrf=CSRF;
return fetch('/monitoring-api.php?action='+action,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':CSRF},credentials:'same-origin',body:new URLSearchParams(body).toString()}).then(function(r){if(!r.ok&&r.error)toast(r.error,'error');return r.json();}).catch(function(e){toast('Сеть: '+e.message,'error');return{ok:false};});
}

function savePressure(){
var s=parseInt(document.getElementById('inp-systolic').value);
var d=parseInt(document.getElementById('inp-diastolic').value);
var p=parseInt(document.getElementById('inp-pulse').value);
if(!s||!d||!p){toast('Заполните все поля','error');return;}
apiPost('pressure',{systolic:s,diastolic:d,pulse:p}).then(function(r){
if(r.ok){toast('Давление сохранено');diaryLoaded=false;document.getElementById('inp-systolic').value='';document.getElementById('inp-diastolic').value='';document.getElementById('inp-pulse').value='';}
else toast(r.error||'Ошибка','error');
});
}

function saveWellbeing(){
if(!wellbeingData.mood||!wellbeingData.energy||!wellbeingData.sleep_quality){toast('Оцените все параметры','error');return;}
apiPost('wellbeing',wellbeingData).then(function(r){
if(r.ok){toast('Самочувствие сохранено');diaryLoaded=false;document.querySelectorAll('.scale-btn').forEach(function(x){x.classList.remove('selected');});wellbeingData={mood:0,energy:0,sleep_quality:0};}
else toast(r.error||'Ошибка','error');
});
}

function saveActivity(){
var w=parseFloat(document.getElementById('inp-walk').value)||0;
var st=parseInt(document.getElementById('inp-steps').value)||0;
var wa=parseFloat(document.getElementById('inp-water').value)||0;
if(!w&&!st&&!wa){toast('Заполните хотя бы одно поле','error');return;}
apiPost('activity',{walk_min:w,steps:st,water_l:wa}).then(function(r){
if(r.ok){toast('Активность сохранена');diaryLoaded=false;document.getElementById('inp-walk').value='';document.getElementById('inp-steps').value='';document.getElementById('inp-water').value='';}
else toast(r.error||'Ошибка','error');
});
}

function saveNutrition(){
var cal=parseInt(document.getElementById('inp-calories').value)||0;
var pr=parseInt(document.getElementById('inp-proteins').value)||0;
var fa=parseInt(document.getElementById('inp-fats').value)||0;
var ca=parseInt(document.getElementById('inp-carbs').value)||0;
var we=parseFloat(document.getElementById('inp-weight').value)||0;
if(!cal&&!pr&&!fa&&!ca&&!we){toast('Заполните хотя бы одно поле','error');return;}
apiPost('nutrition',{calories:cal,proteins_g:pr,fats_g:fa,carbs_g:ca,weight_kg:we}).then(function(r){
if(r.ok){toast('Питание сохранено');diaryLoaded=false;document.getElementById('inp-calories').value='';document.getElementById('inp-proteins').value='';document.getElementById('inp-fats').value='';document.getElementById('inp-carbs').value='';var w=document.getElementById('inp-weight').value;document.getElementById('inp-weight').value='';if(w&&USER_HEIGHT)showBmi(parseFloat(w));}
else toast(r.error||'Ошибка','error');
});
}

function saveAnalysis(){
var t=document.getElementById('inp-ana-type').value;
var n=document.getElementById('inp-ana-name').value.trim();
var d=document.getElementById('inp-ana-date').value;
var nd=document.getElementById('inp-ana-next').value;
var r=document.getElementById('inp-ana-result').value.trim();
if(!n||!d){toast('Укажите название и дату','error');return;}
apiPost('analyses-add',{type:t,name:n,date:d,next_date:nd,result:r}).then(function(res){
if(res.ok){toast('Анализ добавлен');document.getElementById('inp-ana-name').value='';document.getElementById('inp-ana-date').value='';document.getElementById('inp-ana-next').value='';document.getElementById('inp-ana-result').value='';loadAnalyses();}
else toast(res.error||'Ошибка','error');
});
}

function loadAnalyses(){
apiGet('analyses').then(function(r){
if(!r.ok)return;
var el=document.getElementById('analyses-list');
if(!r.analyses||!r.analyses.length){el.textContent='Нет записей';return;}
var h='<table class="analyses-table"><tr><th>Название</th><th>Тип</th><th>Дата</th><th>Результат</th><th>Следующий</th></tr>';
r.analyses.forEach(function(a){
h+='<tr><td>'+esc(a.name)+'</td><td>'+esc(a.type)+'</td><td>'+esc(a.date)+'</td><td>'+esc(a.result)+'</td><td>'+esc(a.next_date||'—')+'</td></tr>';
});
h+='</table>';
el.innerHTML=h;
});
}

function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}

function drawLineChart(canvasId,datasets,labels){
var canvas=document.getElementById(canvasId);
if(!canvas)return;
var ctx=canvas.getContext('2d');
var dpr=window.devicePixelRatio||1;
var rect=canvas.parentElement.getBoundingClientRect();
canvas.width=rect.width*dpr;
canvas.height=rect.height*dpr;
canvas.style.width=rect.width+'px';
canvas.style.height=rect.height+'px';
ctx.scale(dpr,dpr);
var w=rect.width,h=rect.height;
var pad={t:24,r:16,b:36,l:48};
var cw=w-pad.l-pad.r,ch=h-pad.t-pad.b;
ctx.clearRect(0,0,w,h);

var allVals=[];
datasets.forEach(function(ds){ds.data.forEach(function(v){if(v!==null)allVals.push(v);});});
if(!allVals.length)return;
var minV=Math.floor(Math.min.apply(null,allVals)*0.95);
var maxV=Math.ceil(Math.max.apply(null,allVals)*1.05);
if(minV===maxV){minV-=1;maxV+=1;}
var range=maxV-minV;

function xPos(i){return pad.l+(i/(labels.length-1||1))*cw;}
function yPos(v){return pad.t+ch-((v-minV)/range)*ch;}

ctx.strokeStyle='rgba(255,255,255,0.06)';
ctx.lineWidth=1;
for(var g=0;g<5;g++){
var gy=pad.t+(ch/4)*g;
ctx.beginPath();ctx.moveTo(pad.l,gy);ctx.lineTo(w-pad.r,gy);ctx.stroke();
var gv=maxV-(range/4)*g;
ctx.fillStyle='#7a8a9e';ctx.font='11px sans-serif';ctx.textAlign='right';
ctx.fillText(Math.round(gv),pad.l-8,gy+4);
}

ctx.fillStyle='#7a8a9e';ctx.font='10px sans-serif';ctx.textAlign='center';
var step=Math.max(1,Math.floor(labels.length/8));
labels.forEach(function(l,i){
if(i%step===0||i===labels.length-1){
ctx.fillText(l,xPos(i),h-pad.b+18);
}
});

var colors=['#1b998b','#e74c3c','#f39c12'];
datasets.forEach(function(ds,di){
ctx.beginPath();
ctx.strokeStyle=colors[di%colors.length];
ctx.lineWidth=2;
ctx.lineJoin='round';
var started=false;
ds.data.forEach(function(v,i){
if(v===null)return;
var x=xPos(i),y=yPos(v);
if(!started){ctx.moveTo(x,y);started=true;}
else ctx.lineTo(x,y);
});
ctx.stroke();

ds.data.forEach(function(v,i){
if(v===null)return;
var x=xPos(i),y=yPos(v);
ctx.beginPath();ctx.arc(x,y,3,0,Math.PI*2);ctx.fillStyle=colors[di%colors.length];ctx.fill();
});
});

ctx.font='11px sans-serif';ctx.textAlign='left';
datasets.forEach(function(ds,di){
var lx=pad.l+di*120;
var ly=pad.t-10;
ctx.fillStyle=colors[di%colors.length];
ctx.fillRect(lx,ly-8,12,3);
ctx.fillStyle='#e0e6ed';
ctx.fillText(ds.label,lx+16,ly);
});
}

var diaryLoaded=false;
function loadDiary(){
if(diaryLoaded){loadAnalyses();return;}
diaryLoaded=true;
apiGet('history&days=30').then(function(r){
if(!r.ok)return;
var labels=[];
var presSys=[],presDia=[];
var moodArr=[],energyArr=[],sleepArr=[];
var weightArr=[];

var pLen=r.pressure?r.pressure.length:0;
var wLen=r.wellbeing?r.wellbeing.length:0;
var wtLen=r.weight?r.weight.length:0;
var maxLen=Math.max(pLen,wLen,wtLen,1);

for(var i=0;i<maxLen;i++) labels.push(i+1);

if(r.pressure){
r.pressure.forEach(function(p){
presSys.push(p.systolic);
presDia.push(p.diastolic);
});
while(presSys.length<maxLen){presSys.push(null);presDia.push(null);}
}
if(r.wellbeing){
r.wellbeing.forEach(function(wb){
moodArr.push(wb.mood);
energyArr.push(wb.energy);
sleepArr.push(wb.sleep_quality);
});
while(moodArr.length<maxLen){moodArr.push(null);energyArr.push(null);sleepArr.push(null);}
}
if(r.weight){
r.weight.forEach(function(wt){weightArr.push(wt.weight_kg);});
while(weightArr.length<maxLen)weightArr.push(null);
}

drawLineChart('chart-pressure',[{label:'Систолическое',data:presSys},{label:'Диастолическое',data:presDia}],labels);
drawLineChart('chart-wellbeing',[{label:'Настроение',data:moodArr},{label:'Энергия',data:energyArr},{label:'Сон',data:sleepArr}],labels);
drawLineChart('chart-weight',[{label:'Вес (кг)',data:weightArr}],labels);
});
loadAnalyses();
}

function loadRisk(){
apiGet('risk-map').then(function(r){
if(!r.ok)return;
var scoreEl=document.getElementById('risk-score');
var labelEl=document.getElementById('risk-label');
var circle=document.getElementById('risk-circle');
var factorsEl=document.getElementById('risk-factors');
scoreEl.textContent=r.score;
labelEl.textContent=r.label;
var color=r.level==='high'?'#e74c3c':r.level==='medium'?'#f39c12':'#1b998b';
circle.style.background='radial-gradient(circle,'+color+'22 0%,'+color+'08 70%,transparent 100%)';
circle.style.border='3px solid '+color;

if(r.factors&&r.factors.length){
var fh='<h3 style="margin-top:20px;font-size:14px;color:var(--accent)">Факторы</h3>';
r.factors.forEach(function(f){
var cls=f.impact==='high'?'high':f.impact==='medium'?'medium':'low';
var impTxt=f.impact==='high'?'Высокий':f.impact==='medium'?'Средний':'Низкий';
fh+='<div class="factor-item"><span class="factor-name">'+esc(f.name)+'</span><span class="factor-impact '+cls+'">'+impTxt+'</span></div>';
});
factorsEl.innerHTML=fh;
}
});
}

function loadProfile(){
apiGet('me').then(function(r){
if(!r.ok)return;
var u=r.user||{};
var infoEl=document.getElementById('profile-info');
loadTotpStatus();
USER_HEIGHT=r.user.height_cm||0;
infoEl.innerHTML='<div class="profile-row"><span class="lbl">Имя</span><span class="val">'+esc(u.name||'')+'</span></div>'
+'<div class="profile-row"><span class="lbl">Email</span><span class="val">'+esc(u.email||'')+'</span></div>'
+'<div class="profile-row"><span class="lbl">Роль</span><span class="val">'+esc(u.role||'')+'</span></div>'
+'<div class="profile-row"><span class="lbl">Телефон</span><span class="val">'+esc(u.phone||'—')+'</span></div>'+
'<div class="profile-row"><span class="lbl">Рост</span><span class="val"><span id="profile-height-val">'+(USER_HEIGHT?USER_HEIGHT:'—')+'</span> см</span></div>'+
'<div class="profile-row" style="margin-top:4px"><span class="lbl"></span><span class="val" style="display:flex;gap:8px;align-items:center">'+
'<input type="number" id="inp-height" placeholder="170" min="100" max="250" value="'+(USER_HEIGHT||'')+'" style="max-width:80px;padding:6px 10px;border:1px solid var(--border);border-radius:6px;font-size:13px">'+
'<span style="font-size:13px;color:var(--muted)">см</span>'+
'<button class="btn btn-primary btn-sm" id="btn-save-height">Сохранить</button></span></div>';

var sub=r.subscription||{};
var subEl=document.getElementById('profile-sub');
var badgeCls=sub.status==='active'?'active':'inactive';
var badgeTxt=sub.status==='active'?'Активна':'Не активна';
subEl.innerHTML='<div class="profile-row"><span class="lbl">Тариф</span><span class="val">'+esc(sub.service||'—')+'</span></div>'
+'<div class="profile-row"><span class="lbl">Статус</span><span class="val"><span class="sub-badge '+badgeCls+'">'+badgeTxt+'</span></span></div>'
+'<div class="profile-row"><span class="lbl">Действует до</span><span class="val">'+esc(sub.expires_at||'—')+'</span></div>';
});
}

function saveHeight(){
var h=parseInt(document.getElementById('inp-height').value);
if(!h||h<100||h>250){toast('Введите рост от 100 до 250 см','error');return;}
apiPost('save-height',{height_cm:h}).then(function(r){
if(r.ok){USER_HEIGHT=h;document.getElementById('profile-height-val').textContent=h;toast('Рост сохранён');}
else toast(r.error||'Ошибка','error');
});
}

function showBmi(weightKg){
if(!USER_HEIGHT||!weightKg)return;
var h=USER_HEIGHT/100;
var bmi=weightKg/(h*h);
var minNorm=18.5*h*h;
var maxNorm=24.9*h*h;
var need='';
if(weightKg<minNorm)need='Набрать '+(minNorm-weightKg).toFixed(1)+' кг';
else if(weightKg>maxNorm)need='Сбросить '+(weightKg-maxNorm).toFixed(1)+' кг';
else need='В норме';
var cat=bmi<18.5?'Недостаток':(bmi<25?'Норма':(bmi<30?'Избыток':'Ожирение'));
document.getElementById('bmi-display').innerHTML='<div style="margin-top:12px;padding:12px;background:var(--bg);border-radius:8px;font-size:14px">'+
'<div><strong>ИМТ:</strong> '+bmi.toFixed(1)+' ('+cat+')</div>'+
'<div><strong>Норма веса:</strong> '+minNorm.toFixed(1)+' — '+maxNorm.toFixed(1)+' кг</div>'+
'<div style="margin-top:4px;font-weight:600;color:'+(need==='В норме'?'var(--green, #22c55e)':'var(--red, #ef4444)')+'">'+need+'</div></div>';
}

function doLogout(){
fetch('/auth.php?action=logout',{method:'POST',headers:{'X-CSRF-Token':CSRF},credentials:'same-origin'}).then(function(){window.location.href='/login.html';}).catch(function(){window.location.href='/login.html';});
}

function exportData(fmt){
apiGet('history&days=30').then(function(r){
if(!r.ok){toast('Ошибка экспорта','error');return;}
if(fmt==='csv'){
var rows=['Дата;Систолическое;Диастолическое;Пульс;Настроение;Энергия;Сон;Вес'];
if(r.pressure){
r.pressure.forEach(function(p,i){
var wb=r.wellbeing&&r.wellbeing[i]?r.wellbeing[i]:{};
var wt=r.weight&&r.weight[i]?r.weight[i]:{};
rows.push([p.date,p.systolic,p.diastolic,p.pulse,wb.mood||'',wb.energy||'',wb.sleep_quality||'',wt.weight_kg||''].join(';'));
});
}
var blob=new Blob(['\uFEFF'+rows.join('\n')],{type:'text/csv;charset=utf-8'});
var a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='health_diary.csv';a.click();
toast('CSV экспортирован');
}else{
toast('PDF экспорт в разработке','error');
}
});
}


function loadTotpStatus(){
apiGet('me').then(function(r){
if(!r.ok)return;
var el=document.getElementById('totp-status');
if(r.user&&r.user.totp_enabled){
el.innerHTML='<div class="profile-row"><span class="lbl">Статус</span><span class="val"><span class="sub-badge active">Включена</span></span></div>'
+'<div class="profile-row"><span class="lbl">Приложение</span><span class="val">Google Authenticator / Authy</span></div>'
+'<div style="margin-top:12px"><button class="btn btn-secondary btn-sm" id="btn-start-totp-setup">Переключить ключ</button>'
+' <button class="btn btn-danger btn-sm" id="btn-show-totp-disable">Отключить 2FA</button></div>';
document.getElementById('totp-setup-area').style.display='none';
document.getElementById('totp-disable-area').style.display='none';
}else{
el.innerHTML='<p style="font-size:13px;color:var(--muted)">2FA не подключена. Используйте приложение-аутентификатор для повышения безопасности.</p>'
+'<div style="margin-top:12px"><button class="btn btn-primary btn-sm" id="btn-start-totp-setup-setup">Настроить 2FA</button></div>';
document.getElementById('totp-setup-area').style.display='none';
document.getElementById('totp-disable-area').style.display='none';
}
});
}

function startTotpSetup(){
apiPost('totp-setup',{}).then(function(r){
if(!r.ok){toast(r.error||'Ошибка','error');return;}
document.getElementById('totp-setup-area').style.display='block';
document.getElementById('totp-qr').innerHTML='<img src="'+r.qr_url+'" alt="QR-код" style="max-width:200px">';
document.getElementById('totp-secret-text').textContent='Ключ: '+r.secret;
document.getElementById('totp-status').innerHTML='';
toast('Отсканируйте QR-код в приложении','success');
});
}

function confirmTotp(){
var code=document.getElementById('inp-totp-code').value.trim();
if(!code||code.length!==6){toast('Введите 6-значный код','error');return;}
apiPost('totp-enable',{code:code}).then(function(r){
if(r.ok){toast('2FA включена!');document.getElementById('inp-totp-code').value='';loadTotpStatus();showBmiFromApi();}
else toast(r.error||'Ошибка','error');
});
}

function cancelTotp(){
document.getElementById('totp-setup-area').style.display='none';
document.getElementById('inp-totp-code').value='';
loadTotpStatus();
showBmiFromApi();
}

function showTotpDisable(){
document.getElementById('totp-disable-area').style.display='block';
document.getElementById('totp-setup-area').style.display='none';
}

function disableTotp(){
var code=document.getElementById('inp-totp-disable-code').value.trim();
if(!code||code.length!==6){toast('Введите 6-значный код','error');return;}
apiPost('totp-disable',{code:code}).then(function(r){
if(r.ok){toast('2FA отключена');document.getElementById('inp-totp-disable-code').value='';document.getElementById('totp-disable-area').style.display='none';loadTotpStatus();showBmiFromApi();}
else toast(r.error||'Ошибка','error');
});
}


document.addEventListener('DOMContentLoaded',function(){
apiGet('today').then(function(r){
if(r.ok&&r.nutrition&&r.nutrition.weight_kg)showBmi(parseFloat(r.nutrition.weight_kg));
});
apiGet('me').then(function(r){
if(r.ok&&r.user)USER_HEIGHT=r.user.height_cm||0;
});
});

window.addEventListener('resize',function(){
if(diaryLoaded){
apiGet('history&days=30').then(function(r){
if(!r.ok)return;
var labels=[];
var presSys=[],presDia=[];
var moodArr=[],energyArr=[],sleepArr=[];
var weightArr=[];
var pLen=r.pressure?r.pressure.length:0;
var wLen=r.wellbeing?r.wellbeing.length:0;
var wtLen=r.weight?r.weight.length:0;
var maxLen=Math.max(pLen,wLen,wtLen,1);
for(var i=0;i<maxLen;i++)labels.push(i+1);
if(r.pressure){r.pressure.forEach(function(p){presSys.push(p.systolic);presDia.push(p.diastolic);});while(presSys.length<maxLen){presSys.push(null);presDia.push(null);}}
if(r.wellbeing){r.wellbeing.forEach(function(wb){moodArr.push(wb.mood);energyArr.push(wb.energy);sleepArr.push(wb.sleep_quality);});while(moodArr.length<maxLen){moodArr.push(null);energyArr.push(null);sleepArr.push(null);}}
if(r.weight){r.weight.forEach(function(wt){weightArr.push(wt.weight_kg);});while(weightArr.length<maxLen)weightArr.push(null);}
drawLineChart('chart-pressure',[{label:'Систолическое',data:presSys},{label:'Диастолическое',data:presDia}],labels);
drawLineChart('chart-wellbeing',[{label:'Настроение',data:moodArr},{label:'Энергия',data:energyArr},{label:'Сон',data:sleepArr}],labels);
drawLineChart('chart-weight',[{label:'Вес (кг)',data:weightArr}],labels);
});
}
});
}

function showBmiFromApi(){
apiGet('me').then(function(r){if(r.ok&&r.user)USER_HEIGHT=r.user.height_cm||0;});
}

document.addEventListener('click',function(e){
var id=e.target.id;
if(id==='btn-save-pressure')savePressure();
else if(id==='btn-save-wellbeing')saveWellbeing();
else if(id==='btn-save-activity')saveActivity();
else if(id==='btn-save-nutrition')saveNutrition();
else if(id==='btn-save-analysis')saveAnalysis();
else if(id==='btn-export-csv')exportData('csv');
else if(id==='btn-export-pdf')exportData('pdf');
else if(id==='btn-confirm-totp')confirmTotp();
else if(id==='btn-cancel-totp')cancelTotp();
else if(id==='btn-disable-totp')disableTotp();
else if(id==='btn-save-height')saveHeight();
else if(id==='btn-start-totp-setup')startTotpSetup();
else if(id==='btn-start-totp-setup-setup')startTotpSetup();
else if(id==='btn-show-totp-disable')showTotpDisable();
});
</script>
</body>
</html>
