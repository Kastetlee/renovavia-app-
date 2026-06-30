<?php
require_once __DIR__ . '/lib.php';
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('Cache-Control: no-store, no-cache, must-revalidate, proxy-revalidate, max-age=0, s-maxage=0');
header('Pragma: no-cache');
header('X-Robots-Tag: noindex, nofollow');

rvSessionStart();

$nonce = cspNonce();
cspHeader(true);

if (!isset($_SESSION['uid']) || !$_SESSION['uid']) {
    header('Location: /auth.php?action=login-form');
    exit;
}

$user = startSession();
if (!$user) {
    header('Location: /auth.php?action=login-form');
    exit;
}

if ($user['role'] !== 'patient') {
    header('Location: /me.php');
    exit;
}

if ($user['route'] !== null) {
    header('Location: /me.php');
    exit;
}

$csrf = csrfToken();
$error = '';
$success = false;
$routeResult = null;
$routeInfo = [
    'A_light' => ['name' => 'А Лёгкое', 'icon' => '🪶', 'desc' => 'Минимальные последствия инсульта. Фокус на профилактике и поддержании здоровья.'],
    'B_motor' => ['name' => 'Б Двигательное', 'icon' => '🦵', 'desc' => 'Основной фокус — движение и координация. Программа подстроит миссии под восстановление подвижности.'],
    'C_speech' => ['name' => 'В Речевое', 'icon' => '🗣', 'desc' => 'Основной фокус — речь и коммуникация. Программа подстроит миссии под восстановление общения.'],
    'D_cognitive' => ['name' => 'Г Когнитивное', 'icon' => '🧠', 'desc' => 'Основной фокус — память и мышление. Программа подстроит миссии под восстановление когнитивных функций.'],
    'E_complex' => ['name' => 'Д Комплексное', 'icon' => '🔄', 'desc' => 'Несколько доменов затронуты. Программа подстроит миссии под все направления восстановления.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'Ошибка безопасности. Обновите страницу.';
    } else {
        $q1 = ($_POST['q1'] ?? '') === 'yes' ? 1 : 0;
        $q2 = ($_POST['q2'] ?? '') === 'yes' ? 1 : 0;
        $q3 = ($_POST['q3'] ?? '') === 'yes' ? 1 : 0;
        $q4 = ($_POST['q4'] ?? '') === 'yes' ? 1 : 0;
        $q5 = $_POST['q5'] ?? '';

        if (!in_array($q5, ['full', 'partial', 'hard'], true)) {
            $error = 'Ответьте на все вопросы.';
        } else {
            $domainCount = $q1 + $q2 + $q3;

            if ($q4) {
                $route = 'A_light';
            } elseif ($domainCount === 0) {
                $route = ($q5 === 'full') ? 'A_light' : 'B_motor';
            } elseif ($domainCount === 1) {
                if ($q1) $route = 'B_motor';
                elseif ($q2) $route = 'C_speech';
                else $route = 'D_cognitive';
            } else {
                $route = 'E_complex';
            }

            $level = 1;
            if ($q5 === 'full') $level = 2;

            $stmt = db()->prepare('UPDATE users SET route = ?, current_level = ?, day_number = 1, streak_days = 0 WHERE id = ?');
            $stmt->execute([$route, $level, $user['id']]);

            $predefinedLifeMap = [
                'A_light' => ['Прогулки', 'Дача', 'Хобби', 'Работа', 'Путешествия'],
                'B_motor' => ['Прогулки 30 мин', 'Дача', 'Вождение', 'Рыбалка', 'Танцы'],
                'C_speech' => ['Разговор с близкими', 'Телефон', 'Чтение вслух', 'Работа'],
                'D_cognitive' => ['Чтение', 'Планирование дня', 'Работа', 'Вождение'],
                'E_complex' => ['Прогулки', 'Разговор с близкими', 'Чтение', 'Работа', 'Хобби'],
            ];

            if (isset($predefinedLifeMap[$route])) {
                $insLife = db()->prepare('INSERT INTO life_map (user_id, item_text, is_predefined, route, sort_order) VALUES (?, ?, 1, ?, ?)');
                $sort = 0;
                foreach ($predefinedLifeMap[$route] as $item) {
                    $insLife->execute([$user['id'], $item, $route, $sort++]);
                }
            }

            $missionsByRoute = [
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

            $today = date('Y-m-d');
            if (isset($missionsByRoute[$route])) {
                $insMission = db()->prepare('INSERT INTO daily_missions (user_id, date, mission_type, title, why_text) VALUES (?, ?, ?, ?, ?)');
                foreach ($missionsByRoute[$route] as $m) {
                    $insMission->execute([$user['id'], $today, $m[0], $m[1], $m[2]]);
                }
            }

            $insWhy = db()->prepare('INSERT IGNORE INTO mission_whys (mission_type, why_text, route, level_min) VALUES (?, ?, ?, ?)');
            foreach ($missionsByRoute[$route] as $m) {
                $insWhy->execute([$m[0], $m[2], $route, 1]);
            }

            $insStory = db()->prepare('INSERT INTO my_story (user_id, entry_type, title, icon, day_number) VALUES (?, ?, ?, ?, ?)');
            $levelName = $level === 2 ? '2 Стабильность' : '1 Первые шаги';
            $insStory->execute([$user['id'], 'auto_level', 'Начало пути · Уровень ' . $levelName . ' · Маршрут ' . $routeInfo[$route]['name'], '🌱', 1]);

            $insWeek = db()->prepare('INSERT INTO weekly_plans (user_id, week_number, week_start, target_walks, target_pressure, target_exercises, target_diary) VALUES (?, 1, ?, ?, ?, ?, ?)');
            $weekStart = date('Y-m-d', strtotime('monday this week'));
            $insWeek->execute([$user['id'], $weekStart, 5, 7, 3, 7]);

            $routeResult = $route;
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Определение маршрута — RenovaVia</title>
<link rel="icon" type="image/svg+xml" href="favicon.svg" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
<style nonce="<?=$nonce?>">
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'PT Sans',sans-serif;background:#f7f5f2;color:#1a1a2e;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:20px}
.rd-wrap{max-width:640px;width:100%}
.rd-logo{font-size:1.2rem;font-weight:800;color:#1b998b;margin-bottom:24px;text-align:center}
.rd-logo span{color:#c8a84e}
.rd-card{background:#fff;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.06);padding:32px 28px;border:1px solid #e8e6e1}
.rd-title{font-family:'PT Serif',serif;font-size:1.4rem;font-weight:700;color:#1a1a2e;margin-bottom:6px}
.rd-sub{font-size:.85rem;color:#7c8290;margin-bottom:24px;line-height:1.5}
.rd-q{margin-bottom:20px}
.rd-q-num{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:8px;background:#1b998b;color:#fff;font-size:.72rem;font-weight:700;margin-right:8px}
.rd-q-text{font-size:.92rem;font-weight:700;color:#1a1a2e;margin-bottom:10px;line-height:1.4}
.rd-opts{display:flex;gap:8px;flex-wrap:wrap}
.rd-opt{flex:1;min-width:120px;padding:12px 16px;border-radius:10px;border:2px solid #e8e6e1;background:#fff;font-size:.82rem;font-weight:600;color:#1a1a2e;cursor:pointer;text-align:center;transition:all .15s}
.rd-opt:hover{border-color:#1b998b;background:rgba(27,153,139,.03)}
.rd-opt.sel{border-color:#1b998b;background:rgba(27,153,139,.06);color:#1b998b}
.rd-opt input{display:none}
.rd-q5-opts{display:flex;gap:8px;flex-wrap:wrap}
.rd-q5-opt{flex:1;min-width:140px;padding:14px 16px;border-radius:12px;border:2px solid #e8e6e1;background:#fff;cursor:pointer;text-align:center;transition:all .15s}
.rd-q5-opt:hover{border-color:#1b998b}
.rd-q5-opt.sel{border-color:#1b998b;background:rgba(27,153,139,.06)}
.rd-q5-opt input{display:none}
.rd-q5-title{font-size:.82rem;font-weight:700;color:#1a1a2e;margin-bottom:2px}
.rd-q5-desc{font-size:.68rem;color:#7c8290}
.rd-error{padding:10px 14px;border-radius:8px;background:rgba(217,68,102,.06);border:1px solid rgba(217,68,102,.12);color:#d94466;font-size:.82rem;margin-bottom:16px}
.rd-btn{width:100%;padding:14px;border-radius:12px;background:#1b998b;color:#fff;font-size:.95rem;font-weight:700;border:none;cursor:pointer;margin-top:8px;transition:all .15s}
.rd-btn:hover{background:#168a7e}
.rd-btn:disabled{background:#a8a8b8;cursor:not-allowed}
.rd-disclaimer{font-size:.68rem;color:#7c8290;text-align:center;margin-top:16px;line-height:1.4;font-style:italic}

.rd-result{text-align:center}
.rd-result-icon{font-size:64px;margin-bottom:12px}
.rd-result-route{font-family:'PT Serif',serif;font-size:1.6rem;font-weight:700;color:#1b998b;margin-bottom:4px}
.rd-result-name{font-size:1rem;font-weight:700;color:#1a1a2e;margin-bottom:12px}
.rd-result-desc{font-size:.85rem;color:#7c8290;line-height:1.5;margin-bottom:16px}
.rd-result-level{display:inline-block;padding:8px 16px;border-radius:8px;background:rgba(27,153,139,.06);border:1px solid rgba(27,153,139,.12);font-size:.82rem;font-weight:700;color:#1b998b;margin-bottom:20px}
.rd-result-note{font-size:.72rem;color:#7c8290;margin-bottom:20px;font-style:italic}
.rd-result-btn{display:inline-block;padding:14px 40px;border-radius:12px;background:#1b998b;color:#fff;font-size:.95rem;font-weight:700;text-decoration:none;transition:all .15s}
.rd-result-btn:hover{background:#168a7e}

.rd-progress{display:flex;align-items:center;justify-content:center;gap:6px;margin-bottom:20px}
.rd-dot{width:8px;height:8px;border-radius:50%;background:#e8e6e1}
.rd-dot.done{background:#1b998b}
.rd-dot.now{background:#2ED3A5;width:10px;height:10px}
</style>
<meta name="yandex-verification" content="c3dfcc688122c8bf">
</head>
<body>
<div class="rd-wrap">
<div class="rd-logo">🌿 Renova<span>Via</span></div>

<?php if ($success && $routeResult): ?>
<div class="rd-progress">
<div class="rd-dot done"></div>
<div class="rd-dot now"></div>
<div class="rd-dot"></div>
</div>
<div class="rd-card rd-result">
<div class="rd-result-icon"><?=$routeInfo[$routeResult]['icon']?></div>
<div class="rd-result-name">Ваш маршрут определён</div>
<div class="rd-result-route">Маршрут <?=$routeInfo[$routeResult]['name']?></div>
<div class="rd-result-desc"><?=$routeInfo[$routeResult]['desc']?></div>
<div class="rd-result-level">
<?php
$levelVal = $success ? ($q5 === 'full' ? 2 : 1) : 1;
$levelName = $levelVal === 1 ? '1 · Первые шаги 🌱' : '2 · Стабильность 🌿';
?>
Начальный уровень: <?=$levelName?>
</div>
<div class="rd-result-note">Уровень открывается, когда вы готовы. Не понижается никогда.<br>Маршрут можно изменить в Настройках.</div>
<a href="/me.php" class="rd-result-btn">Начать мой путь →</a>
</div>

<?php else: ?>

<div class="rd-progress">
<div class="rd-dot now"></div>
<div class="rd-dot"></div>
<div class="rd-dot"></div>
</div>

<div class="rd-card">
<div class="rd-title">Определение маршрута</div>
<div class="rd-sub">Ответьте на 5 вопросов — мы подберём программу восстановления под вашу ситуацию. Это займёт минуту.</div>

<?php if ($error): ?>
<div class="rd-error"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></div>
<?php endif; ?>

<form method="POST" id="routeForm" novalidate>
<input type="hidden" name="csrf" value="<?=$csrf?>">

<div class="rd-q">
<div class="rd-q-text"><span class="rd-q-num">1</span>После инсульта труднее двигаться?<br><small style="font-weight:400;color:#7c8290">Ходьба, рука, координация</small></div>
<div class="rd-opts">
<label class="rd-opt" data-q="q1"><input type="radio" name="q1" value="yes">Да</label>
<label class="rd-opt" data-q="q1"><input type="radio" name="q1" value="no">Нет</label>
</div>
</div>

<div class="rd-q">
<div class="rd-q-text"><span class="rd-q-num">2</span>После инсульта труднее говорить или понимать речь?</div>
<div class="rd-opts">
<label class="rd-opt" data-q="q2"><input type="radio" name="q2" value="yes">Да</label>
<label class="rd-opt" data-q="q2"><input type="radio" name="q2" value="no">Нет</label>
</div>
</div>

<div class="rd-q">
<div class="rd-q-text"><span class="rd-q-num">3</span>После инсульта труднее запоминать, сосредоточиться, планировать?</div>
<div class="rd-opts">
<label class="rd-opt" data-q="q3"><input type="radio" name="q3" value="yes">Да</label>
<label class="rd-opt" data-q="q3"><input type="radio" name="q3" value="no">Нет</label>
</div>
</div>

<div class="rd-q">
<div class="rd-q-text"><span class="rd-q-num">4</span>После инсульта жизнь изменилась незначительно?</div>
<div class="rd-opts">
<label class="rd-opt" data-q="q4"><input type="radio" name="q4" value="yes">Да</label>
<label class="rd-opt" data-q="q4"><input type="radio" name="q4" value="no">Нет</label>
</div>
</div>

<div class="rd-q">
<div class="rd-q-text"><span class="rd-q-num">5</span>Насколько вы самостоятельны в быту?</div>
<div class="rd-q5-opts">
<label class="rd-q5-opt" data-q="q5"><input type="radio" name="q5" value="full"><div class="rd-q5-title">Полностью</div><div class="rd-q5-desc">Сам обслуживаю себя</div></label>
<label class="rd-q5-opt" data-q="q5"><input type="radio" name="q5" value="partial"><div class="rd-q5-title">Частично</div><div class="rd-q5-desc">Нужна помощь в некоторых делах</div></label>
<label class="rd-q5-opt" data-q="q5"><input type="radio" name="q5" value="hard"><div class="rd-q5-title">С трудом</div><div class="rd-q5-desc">Постоянная помощь</div></label>
</div>
</div>

<button type="submit" class="rd-btn" id="routeSubmit" disabled>Определить мой маршрут</button>
</form>
</div>

<?php endif; ?>

<div class="rd-disclaimer">RenovaVia не заменяет консультацию врача и не оказывает медицинские услуги.<br>ООО «РеноваВиа» · ИНН 5029299978</div>
</div>

<script nonce="<?=$nonce?>">
document.querySelectorAll('.rd-opt, .rd-q5-opt').forEach(function(opt) {
    opt.addEventListener('click', function() {
        var q = this.getAttribute('data-q');
        this.parentNode.querySelectorAll('.rd-opt, .rd-q5-opt').forEach(function(s) {
            if (s.getAttribute('data-q') === q) s.classList.remove('sel');
        });
        this.classList.add('sel');
        this.querySelector('input').checked = true;
        checkForm();
    });
});

function checkForm() {
    var q1 = document.querySelector('input[name=q1]:checked');
    var q2 = document.querySelector('input[name=q2]:checked');
    var q3 = document.querySelector('input[name=q3]:checked');
    var q4 = document.querySelector('input[name=q4]:checked');
    var q5 = document.querySelector('input[name=q5]:checked');
    document.getElementById('routeSubmit').disabled = !(q1 && q2 && q3 && q4 && q5);
}
</script>
</body>
</html>