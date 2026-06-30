<?php
require_once __DIR__ . '/lib.php';
header_remove('X-Powered-By');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('X-Content-Type-Options: nosniff');
$nonce = cspNonce();
cspHeader($nonce);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Результат оплаты — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<style nonce="<?=$nonce?>">
:root{--bg:#f7f5f2;--card:#fff;--text:#1a1a2e;--muted:#7c8290;--accent:#1b998b;--green:#22a55b}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'PT Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center}
.box{text-align:center;padding:40px 20px;max-width:400px}
.icon{font-size:48px;margin-bottom:12px}
h1{font-family:'PT Serif',serif;font-size:1.3rem;margin-bottom:8px}
p{font-size:.82rem;color:var(--muted);margin-bottom:16px;line-height:1.5}
a{display:inline-block;padding:12px 24px;border-radius:10px;background:var(--accent);color:#fff;font-size:.88rem;font-weight:700;text-decoration:none}
</style>
<meta name="yandex-verification" content="c3dfcc688122c8bf">
</head>
<body>
<div class="box">
<div class="icon" id="icon">⏳</div>
<h1 id="title">Проверяем оплату...</h1>
<p id="desc">Пожалуйста, подождите.</p>
<a href="me.php" id="btn" style="display:none">Перейти в кабинет</a>
</div>
<script nonce="<?=$nonce?>">
var params=new URLSearchParams(location.search);
var pid=params.get('payment_id');
var attempts=0;
function checkAgain(){
attempts++;
if(attempts>10){
document.getElementById('icon').textContent='⏳';
document.getElementById('title').textContent='Обработка платежа';
document.getElementById('desc').textContent='Платёж обрабатывается. Подписка активируется автоматически.';
document.getElementById('btn').style.display='inline-block';
return;
}
fetch('recovery.php?action=today').then(function(r){return r.json();}).then(function(d){
if(d.ok){location.href='me.php';}else{setTimeout(checkAgain,3000);}
}).catch(function(){setTimeout(checkAgain,3000);});
}
if(pid){checkAgain();}else{
document.getElementById('icon').textContent='ℹ️';
document.getElementById('title').textContent='Платёж не завершён';
document.getElementById('desc').textContent='Если вы хотели оплатить, попробуйте снова — выберите тариф и нажмите «Оформить подписку».';
document.getElementById('btn').style.display='inline-block';
}
</script>
</body>
</html>