# RenovaVia — Прогресс 2026-06-10 (аудит багов #8)

## Дата: 2026-06-10
## Тип: Аудит + багфикс

---

## Найдено и исправлено

### КРИТИЧЕСКИЕ

1. **account.html — logout отправляет GET вместо POST**
   - Было: `fetch('/auth.php?action=logout', { credentials: 'same-origin' })` — GET → 405
   - Стало: `fetch('/auth.php?action=logout', { method: 'POST', credentials: 'same-origin' })`
   - Кнопка «Выход» не работала вообще

2. **cancel-subscription.html — отправляет JSON, а send-form.php читает $_POST**
   - Было: `fetch('/send-form.php', { headers:{'Content-Type':'application/json'}, body:JSON.stringify({...}) })`
   - $_POST не парсит JSON — email и причина не доходили до сервера
   - Стало: `new FormData()` + `body: fd` — совместимо с $_POST

3. **callback.php — CURLOPT_SSL_VERIFYPEER = false**
   - Было: отключена верификация SSL → MITM на notify-telegram.php
   - Стало: `CURLOPT_SSL_VERIFYPEER => true`

### HIGH

4. **reset.html — вызывает `auth.php?action=reset-verify-code` — не существует**
   - Был 4-шаговый флоу: email → OTP-код → пароль → готово
   - auth.php не имеет action `reset-verify-code` — шаг 2 всегда падал
   - Упрощён до 3-шагового: email → «письмо отправлено» → пароль (по токену из email)
   - Теперь соответствует существующим API: `reset-request` + `reset-confirm`

5. **main.js — чужой CSS инъекция в catch-блоке send-form**
   - Было: `.catch(function() { var s=document.createElement('style'); s.textContent='.rv-protected-page...'; document.head.appendChild(s); return fetch(...) })`
   - Убрана инъекция CSS из обработчика ошибок формы

6. **main.js/style.css — версии несовместимы (v47/v48/v49)**
   - 57 HTML-файлов имели разные версии main.js (47 или 48)
   - Все приведены к main.js?v=49, style.css?v=50

7. **auth.php — redundant require_once lib.php в doSendOtp**
   - Убран дублирующий `require_once __DIR__ . '/lib.php'` (уже загружен в начале)

8. **doResetRequest — нет fallback mail API**
   - Было: только `mail()`, если падает — пользователь не получает письмо
   - Стало: fallback на curl mail API (как в doRegister и doSendOtp)

9. **doResetConfirm — нет password > 72 bytes check**
   - Было: только `mb_strlen($password) < 8`
   - Стало: добавлена проверка `mb_strlen($password) > 72` (bcrypt truncation)

### MEDIUM

10. **send-form.php — duplicate clientIp sanitization**
    - Было: `$clientIp = preg_replace(...)` × 2
    - Стало: одна строка

11. **send-form.php — duplicate origin variable**
    - Было: `$origin` установлен на строке 3, перезаписан на строке 9
    - Стало: убран дубликат

12. **notify-telegram.php — не обрабатывает payment-уведомления**
    - Было: только формат для регистраций
    - Стало: 3 режима: yookassa_callback (оплата), send_form (форма), default (регистрация)

13. **send-prereg.php GET /count — без авторизации**
    - Было: любой может узнать количество предзаписей
    - Стало: требует Bearer token (RV_NOTIFY_SECRET)

14. **auth.php — `parse_str(file_get_contents('php://input'))` дублирует чтение input**
    - Было: в doSendOtp, doVerifyOtp, doUpdate — php://input читается дважды
    - Стало: fallback на `$_POST` вместо повторного чтения

### КОМПЛАЕНС (152-ФЗ)

15. **78 HTML-файлов — inline Yandex.Metrika без consent**
    - Было: 78 файлов с `<script>ym(109525571,'init',...)</script>` в HTML
    - Metrika загружалась без согласия — нарушение 152-ФЗ
    - Стало: убрана inline-метрика, main.js загружает её с consent-проверкой

16. **reset.html — inline-метрика без consent**
    - Убрана отдельно (вошла в общую чистку)

### СХЕМА БД

17. **schema.sql — устарел**
    - Добавлены `badges`, `kinship_confirmed` в таблицу users
    - Добавлена таблица `otp_codes`
    - Добавлена таблица `diary`

### HTML

18. **pricing.html — `<a>` без `</a>`**
    - Было: `<a href="privacy.html">Политика конфиденциальности</li>`
    - Стало: `<a href="privacy.html">Политика конфиденциальности</a></li>`

---

## Файлы изменены

### PHP
- auth.php (5 изменений)
- callback.php (1 изменение)
- send-form.php (2 изменения)
- notify-telegram.php (1 изменение)
- send-prereg.php (1 изменение)

### HTML
- account.html (logout POST)
- cancel-subscription.html (FormData вместо JSON)
- reset.html (упрощён флоу, убрана inline-метрика)
- pricing.html (сломанный тег, версия JS/CSS)
- 57 файлов — обновлены main.js?v=49
- 60 файлов — обновлены style.css?v=50
- 78 файлов — убрана inline Yandex.Metrika

### SQL
- schema.sql — добавлены badges, kinship_confirmed, otp_codes, diary

---

## НЕ ИСПРАВЛЕНО (требует сервер/деплой)

1. **CSP connect-src: HTTP на 45.132.50.161:8899** — секрет RV_SECRET_KEY летит в plaintext по HTTP
   - Решение: настроить HTTPS на mail API (Docker контейнер на :8899) или loopback-only
   - .htaccess строка 5: `http://45.132.50.161:8899`

2. **DMARC: p=none → p=quarantine** — нужно обновить DNS-запись

3. **Ротация ключей** — n8n API 401, нужна диагностика

---

## Следующие шаги (из плана 2026-06-09)

### Приоритет 1 — Пилотные тесты
- [ ] Live test: регистрация → OTP → верификация → тариф → оплата
- [ ] Live test: логин → rehab centers → МРТ/КТ → промокод
- [ ] Полный тест дневника: ввод → sync → CSV экспорт

### Приоритет 2 — Деплой на прод
- [ ] Загрузить изменённые PHP файлы на 45.132.50.161
- [ ] Загрузить обновлённые HTML файлы
- [ ] Загрузить main.js, style.css
- [ ] Запустить secret-scanner.php
- [ ] `php -l` все PHP файлы
- [ ] `systemctl restart php8.1-fpm`

### Приоритет 3 — Бизнес
- [ ] Завершить ЮKassa подключение
- [ ] Подписать договор с МРТ-Эксперт (ждём Лину Авсюкову)
- [ ] Сколково: выписка ЕГРЮЛ + заявка на sk.ru
- [ ] Подписать лицензионный договор с хирургом
- [ ] Подписать ГПХ с неврологом

### Приоритет 4 — Безопасность
- [ ] Mail API: HTTPS или loopback-only (сейчас HTTP + секрет в plaintext)
- [ ] DMARC: p=none → p=quarantine
- [ ] Ротация ключей (n8n API, Turnstile, secrets)
