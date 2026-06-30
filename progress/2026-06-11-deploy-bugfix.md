# Прогресс 11.06.2026 — Деплой 18 багфиксов на прод

## Деплой завершён

### PHP (7 файлов) — php -l OK
- auth.php — logout POST, redundant require, reset fallback mail, bcrypt >72 check, php://input дубль
- callback.php — CURLOPT_SSL_VERIFYPEER = true
- send-form.php — duplicate clientIp, duplicate origin
- send-prereg.php — /count требует Bearer token
- notify-telegram.php — 3 режима (yookassa_callback, send_form, default)
- consent-api.php — НОВЫЙ (grant/revoke/status)
- security-check.php — НОВЫЙ (аудит)

### HTML (100+ файлов)
- account.html — logout POST
- cancel-subscription.html — FormData вместо JSON
- reset.html — упрощён флоу (3 шага), убрана inline-метрика
- pricing.html — сломанный тег </a>
- 57 файлов — main.js?v=49 → ?v=53
- 58 файлов — style.css?v=50 → ?v=51
- 78 файлов — убрана inline Yandex.Metrika

### JS/CSS
- main.js v53 — Plausible, consent API, Яндекс убран
- style.css v51

### БД миграция
- Таблица `consents` создана (user_id, consent_type, granted, ip, user_agent, granted_at, revoked_at)
- Существующие таблицы: users, payments, sessions, otp_codes, diary, consents — все колонки на месте

### Верификация на проде
- php -l: 10/10 файлов — OK
- security-check.php: 10/10 проверок — OK
- main.js?v=53: 57 файлов, 0 старых версий
- style.css?v=51: 58 файлов, 0 старых версий
- Inline Яндекс.Метрика: 0 файлов
- Smoke test (index, account, reset, pricing): 200 OK
- PHP-FPM: перезапущен

### Деплой метод
1. SCP — PHP файлы (7 шт)
2. Zip → SCP → unzip — HTML/JS/CSS (массовый деплой)

### 18 багфиксов — сводка

| # | Критичность | Баг | Фикс |
|---|---|---|---|
| 1 | CRITICAL | account.html logout GET → 405 | POST |
| 2 | CRITICAL | cancel-subscription JSON → $_POST пустой | FormData |
| 3 | CRITICAL | callback.php SSL verify off | VERIFYPEER=true |
| 4 | HIGH | reset.html action не существует | Упрощён флоу |
| 5 | HIGH | main.js CSS инъекция в catch | Убрана |
| 6 | HIGH | Несовместимые версии JS/CSS | Унифицировано v53/v51 |
| 7 | HIGH | auth.php redundant require | Убран |
| 8 | HIGH | doResetRequest нет fallback mail | Добавлен curl |
| 9 | HIGH | doResetConfirm нет >72 check | Добавлен |
| 10 | MEDIUM | send-form.php duplicate clientIp | Убран |
| 11 | MEDIUM | send-form.php duplicate origin | Убран |
| 12 | MEDIUM | notify-telegram не обрабатывает payment | 3 режима |
| 13 | MEDIUM | send-prereg /count без авторизации | Bearer token |
| 14 | MEDIUM | auth.php php://input читается дважды | Fallback на $_POST |
| 15 | COMPLIANCE | 78 HTML — inline Метрика без consent | Убрана |
| 16 | COMPLIANCE | reset.html inline-метрика | Убрана |
| 17 | SCHEMA | schema.sql устарел | Обновлен |
| 18 | HTML | pricing.html сломанный тег | Исправлен |
