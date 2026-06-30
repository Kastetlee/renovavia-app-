<?php
require_once __DIR__ . '/lib.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');

$step = 'email';
$email = '';
$errorMsg = '';
$csrf = csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) { $errorMsg = 'Ошибка безопасности'; }
    else {
        $email = trim($_POST['email'] ?? '');
        $action = $_GET['action'] ?? '';

        if ($action === 'send-otp' && $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errorMsg = 'Некорректный email';
            } elseif (!rateLimit('otp', 5, 900)) {
                $errorMsg = 'Слишком частые запросы. Подождите 15 минут.';
            } else {
                $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $expires = date('Y-m-d H:i:s', time() + 900);
                $clientIp = preg_replace('/[^0-9a-f.:]/', '', $_SERVER['REMOTE_ADDR'] ?? '');
                db()->prepare('DELETE FROM otp_codes WHERE email = ? AND verified = 0')->execute([$email]);
                db()->prepare('INSERT INTO otp_codes (email, code, ip, expires) VALUES (?, ?, ?, ?)')->execute([$email, $code, $clientIp, $expires]);

                $subject = 'Код подтверждения — RenovaVia';
                $body = "Ваш код подтверждения: $code\n\nКод действителен 15 минут.\n\nRenovaVia\nhttps://renovavia.ru";
                $headers = "From: RenovaVia <info@renovavia.ru>\r\nReply-To: info@renovavia.ru\r\nContent-Type: text/plain; charset=utf-8";
                $sent = @mail($email, $subject, $body, $headers, '-f info@renovavia.ru');

                if (!$sent) {
                    $mailApiUrl = 'http://127.0.0.1:8899/';
                    $mailData = ['key' => env('RV_SECRET_KEY', ''), 'to' => $email, 'subject' => $subject, 'body' => $body, 'reply_to' => 'info@renovavia.ru'];
                    $ch = curl_init($mailApiUrl);
                    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($mailData), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5]);
                    $sent = curl_exec($ch) !== false;
                    curl_close($ch);
                }

                $_SESSION['otp_email'] = $email;
                $step = 'code';
            }
        } elseif ($action === 'verify-otp') {
            $code = preg_replace('/[^0-9]/', '', trim($_POST['code'] ?? ''));
            $email = $_SESSION['otp_email'] ?? trim($_POST['email'] ?? '');

            if (!$email || strlen($code) !== 6) {
                $errorMsg = 'Введите 6-значный код';
                $step = 'code';
            } else {
                $stmt = db()->prepare('SELECT id, code, attempts, verified, expires FROM otp_codes WHERE email = ? AND verified = 0 ORDER BY created_at DESC LIMIT 1');
                $stmt->execute([$email]);
                $row = $stmt->fetch();

                if (!$row) {
                    $errorMsg = 'Код не найден. Запросите новый.';
                    $step = 'code';
                } elseif ($row['attempts'] >= 5) {
                    $errorMsg = 'Слишком много попыток. Запросите новый код.';
                    $step = 'code';
                } elseif (strtotime($row['expires']) < time()) {
                    $errorMsg = 'Код истёк. Запросите новый.';
                    $step = 'email';
                } elseif (!hash_equals($row['code'], $code)) {
                    db()->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
                    $errorMsg = 'Неверный код';
                    $step = 'code';
                } else {
                    db()->prepare('UPDATE otp_codes SET verified = 1 WHERE id = ?')->execute([$row['id']]);

                    $userStmt = db()->prepare('SELECT id, name, email, role, verified, active FROM users WHERE email = ? AND active = 1 AND verified = 1');
                    $userStmt->execute([$email]);
                    $user = $userStmt->fetch();

                    if ($user) {
                        rvSessionStart();
                        $_SESSION['uid'] = (int)$user['id'];
                        session_regenerate_id(true);
                        // очищаем старые куки без domain, чтобы не было конфликта с новыми
                        setcookie('PHPSESSID', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
                        setcookie('rv_auth', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
                        setcookie('rv_csrf', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
                        $loginToken = bin2hex(random_bytes(32));
                        $loginHash = hash('sha256', $loginToken);
                        db()->prepare('UPDATE users SET login_token = ? WHERE id = ?')->execute([$loginHash, $user['id']]);
                        unset($_SESSION['otp_email']);
                        header('Location: /me.php?rvt=' . $loginToken);
                        exit;
                    } else {
                        $errorMsg = 'Пользователь не найден. Зарегистрируйтесь.';
                        $step = 'email';
                    }
                }
            }
        }
    }
} else {
    $getAction = $_GET['action'] ?? '';
    if ($getAction === 'sent') { $step = 'code'; $email = $_SESSION['otp_email'] ?? ''; }
    if (isset($_GET['error'])) { $errorMsg = trim($_GET['error']); }
}

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="https://renovavia.ru/login.html">
    <title>Вход — RenovaVia</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="favicon-32.png">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Serif:wght@400;700&display=swap">
    <link rel="stylesheet" href="style.css?v=58">
    <script src="translations.js?v=20" defer></script>
    <script src="main.js?v=58" defer></script>
</head>
<body class="rv-login-page">
<a class="skip-link" href="#main-content">Перейти к основному содержанию</a>

<nav class="navbar">
    <div class="container">
        <a class="logo" href="index.html">
            <img src="favicon.svg" alt="RenovaVia" class="logo-icon-img">
            RenovaVia
        </a>
        <ul class="nav-links" id="navLinks">
            <li><a href="patients.html">Пациентам</a></li>
            <li><a href="doctors.html" class="nav-doctors-link">Специалистам</a></li>
            <li><a href="rehab-centers.html">Центры</a></li>
            <li class="nav-more"><button class="nav-more-btn" aria-expanded="false">Ещё ▾</button>
                <ul class="nav-dropdown">
                    <li><a href="services.html">Услуги</a></li>
                    <li><a href="catalog.html">Каталог и цены</a></li>
                    <li><a href="equipment.html">Оборудование</a></li>
                    <li><a href="video-consult.html" class="nav-protected">Видеосвязь</a></li>
                    <li><a href="research.html">Исследования</a></li>
                    <li><a href="blog.html">Блог</a></li>
                    <li><a href="about.html">О проекте</a></li>
                    <li><a href="about.html#charity">Благотворительность</a></li>
                    <li><a href="volunteer.html">Волонтёр</a></li>
                    <li><a href="contacts.html">Контакты</a></li>
                </ul>
            </li>
            <li><a href="pricing.html" class="btn btn-outline nav-pricing" style="margin-right:4px;font-weight:600">Тарифы</a></li>
            <li><a href="login.html" class="btn btn-outline nav-login nav-guest-only" style="margin-right:4px">Войти</a></li>
            <li><a href="register.html" class="btn btn-primary nav-register nav-guest-only">Регистрация</a></li>
            <li class="nav-lang"><button class="theme-toggle" id="themeToggle" aria-label="Переключить тему" title="Светлая / тёмная тема"><span class="theme-icon-light">&#9788;</span><span class="theme-icon-dark">&#9790;</span></button><div class="lang-switch"><button class="lang-btn active" data-lang="ru">RU</button><button class="lang-btn" data-lang="en">EN</button></div></li>
        </ul>
        <div class="nav-burger" role="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="navLinks" tabindex="0">
            <span></span><span></span><span></span>
        </div>
    </div>
</nav>

<main id="main-content">
<header class="page-header">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Навигация по страницам"><ol><li><a href="index.html">Главная</a></li><li><span>Вход</span></li></ol></nav>
        <h1>Вход в систему</h1>
    </div>
</header>

<section class="section rv-login-section">
    <div class="container" style="max-width:440px">
        <div class="rv-login-card card-dark" style="padding:32px">

            <?php if ($errorMsg): ?>
            <div style="margin-bottom:12px;padding:10px 14px;border-radius:8px;font-size:0.95rem;color:#ff6b6b;background:rgba(255,107,107,0.1)"><?php echo h($errorMsg); ?></div>
            <?php endif; ?>

            <div id="loginMsg" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:8px;font-size:0.95rem"></div>

            <!-- Вход по телефону + пароль -->
            <form id="loginPhoneForm" class="no-auto-submit">
                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                <div class="form-group">
                    <label for="loginPhone" style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Номер телефона</label>
                    <input type="tel" id="loginPhone" name="phone" style="width:100%;padding:12px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1rem;box-sizing:border-box" placeholder="+7 (___) ___-__-__" autocomplete="tel" inputmode="tel" required>
                </div>
                <button type="button" id="loginSendSmsBtn" style="width:100%;padding:14px;border-radius:10px;background:var(--teal,#1b998b);color:#fff;border:none;font-size:1rem;cursor:pointer">Получить код</button>
            </form>

            <!-- SMS-код + пароль -->
            <form id="loginSmsForm" class="no-auto-submit" style="display:none">
                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                <input type="hidden" id="loginSmsPhone" value="">
                <p style="color:#5eead4;margin:0 0 16px;font-size:0.9rem">Код отправлен на <span id="loginSmsSentTo"></span></p>
                <div class="form-group">
                    <label for="loginSmsCode" style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Код из SMS</label>
                    <input type="text" id="loginSmsCode" name="code" style="width:100%;padding:14px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1.4rem;letter-spacing:6px;text-align:center;box-sizing:border-box" placeholder="123456" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword" style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Пароль</label>
                    <input type="password" id="loginPassword" name="password" style="width:100%;padding:12px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1rem;box-sizing:border-box" placeholder="Ваш пароль" autocomplete="current-password" required>
                </div>
                <button type="button" id="loginSmsVerifyBtn" style="width:100%;padding:14px;border-radius:10px;background:var(--teal,#1b998b);color:#fff;border:none;font-size:1rem;cursor:pointer">Войти</button>
                <p style="text-align:center;margin-top:8px"><a href="#" id="loginSmsBack" style="color:rgba(255,255,255,0.5);font-size:0.85rem">Назад</a></p>
            </form>

            <div class="login-divider" style="text-align:center;margin:16px 0;color:rgba(255,255,255,0.3);font-size:0.85rem">или</div>

            <?php if ($step === 'email' || $step === 'code'): ?>
            <?php if ($step === 'email'): ?>
            <form method="POST" action="/login.php?action=send-otp" class="no-auto-submit">
                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                <div class="form-group">
                    <label for="loginEmail" style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Электронная почта</label>
                    <input type="email" id="loginEmail" name="email" style="width:100%;padding:12px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1rem;box-sizing:border-box" placeholder="ivan@example.com" autocomplete="email" required>
                </div>
                <button type="submit" style="width:100%;padding:14px;border-radius:10px;background:transparent;color:var(--teal,#1b998b);border:1px solid var(--teal,#1b998b);font-size:0.95rem;cursor:pointer">Войти по email-коду</button>
            </form>
            <?php elseif ($step === 'code'): ?>
            <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:rgba(94,234,212,0.1);color:#5eead4;font-size:0.9rem">
                Код отправлен на <?php echo h($email); ?>
            </div>
            <form method="POST" action="/login.php?action=verify-otp" class="no-auto-submit">
                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                <input type="hidden" name="email" value="<?php echo h($email); ?>">
                <div class="form-group">
                    <label for="loginCode" style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Код подтверждения</label>
                    <input type="text" id="loginCode" name="code" style="width:100%;padding:14px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1.4rem;letter-spacing:6px;text-align:center;box-sizing:border-box" placeholder="123456" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus>
                </div>
                <button type="submit" style="width:100%;padding:14px;border-radius:10px;background:var(--teal,#1b998b);color:#fff;border:none;font-size:1rem;cursor:pointer">Войти</button>
            </form>
            <div style="margin-top:12px;text-align:center">
                <a href="login.html" style="color:var(--teal,#1b998b);font-size:0.85rem">← Изменить email</a>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <form method="POST" action="/login.php?action=send-otp" class="no-auto-submit">
                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                <div class="form-group">
                    <label for="loginEmail" style="color:#e0e1dd;font-size:0.9rem;display:block;margin-bottom:6px">Электронная почта</label>
                    <input type="email" id="loginEmail" name="email" style="width:100%;padding:12px 16px;border-radius:10px;border:1px solid rgba(255,255,255,0.22);background:rgba(255,255,255,0.1);color:#ffffff;font-size:1rem;box-sizing:border-box" placeholder="ivan@example.com" autocomplete="email" required>
                </div>
                <button type="submit" style="width:100%;padding:14px;border-radius:10px;background:transparent;color:var(--teal,#1b998b);border:1px solid var(--teal,#1b998b);font-size:0.95rem;cursor:pointer">Войти по email-коду</button>
            </form>
            <?php endif; ?>

            <div style="text-align:center;font-size:14px;color:rgba(255,255,255,0.7);margin-top:16px">
                <a href="reset.html" style="color:var(--teal,#1b998b)">Забыли пароль?</a>
                &nbsp;&middot;&nbsp;
                <a href="register.html" style="color:var(--teal,#1b998b)">Зарегистрироваться</a>
            </div>
        </div>
    </div>
</section>
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="logo" href="index.html">
                    <div class="logo-icon">RV</div>
                    RenovaVia
                </a>
                <p>Площадка для поиска услуг, центров реабилитации и методик врачей после инсульта. Безопасность и честность — наш приоритет.</p>
            </div>
            <div class="footer-col">
                <h4>Платформа</h4>
                <ul>
                    <li><a href="patients.html">Пациентам</a></li>
                    <li><a href="volunteer.html">Волонтёр</a></li>
                    <li><a href="doctors.html">Специалистам</a></li>
                    <li><a href="rehab-centers.html">Центры</a></li>
                    <li><a href="equipment.html">Оборудование</a></li>
                    <li><a href="services.html">Услуги</a></li>
                    <li><a href="blog.html">Блог</a></li>
                    <li><a href="research.html">Исследования</a></li>
                    <li><a href="about.html">О проекте</a></li>
                    <li><a href="about.html#charity">Благотворительность</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Ресурсы</h4>
                <ul>
                    <li><a href="research.html#who">Протоколы ВОЗ</a></li>
                    <li><a href="research.html#aha">Руководства AHA</a></li>
                    <li><a href="research.html#cochrane">Обзоры Cochrane</a></li>
                    <li><a href="patients.html#faq">Вопросы и ответы</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Контакты</h4>
                <ul>
                    <li><a href="contacts.html">Связаться с нами</a></li>
                    <li><a href="mailto:info@renovavia.ru">info@renovavia.ru</a></li>
                    <li><a href="tel:+79774793673">+7 (977) 479-36-73</a></li>
                    <li><a href="https://t.me/RenovaVia" target="_blank" rel="noopener">Telegram</a></li>
                    <li><a href="https://vk.com/renovavia" target="_blank" rel="noopener">ВКонтакте</a></li>
                    <li><a href="https://dzen.ru/renovavia" target="_blank" rel="noopener">Дзен</a></li>
                    <li><a href="privacy.html">Политика конфиденциальности</a></li>
                    <li><a href="terms.html">Условия использования</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; 2026 RenovaVia. Все права защищены.</span>
            <span>Проект не является медицинским изделием. Консультации с врачом обязательны.</span>
        </div>
    </div>
</footer>

</body>
</html>
