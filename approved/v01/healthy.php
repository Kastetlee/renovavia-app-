<?php
require_once __DIR__ . '/lib.php';
rvSessionStart();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
cspHeader(true);
$nonce = cspNonce();

$user = startSession();
if (!$user) { header('Location: /login.html'); exit; }
$isHealthy = ($user['role'] === 'healthy');
if (!$isHealthy) { header('Location: /me.php'); exit; }

$uid = (int)$user['id'];
$csrf = csrfToken();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action'])) {
    if (!verifyCsrf()) { echo '<html><body><script>alert("Ошибка безопасности");window.location.href="/healthy.php";</script></body></html>'; exit; }
    $action = $_GET['action'];
    if ($action === 'pressure' && isset($_POST['systolic'], $_POST['diastolic'])) {
        $sys = (int)$_POST['systolic'];
        $dia = (int)$_POST['diastolic'];
        $pulse = (int)($_POST['pulse'] ?? 0);
        if ($sys >= 70 && $sys <= 250 && $dia >= 40 && $dia <= 150) {
            db()->prepare('INSERT INTO pressure_log (user_id, systolic, diastolic, pulse) VALUES (?, ?, ?, ?)')->execute([$uid, $sys, $dia, $pulse]);
            $msg = 'Сохранено';
        } else { $msg = 'Некорректные значения'; }
    }
    if ($action === 'wellbeing' && isset($_POST['mood'], $_POST['energy'], $_POST['sleep_quality'])) {
        $mood = (int)$_POST['mood'];
        $energy = (int)$_POST['energy'];
        $sleep = (int)$_POST['sleep_quality'];
        if ($mood >= 1 && $mood <= 5 && $energy >= 1 && $energy <= 5 && $sleep >= 1 && $sleep <= 5) {
            db()->prepare('INSERT INTO wellbeing_log (user_id, mood, energy, sleep_quality) VALUES (?, ?, ?, ?)')->execute([$uid, $mood, $energy, $sleep]);
            $msg = 'Сохранено';
        } else { $msg = 'Некорректные значения'; }
    }
    $safeMsg = isset($msg) ? $msg : '';
    if ($safeMsg !== '') { $jsMsg = json_encode($safeMsg, JSON_UNESCAPED_UNICODE); echo '<html><body><script>alert(' . $jsMsg . ');window.location.href="/healthy.php";</script></body></html>'; exit; }
}

// Fetch today's data
$today = date('Y-m-d');
$prSt = db()->prepare('SELECT systolic, diastolic, pulse, measured_at FROM pressure_log WHERE user_id = ? AND DATE(measured_at) = ? ORDER BY measured_at DESC');
$prSt->execute([$uid, $today]);
$pressureToday = $prSt->fetchAll();

$wbSt = db()->prepare('SELECT mood, energy, sleep_quality, logged_at FROM wellbeing_log WHERE user_id = ? AND DATE(logged_at) = ? ORDER BY logged_at DESC');
$wbSt->execute([$uid, $today]);
$wellbeingToday = $wbSt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Кабинет здоровья — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<link rel="stylesheet" href="style.css?v=58">
</head>
<body style="background:#f7f5f2;color:#1a1a2e;font-family:'PT Sans',sans-serif;min-height:100vh;margin:0;padding:20px">
<div style="max-width:600px;margin:0 auto">
  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px">
    <div>
      <div style="font-family:'PT Serif',serif;font-size:1.2rem;font-weight:700;color:#1b998b">🌿 Renova<span style="color:#c8a84e">Via</span></div>
      <div style="font-size:.8rem;color:#7c8290">Кабинет здоровья · <?=htmlspecialchars($user['name'])?></div>
    </div>
    <div><a href="logout.html" style="font-size:.8rem;color:#1b998b">Выйти</a></div>
  </div>

  <div style="background:#fff;border-radius:16px;padding:24px;margin-bottom:16px;border:1px solid #e8e6e1">
    <div style="font-size:.9rem;font-weight:700;margin-bottom:16px">🩸 Давление</div>
    <?php if ($pressureToday): ?>
      <div style="margin-bottom:12px;font-size:.8rem;color:#7c8290">
        <?php foreach ($pressureToday as $p): ?>
          <div><?=htmlspecialchars($p['systolic'])?>/<?=htmlspecialchars($p['diastolic'])?> мм рт.ст. <?=$p['pulse']?'· пульс '.htmlspecialchars($p['pulse']):''?> · <?=date('H:i',strtotime($p['measured_at']))?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <form method="POST" action="/healthy.php?action=pressure" style="display:flex;gap:8px;flex-wrap:wrap">
      <input type="hidden" name="csrf" value="<?=$csrf?>">
      <input type="number" name="systolic" placeholder="Верхнее" min="70" max="250" required style="width:90px;padding:10px;border-radius:8px;border:1px solid #e8e6e1;font-size:.9rem">
      <input type="number" name="diastolic" placeholder="Нижнее" min="40" max="150" required style="width:90px;padding:10px;border-radius:8px;border:1px solid #e8e6e1;font-size:.9rem">
      <input type="number" name="pulse" placeholder="Пульс" min="30" max="250" style="width:80px;padding:10px;border-radius:8px;border:1px solid #e8e6e1;font-size:.9rem">
      <button type="submit" style="padding:10px 20px;border-radius:8px;background:#1b998b;color:#fff;border:none;font-size:.85rem;cursor:pointer">Сохранить</button>
    </form>
  </div>

  <div style="background:#fff;border-radius:16px;padding:24px;margin-bottom:16px;border:1px solid #e8e6e1">
    <div style="font-size:.9rem;font-weight:700;margin-bottom:16px">🙂 Самочувствие</div>
    <?php if ($wellbeingToday): ?>
      <div style="margin-bottom:12px;font-size:.8rem;color:#7c8290">
        <?php foreach ($wellbeingToday as $w): ?>
          <div>Настроение: <?=(int)$w['mood']?>/5 · Энергия: <?=(int)$w['energy']?>/5 · Сон: <?=(int)$w['sleep_quality']?>/5 · <?=date('H:i',strtotime($w['logged_at']))?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <form method="POST" action="/healthy.php?action=wellbeing">
      <input type="hidden" name="csrf" value="<?=$csrf?>">
      <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:12px">
        <label>Настроение <select name="mood" style="padding:8px;border-radius:8px;border:1px solid #e8e6e1"><?php for($i=1;$i<=5;$i++):?><option value="<?=$i?>"><?=$i?></option><?php endfor;?></select></label>
        <label>Энергия <select name="energy" style="padding:8px;border-radius:8px;border:1px solid #e8e6e1"><?php for($i=1;$i<=5;$i++):?><option value="<?=$i?>"><?=$i?></option><?php endfor;?></select></label>
        <label>Сон <select name="sleep_quality" style="padding:8px;border-radius:8px;border:1px solid #e8e6e1"><?php for($i=1;$i<=5;$i++):?><option value="<?=$i?>"><?=$i?></option><?php endfor;?></select></label>
      </div>
      <button type="submit" style="padding:10px 20px;border-radius:8px;background:#1b998b;color:#fff;border:none;font-size:.85rem;cursor:pointer">Сохранить</button>
    </form>
  </div>

  <div style="text-align:center;font-size:.75rem;color:#7c8290;margin-top:24px">
    RenovaVia не заменяет консультацию врача и не оказывает медицинские услуги
  </div>
</div>
</body>
</html>
