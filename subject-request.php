<?php
require_once __DIR__ . '/lib.php';
rvSessionStart();
header_remove('X-Powered-By');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
$nonce = cspNonce();
cspHeader($nonce);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-Content-Type-Options" content="nosniff">
<title>Запрос на персональные данные — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<style nonce="<?=$nonce?>">
:root{--bg:#f7f5f2;--card:#ffffff;--text:#1a1a2e;--muted:#7c8290;--border:#e8e6e1;--accent:#1b998b;--green:#22a55b;--rose:#d94466}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'PT Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
a{color:var(--accent);text-decoration:none}
.container{max-width:600px;margin:0 auto;padding:0 16px}
nav{position:sticky;top:0;z-index:100;background:rgba(247,245,242,.96);backdrop-filter:blur(8px);border-bottom:1px solid var(--border);height:56px;display:flex;align-items:center;padding:0 16px}
nav .logo{font-size:1.1rem;font-weight:800;color:var(--accent)}
nav .logo span{color:#c8a84e}
h1{font-family:'PT Serif',serif;font-size:1.3rem;margin:20px 0 6px}
.sub{font-size:.78rem;color:var(--muted);margin-bottom:20px;line-height:1.5}
.form-group{margin-bottom:14px}
label{display:block;font-size:.82rem;font-weight:600;margin-bottom:4px}
input,select,textarea{width:100%;padding:10px 14px;border-radius:8px;border:1px solid var(--border);font-family:inherit;font-size:.88rem}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--accent)}
textarea{min-height:100px;resize:vertical}
.req{color:var(--rose);font-size:.72rem}
.hint{font-size:.68rem;color:var(--muted);margin-top:2px}
.btn{display:block;width:100%;padding:14px;border-radius:12px;background:var(--accent);color:#fff;font-size:.95rem;font-weight:700;border:none;cursor:pointer;margin-top:8px}
.btn:disabled{background:var(--muted);cursor:not-allowed}
.disclaimer{font-size:.62rem;color:var(--muted);font-style:italic;padding:8px 0;text-align:center;border-top:1px solid var(--border);margin-top:20px}
.success{display:none;text-align:center;padding:30px 0}
.success-icon{font-size:48px;margin-bottom:12px}
.success h2{font-family:'PT Serif',serif;font-size:1.2rem;margin-bottom:8px}
.success p{font-size:.82rem;color:var(--muted);margin-bottom:4px}
.success .ref{font-size:.92rem;font-weight:700;color:var(--accent);margin:12px 0}
</style>
</head>
<body>
<nav>
<a href="index.html" class="logo">🌿 Renova<span>Via</span></a>
</nav>
<div class="container">
<h1>Запрос на персональные данные</h1>
<div class="sub">В соответствии со ст. 14 Федерального закона №152-ФЗ вы имеете право запросить свои данные, потребовать их уточнения или удаления. Срок рассмотрения — 30 календарных дней.</div>

<div id="formSection">
<div class="form-group">
<label>ФИО <span class="req">*</span></label>
<input type="text" id="name" placeholder="Иванов Иван Иванович" required>
</div>
<div class="form-group">
<label>Email <span class="req">*</span></label>
<input type="email" id="email" placeholder="email@example.com" required>
<div class="hint">На этот email будет направлен ответ</div>
</div>
<div class="form-group">
<label>Тип запроса <span class="req">*</span></label>
<select id="type">
<option value="access">Предоставить мои данные (право на доступ)</option>
<option value="correction">Уточнить данные (право на уточнение)</option>
<option value="deletion">Удалить мои данные (право на удаление)</option>
<option value="withdraw_consent">Отозвать согласие на обработку</option>
<option value="objection">Возразить против обработки</option>
<option value="other">Другое</option>
</select>
</div>
<div class="form-group">
<label>Описание запроса <span class="req">*</span></label>
<textarea id="desc" placeholder="Опишите, какие данные вы хотите получить / уточнить / удалить..."></textarea>
</div>
<button class="btn" id="submitBtn">Отправить запрос</button>
</div>

<div class="success" id="successSection">
<div class="success-icon">✅</div>
<h2>Запрос принят</h2>
<p>Ваш регистрационный номер:</p>
<div class="ref" id="refNum"></div>
<p>Срок рассмотрения: 30 календарных дней.</p>
<p>Ответ будет направлен на указанный email.</p>
</div>

<div class="disclaimer">RenovaVia — ООО «РеноваВиа», ИНН 5029299978, ОГРН 1265000036905. РКН 77-26-555099. Запросы также можно направить письмом: 141014, Мытищи, ул. Благовещенская, д. 15, кв. 86, или на legal@renovavia.ru.</div>
</div>

<script nonce="<?=$nonce?>">
var CSRF='<?=csrfToken();?>';
document.getElementById('submitBtn').addEventListener('click',function(){
var name=document.getElementById('name').value.trim();
var email=document.getElementById('email').value.trim();
var type=document.getElementById('type').value;
var desc=document.getElementById('desc').value.trim();
if(!name||!email||!desc){alert('Заполните все обязательные поля');return;}
var btn=this;
btn.disabled=true;
btn.textContent='Отправка...';
fetch('subject-request-api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF},body:JSON.stringify({name:name,email:email,request_type:type,description:desc,csrf:CSRF})})
.then(function(r){return r.json();})
.then(function(d){
if(d.ok){
document.getElementById('formSection').style.display='none';
document.getElementById('successSection').style.display='block';
document.getElementById('refNum').textContent=d.reference;
}else{alert(d.error||'Ошибка');btn.disabled=false;btn.textContent='Отправить запрос';}
})
.catch(function(){alert('Сетевая ошибка');btn.disabled=false;btn.textContent='Отправить запрос';});
});
</script>
</body>
</html>