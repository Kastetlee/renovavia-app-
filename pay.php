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
if ($user['role'] === 'patient') {
    $defaultTariff = 'flagman';
} elseif ($user['role'] === 'clinic') {
    $defaultTariff = 'clinic_map';
} else {
    header('Location: /index.html');
    exit;
}
$uid = (int)$user['id'];
$csrf = csrfToken();
$nonce = cspNonce();
cspHeader($nonce);

$subStmt = db()->prepare('SELECT service, subscription_active, subscription_expires FROM payments WHERE user_id = ? AND subscription_active = 1 AND status = \'succeeded\' ORDER BY created_at DESC LIMIT 1');
$subStmt->execute([$uid]);
$sub = $subStmt->fetch();
$hasActive = $sub && $sub['subscription_active'] && strtotime($sub['subscription_expires']) > time();
$currentService = $sub['service'] ?? '';
$expires = $sub ? date('d.m.Y', strtotime($sub['subscription_expires'])) : '';

$tariffs = [
    'flagman' => [
        'name' => 'RenovaVia Восстановление',
        'price' => 490,
        'period' => 'мес',
        'desc' => 'Единый тариф «ФЛАГМАН»: полный процесс восстановления и ежедневный контроль в одной подписке',
        'features' => [
            'Ежедневный контроль давления и самочувствия',
            'Дневник здоровья и профилактика',
            'Полный маршрут восстановления из 5 уровней',
            'Карта жизни, личные цели и история',
            'Семейный кабинет и материалы',
            'Рекомендации по профилактике инсульта',
        ],
    ],
    'flagman_year' => [
        'name' => 'RenovaVia Восстановление — годовой',
        'price' => 4900,
        'period' => 'год',
        'desc' => 'Годовой доступ к «ФЛАГМАНУ». Экономия 980 ₽ по сравнению с помесячной оплатой.',
        'features' => [
            'Всё, что входит в помесячный тариф',
            'Экономия 980 ₽',
            'Один платёж на весь год',
            'Без прерывания доступа',
        ],
    ],
    'clinic_map' => [
        'name' => 'RenovaVia для клиник',
        'price' => 3000,
        'period' => 'единоразово',
        'desc' => 'Размещение вашей клиники на карте поиска RenovaVia и страница с информацией. Статистика и контроль пациентов — по отдельному договору в будущем.',
        'features' => [
            'Профиль клиники на карте поиска',
            'Контакты и специализации',
            'Видимость для пациентов и семей',
            'Статистика и контроль пациентов — по отдельному договору',
        ],
    ],
];

// Filter by role
if ($user['role'] === 'patient') {
    $tariffs = array_intersect_key($tariffs, ['flagman' => 1, 'flagman_year' => 1]);
} elseif ($user['role'] === 'clinic') {
    $tariffs = array_intersect_key($tariffs, ['clinic_map' => 1]);
} else {
    header('Location: /index.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Подписка — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<style nonce="<?=$nonce?>">
:root{--bg:#f7f5f2;--card:#ffffff;--text:#1a1a2e;--muted:#7c8290;--border:#e8e6e1;--accent:#1b998b;--gold:#c8a84e;--green:#22a55b}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'PT Sans',sans-serif;background:var(--bg);color:var(--text);min-height:100vh}
.container{max-width:700px;margin:0 auto;padding:0 16px}
nav{position:sticky;top:0;z-index:100;background:rgba(247,245,242,.96);backdrop-filter:blur(8px);border-bottom:1px solid var(--border);height:56px;display:flex;align-items:center;padding:0 16px}
nav .logo{font-size:1.1rem;font-weight:800;color:var(--accent)}
nav .logo span{color:var(--gold)}
nav .spacer{flex:1}
nav a{font-size:.78rem;color:var(--muted)}
.back{margin:20px 0 10px;font-size:.82rem}
h1{font-family:'PT Serif',serif;font-size:1.3rem;margin-bottom:6px}
.sub-info{font-size:.78rem;color:var(--muted);margin-bottom:16px}
.sub-active{display:inline-block;padding:4px 10px;border-radius:6px;background:rgba(34,165,91,.1);color:var(--green);font-size:.72rem;font-weight:700}
.tariff-card{padding:20px;border-radius:14px;background:var(--card);border:1px solid var(--border);margin-bottom:10px;cursor:pointer;transition:all .15s}
.tariff-card:hover{border-color:var(--accent)}
.tariff-card.selected{border-color:var(--accent);box-shadow:0 0 20px rgba(27,153,139,.08)}
.tariff-card.current{border-color:var(--green);opacity:.7;pointer-events:none}
.tc-name{font-size:.92rem;font-weight:700;margin-bottom:2px}
.tc-desc{font-size:.72rem;color:var(--muted);margin-bottom:8px}
.tc-price{font-size:1.4rem;font-weight:800;color:var(--accent)}
.tc-price span{font-size:.72rem;font-weight:400;color:var(--muted)}
.pay-btn{display:block;width:100%;padding:14px;border-radius:12px;background:var(--accent);color:#fff;font-size:.95rem;font-weight:700;border:none;cursor:pointer;margin-top:12px}
.pay-btn:hover{background:#168a7e}
.pay-btn:disabled{background:var(--muted);cursor:not-allowed}
.disclaimer{font-size:.62rem;color:var(--muted);font-style:italic;padding:8px 0;text-align:center;border-top:1px solid var(--border);margin-top:20px}
</style>
</head>
<body>
<nav>
<a href="me.php" class="logo">🌿 Renova<span>Via</span></a>
<div class="spacer"></div>
<a href="me.php">← Кабинет</a>
</nav>
<div class="container">
<div class="back"><a href="me.php">← Назад в кабинет</a></div>
<h1>Подписка</h1>
<?php if ($hasActive): ?>
<div class="sub-info">Ваша подписка: <span class="sub-active"><?=htmlspecialchars($tariffs[$currentService]['name'] ?? $currentService)?></span> до <?=htmlspecialchars($expires)?></div>
<?php else: ?>
<div class="sub-info">Активная подписка не найдена</div>
<?php endif; ?>

<?php foreach ($tariffs as $key => $t): ?>
<div class="tariff-card<?=$currentService === $key && $hasActive ? ' current' : ''?>" data-tariff="<?=htmlspecialchars($key)?>">
<div class="tc-name"><?=htmlspecialchars($t['name'])?></div>
<div class="tc-desc"><?=htmlspecialchars($t['desc'])?></div>
<div class="tc-price"><?=htmlspecialchars((string)$t['price'])?>₽ <span><?=htmlspecialchars($t['period'])?></span></div>
<?php if (!empty($t['features'])): ?>
<ul style="margin:8px 0 0;padding:0;list-style:none;font-size:.72rem;color:var(--muted)">
<?php foreach ($t['features'] as $f): ?>
<li style="padding:2px 0">✓ <?=htmlspecialchars($f)?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php if ($currentService === $key && $hasActive): ?><div style="font-size:.72rem;color:var(--green);margin-top:6px">✓ Текущая подписка</div><?php endif; ?>
<?php if ($key === 'accompaniment'): ?><div style="font-size:.68rem;color:var(--gold);margin-top:4px">Скоро</div><?php endif; ?>
</div>
<?php endforeach; ?>

<button class="pay-btn" id="payBtn" disabled>Оформить подписку</button>

<div class="disclaimer">RenovaVia не заменяет консультацию врача. Оплата через ЮKassa. Отмена в любой момент.</div>
</div>

<script nonce="<?=$nonce?>">
let selected='<?=$defaultTariff?>';
const CSRF='<?=$csrf?>';

document.querySelectorAll('.tariff-card').forEach(function(c){
if(c.dataset.tariff==='<?=$defaultTariff?>'){c.classList.add('selected');}
});

document.getElementById('payBtn').disabled=false;
document.getElementById('payBtn').addEventListener('click',function(){
this.disabled=true;
this.textContent='Создаём платёж...';
fetch('pay-api.php',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':CSRF},body:JSON.stringify({tariff:selected,csrf:CSRF})})
.then(function(r){return r.json();})
.then(function(d){
if(d.ok&&d.confirmation_url){location.href=d.confirmation_url;}
else{alert(d.error||'Ошибка создания платежа');document.getElementById('payBtn').disabled=false;document.getElementById('payBtn').textContent='Оформить подписку';}
})
.catch(function(){alert('Сетевая ошибка');document.getElementById('payBtn').disabled=false;document.getElementById('payBtn').textContent='Оформить подписку';});
});
</script>
</body>
</html>