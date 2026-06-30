<?php
require_once __DIR__ . '/lib.php';
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate, max-age=0, s-maxage=0');
header('Pragma: no-cache');

$user = startSession();
if (!$user) { header('Location: /auth.php?action=login-form'); exit; }
if ($user['role'] !== 'relative' && $user['role'] !== 'family' && (int)($user['is_family'] ?? 0) !== 1) { header('Location: /me.php'); exit; }

if (empty($_COOKIE['rv_auth']) && isset($_SESSION['uid'])) {
    $authCookieVal = bin2hex(random_bytes(48));
    $authHash = hash('sha256', $authCookieVal);
    db()->prepare('UPDATE users SET auth_cookie = ? WHERE id = ?')->execute([$authHash, $user['id']]);
    setcookie('rv_auth', $user['id'] . ':' . $authCookieVal, ['expires' => time() + 86400 * 30, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

$fl = db()->prepare('SELECT patient_user_id FROM family_links WHERE family_user_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1');
$fl->execute([$user['id']]);
$flr = $fl->fetch();
$defaultPid = $flr ? (int)$flr['patient_user_id'] : 0;
$csrf = csrfToken();
$nonce = cspNonce();
cspHeader($nonce);

$pName = '';
$noPatient = $defaultPid === 0;
if ($defaultPid) {
    $pn = db()->prepare('SELECT name FROM users WHERE id = ?');
    $pn->execute([$defaultPid]);
    $pName = $pn->fetchColumn() ?: '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-Content-Type-Options" content="nosniff">
<meta http-equiv="X-Frame-Options" content="DENY">
<title>Семейный кабинет — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<style nonce="<?=$nonce?>">
:root{--bg:#f7f5f2;--card:#ffffff;--text:#1a1a2e;--muted:#7c8290;--border:#e8e6e1;--accent:#1b998b;--accent-l:#2ED3A5;--gold:#c8a84e;--green:#22a55b;--sky:#0e8fcc;--rose:#d94466;--danger:#e74c3c;--warn:#f39c12}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'PT Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
a{text-decoration:none;color:var(--accent)}
.container{max-width:900px;margin:0 auto;padding:0 16px}
nav{position:sticky;top:0;z-index:100;background:rgba(247,245,242,.96);backdrop-filter:blur(8px);border-bottom:1px solid var(--border);height:56px;display:flex;align-items:center;padding:0 16px}
nav .logo{font-size:1.1rem;font-weight:800;color:var(--accent)}
nav .logo span{color:var(--gold)}
nav .spacer{flex:1}
nav .logout{font-size:.78rem;color:var(--muted);cursor:pointer}
.header{padding:20px 0 10px}
.header h1{font-family:'PT Serif',serif;font-size:1.3rem;margin-bottom:4px}
.header-sub{font-size:.78rem;color:var(--muted)}
.patient-name{color:var(--accent);font-weight:700}
.disclaimer{font-size:.62rem;color:var(--muted);font-style:italic;padding:8px 0;text-align:center;border-top:1px solid var(--border);margin-top:20px}
.tabs{display:flex;gap:0;border-bottom:2px solid var(--border);margin-bottom:16px}
.tab{padding:10px 16px;font-size:.82rem;font-weight:600;color:var(--muted);cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-2px;transition:all .15s}
.tab.active{color:var(--accent);border-bottom-color:var(--accent)}
.panel{display:none}
.panel.active{display:block}
.card{padding:16px;border-radius:12px;background:var(--card);border:1px solid var(--border);margin-bottom:10px}
.card-ttl{font-size:.88rem;font-weight:700;margin-bottom:8px}
.index-box{text-align:center;padding:24px 16px}
.index-val{font-size:3rem;font-weight:800;line-height:1}
.index-val.low{color:var(--danger)}
.index-val.mid{color:var(--warn)}
.index-val.high{color:var(--green)}
.index-lbl{font-size:.72rem;color:var(--muted);margin-top:4px}
.index-bar{height:8px;border-radius:4px;background:var(--border);margin-top:10px;overflow:hidden}
.index-bar-fill{height:100%;border-radius:4px;transition:width .4s}
.wheel-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.wheel-item{padding:12px;border-radius:8px;background:var(--bg);text-align:center}
.wheel-item .w-icon{font-size:20px;margin-bottom:4px}
.wheel-item .w-val{font-size:1.4rem;font-weight:800}
.wheel-item .w-lbl{font-size:.62rem;color:var(--muted)}
.wheel-item .w-bar{height:4px;border-radius:2px;background:var(--border);margin-top:6px;overflow:hidden}
.wheel-item .w-bar-f{height:100%;border-radius:2px}
.flag-list{list-style:none}
.flag-item{padding:10px 12px;border-radius:8px;border-left:3px solid var(--danger);background:rgba(231,76,60,.03);margin-bottom:6px;font-size:.78rem;display:flex;align-items:center;gap:8px}
.flag-item.warn{border-left-color:var(--warn);background:rgba(243,156,18,.03)}
.flag-date{font-size:.62rem;color:var(--muted);flex-shrink:0}
.burnout-box{display:flex;align-items:center;gap:12px;padding:14px}
.burnout-icon{font-size:28px}
.burnout-val{font-size:1.2rem;font-weight:800}
.burnout-lbl{font-size:.68rem;color:var(--muted)}
.burnout-desc{font-size:.72rem;color:var(--muted);margin-top:4px}
.notif-list{list-style:none}
.notif-item{padding:10px 12px;border-radius:8px;background:var(--bg);margin-bottom:6px;font-size:.78rem;border-left:3px solid var(--accent)}
.notif-item.read{border-left-color:var(--border);opacity:.6}
.notif-time{font-size:.62rem;color:var(--muted);margin-top:2px}
.diary-entry{padding:12px;border-radius:8px;background:var(--bg);margin-bottom:8px}
.diary-date{font-size:.68rem;color:var(--accent);font-weight:600;margin-bottom:4px}
.diary-text{font-size:.78rem;color:var(--text);line-height:1.4}
.diary-comment-form{margin-top:6px;display:flex;gap:6px}
.diary-comment-form input{flex:1;padding:6px 10px;border-radius:6px;border:1px solid var(--border);font-size:.72rem;font-family:inherit}
.diary-comment-form button{padding:6px 14px;border-radius:6px;background:var(--accent);color:#fff;border:none;font-size:.72rem;font-weight:700;cursor:pointer}
.empty-state{text-align:center;padding:30px;color:var(--muted);font-size:.82rem}
.empty-icon{font-size:36px;margin-bottom:8px;opacity:.5}
@media(max-width:480px){.wheel-grid{grid-template-columns:1fr 1fr}.tabs{overflow-x:auto}.tab{white-space:nowrap;padding:8px 12px;font-size:.75rem}}
</style>
<meta name="yandex-verification" content="c3dfcc688122c8bf">
</head>
<body>

<nav>
<a href="family.php" class="logo">🌿 Renova<span>Via</span></a>
<div class="spacer"></div>
<span style="font-size:.75rem;color:var(--muted);margin-right:12px">👤 <?=htmlspecialchars($pName)?></span>
<span class="logout" id="logoutBtn">Выйти</span>
</nav>

<div class="container">
<div class="header">
<h1>Семейный кабинет</h1>
<?php if ($noPatient): ?>
<div class="header-sub" style="color:var(--rose)">Вы не привязаны к пациенту. Попросите пациента пригласить вас через раздел «Семья» в кабинете.</div>
<?php else: ?>
<div class="header-sub">Динамика восстановления пациента <span class="patient-name"><?=htmlspecialchars($pName)?></span></div>
<?php endif; ?>
</div>

<div class="tabs">
<div class="tab active" data-tab="overview">Обзор</div>
<div class="tab" data-tab="wheel">Колесо</div>
<div class="tab" data-tab="flags">Красные флаги</div>
<div class="tab" data-tab="diary">Дневник</div>
<div class="tab" data-tab="notif">Уведомления</div>
</div>

<div class="panel active" id="panel-overview">
<div class="card index-box">
<div class="index-lbl">Индекс восстановления</div>
<div class="index-val" id="indexVal">—</div>
<div class="index-bar"><div class="index-bar-fill" id="indexBar" style="width:0"></div></div>
</div>
<div class="card burnout-box">
<div class="burnout-icon" id="burnoutIcon">💚</div>
<div><div class="burnout-val" id="burnoutVal">—</div><div class="burnout-lbl">Ваше состояние</div><div class="burnout-desc" id="burnoutDesc"></div></div>
</div>
<div class="card">
<div class="card-ttl">Последние 7 дней</div>
<div id="weekSummary" class="empty-state"><div class="empty-icon">📊</div>Загрузка...</div>
</div>
</div>

<div class="panel" id="panel-wheel">
<div class="card">
<div class="card-ttl">Колесо восстановления (5 доменов)</div>
<div class="wheel-grid" id="wheelGrid"></div>
</div>
<div style="font-size:.68rem;color:var(--muted);font-style:italic;margin-top:4px">Колесо видно только семье и специалистам. Пациент видит только Индекс.</div>
</div>

<div class="panel" id="panel-flags">
<div class="card">
<div class="card-ttl">🔴 Красные флаги</div>
<ul class="flag-list" id="flagList"></ul>
<div class="empty-state" id="flagsEmpty" style="display:none"><div class="empty-icon">✅</div>Красных флагов нет</div>
</div>
</div>

<div class="panel" id="panel-diary">
<div class="card">
<div class="card-ttl">Дневник пациента</div>
<div id="diaryList"></div>
</div>
</div>

<div class="panel" id="panel-notif">
<div class="card">
<div class="card-ttl">Уведомления</div>
<ul class="notif-list" id="notifList"></ul>
<div class="empty-state" id="notifEmpty" style="display:none"><div class="empty-icon">🔔</div>Нет уведомлений</div>
</div>
</div>

<div class="disclaimer">RenovaVia не заменяет консультацию врача и не оказывает медицинские услуги. Колесо и индекс — информационные показатели самоорганизации, не медицинские диагнозы.</div>
</div>

<script nonce="<?=$nonce?>">
const PID=<?=$defaultPid?>;
const CSRF='<?=$csrf?>';
function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}

document.getElementById('logoutBtn').addEventListener('click',function(){location.href='auth.php?action=logout';});

document.querySelectorAll('.tab').forEach(function(t){
t.addEventListener('click',function(){
document.querySelectorAll('.tab').forEach(function(x){x.classList.remove('active');});
document.querySelectorAll('.panel').forEach(function(x){x.classList.remove('active');});
t.classList.add('active');
document.getElementById('panel-'+t.dataset.tab).classList.add('active');
});
});

async function api(q){const r=await fetch('recovery.php?'+q);return r.json();}

async function loadOverview(){
const d=await api('action=index&patient_id='+PID);
if(!d.ok){document.getElementById('indexVal').textContent='—';return;}
const idx=d.index??0;
const el=document.getElementById('indexVal');
el.textContent=idx;
el.className='index-val '+(idx<40?'low':idx<70?'mid':'high');
const bar=document.getElementById('indexBar');
bar.style.width=idx+'%';
bar.style.background=idx<40?'var(--danger)':idx<70?'var(--warn)':'var(--green)';
const bLvl=d.burnout??0;
document.getElementById('burnoutIcon').textContent=bLvl<30?'💚':bLvl<60?'💛':'❤️';
document.getElementById('burnoutVal').textContent=bLvl<30?'Норма':bLvl<60?'Усталость':'Риск выгорания';
document.getElementById('burnoutDesc').textContent=bLvl<30?'Вы справляетесь.':bLvl<60?'Обратите внимание на отдых.':'Поговорите с кем-то близким.';
if(d.week){
const w=d.week;
document.getElementById('weekSummary').innerHTML=
'<div style="display:flex;gap:8px;flex-wrap:wrap">'+
'<div style="font-size:.78rem">📝 Дневник: <b>'+esc(String(w.diary_days||0))+'/7</b></div>'+
'<div style="font-size:.78rem">✅ Миссии: <b>'+esc(String(w.mission_days||0))+'/7</b></div>'+
'<div style="font-size:.78rem">🩺 Давление: <b>'+esc(String(w.pressure_logs||0))+'</b></div>'+
'<div style="font-size:.78rem">😊 Настроение: <b>'+esc(String(w.mood_avg||'—'))+'</b></div>'+
'</div>';
}
}

async function loadWheel(){
const d=await api('action=wheel&patient_id='+PID);
if(!d.ok)return;
const w=d.wheel||{};
const domains=[
{key:'movement',icon:'🦵',label:'Движение'},
{key:'speech',icon:'🗣',label:'Речь'},
{key:'memory',icon:'🧠',label:'Память'},
{key:'mood',icon:'😊',label:'Настроение'},
{key:'independence',icon:'🏠',label:'Самостоятельность'}
];
const colors=['var(--accent)','var(--sky)','var(--gold)','var(--green)','var(--accent-l)'];
let h='';
domains.forEach(function(dm,i){
const v=w[dm.key]??0;
h+='<div class="wheel-item"><div class="w-icon">'+dm.icon+'</div><div class="w-val" style="color:'+colors[i]+'">'+v+'%</div><div class="w-lbl">'+esc(dm.label)+'</div><div class="w-bar"><div class="w-bar-f" style="width:'+v+'%;background:'+colors[i]+'"></div></div></div>';
});
document.getElementById('wheelGrid').innerHTML=h;
}

async function loadFlags(){
const d=await api('action=flags&patient_id='+PID);
const list=document.getElementById('flagList');
const empty=document.getElementById('flagsEmpty');
if(!d.ok||!d.flags||d.flags.length===0){list.innerHTML='';empty.style.display='block';return;}
empty.style.display='none';
let h='';
d.flags.forEach(function(f){
h+='<li class="flag-item '+(f.severity==='warn'?'warn':'')+'"><span>'+esc(f.text)+'</span><span class="flag-date">'+esc(f.date)+'</span></li>';
});
list.innerHTML=h;
}

async function loadDiary(){
const d=await api('action=diary&patient_id='+PID);
if(!d.ok||!d.entries){document.getElementById('diaryList').innerHTML='<div class="empty-state"><div class="empty-icon">📝</div>Нет записей</div>';return;}
let h='';
d.entries.forEach(function(e){
h+='<div class="diary-entry"><div class="diary-date">'+esc(e.date)+'</div><div class="diary-text">'+esc(e.text)+'</div>'+
'<div class="diary-comment-form"><input placeholder="Комментарий..." data-entry="'+e.id+'"><button class="comment-btn" data-entry="'+e.id+'">→</button></div></div>';
});
document.getElementById('diaryList').innerHTML=h;
document.querySelectorAll('.comment-btn').forEach(function(btn){
btn.addEventListener('click',function(){addComment(this);});
});
}

async function addComment(btn){
var inp=btn.previousElementSibling;
var eid=inp.dataset.entry;
var txt=inp.value.trim();
if(!txt)return;
await fetch('recovery.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'diary-comment',entry_id:eid,text:txt,patient_id:PID,csrf:CSRF})});
inp.value='';
}

async function loadNotifs(){
const d=await api('action=notifications&patient_id='+PID);
const list=document.getElementById('notifList');
const empty=document.getElementById('notifEmpty');
if(!d.ok||!d.notifications||d.notifications.length===0){list.innerHTML='';empty.style.display='block';return;}
empty.style.display='none';
let h='';
d.notifications.forEach(function(n){
h+='<li class="notif-item '+(n.is_read?'read':'')+'">'+esc(n.title)+(n.body?'<div style="font-size:.68rem;color:var(--muted);margin-top:2px">'+esc(n.body)+'</div>':'')+'<div class="notif-time">'+esc(n.created_at)+'</div></li>';
});
list.innerHTML=h;
}

<?php if (!$noPatient): ?>
loadOverview();
loadWheel();
loadFlags();
loadDiary();
loadNotifs();
<?php endif; ?>
</script>
</body>
</html>