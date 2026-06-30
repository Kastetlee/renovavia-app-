# RenovaVia — Прогресс 2026-06-09 (аудит безопасности #7)

## Дата: 2026-06-09
## Тип: Аудит + деплой

---

## Найдено и исправлено

### КРИТИЧЕСКИЕ

1. **cancel-subscription.html — утечка секрета в HTML**
   - Было: `fetch('https://172.18.0.1:8899/?key=RvMail2026Api&to=privacy@renovavia.ru...')`
   - Секрет `RvMail2026Api` виден в исходном коде страницы всем посетителям
   - Стало: `fetch('/send-form.php', {method:'POST', body:JSON.stringify({...})})` — секрет на сервере
   - send-form.php: добавлен тип `cancel-subscription` в $allowedTypes

2. **8+ .md файлов — реальные секреты не очищены**
   - PROJECT-STATE-2026-05-27.md — 4 секрета
   - PROJECT-STATE-2026-05-28.md — 3 секрета
   - PROJECT-STATE-2026-05-29.md — 4 секрета
   - PROJECT-STATE-2026-05-30.md — 4 секрета
   - PROJECT-STATE-2026-06-01.md — 7 секретов
   - PROJECT-STATE-2026-06-08-BEFORE-TARIFF-REBRAND.md — 7 секретов
   - PROGRESS-2026-05-25.md — 2 секрета
   - PROGRESS-2026-05-26.md — 1 секрет
   - PROGRESS-2026-05-26-evening.md — 2 секрета
   - .opencode/skills/deploy-infra.md — 4 секрета
   - .opencode/skills/payment-security.md — 2 секрета
   - Заменены на placeholders: `[TBANK_PASSWORD -- см. .env]`, `[YOOKASSA_SECRET_KEY -- см. .env]`, `[RV_SECRET_KEY -- см. .env]`, `[TURNSTILE_SECRET -- см. .env]`, `[DB_PASS -- см. .env]`, `[TBANK_TERMINAL_KEY -- см. .env]`, `[YOOKASSA_SHOP_ID -- см. .env]`

3. **callback.php — db()->commit() отсутствовал**
   - Подписки молча откатывались при ошибке (beginTransaction без commit/rollback)
   - Добавлено: `db()->commit()` после INSERT + `db()->rollBack()` в catch

4. **.opencode/skills/ — секреты в навыках**
   - deploy-infra.md: DB_PASS, RV_SECRET_KEY (2x), TURNSTILE_SECRET
   - payment-security.md: YOOKASSA_SHOP_ID, TBANK_TERMINAL_KEY
   - Все заменены на placeholders

### HIGH

5. **auth.php — HTTP_HOST host header injection (3 места)**
   - Было: `'https://' . $_SERVER['HTTP_HOST'] . '/auth.php?action=verify&token='`
   - Стало: `'https://renovavia.ru/auth.php?action=verify&token='`
   - Строки 173, 322, 479

6. **OTP — hash_equals для защиты от timing attack**
   - Было: `$row['code'] !== $code`
   - Стало: `!hash_equals($row['code'], $code)`

7. **doLogout — не POST-only**
   - Было: принимал GET, DELETE, etc.
   - Стало: `if ($_SERVER['REQUEST_METHOD'] !== 'POST') → 405`

8. **diary-save — без rateLimit**
   - Добавлено: `rateLimit('diary', 30, 60)` — 30 сохранений в минуту

9. **verify-otp — без rateLimit**
   - Добавлено: `rateLimit('verify_otp', 10, 300)` — 10 попыток за 5 минут

10. **Password > 72 bytes — bcrypt молча обрезает**
    - Было: `mb_strlen($password) > 128`
    - Стало: `mb_strlen($password) > 72`

### MEDIUM

11. **25+ debug/test/patch PHP файлов — удалены**
    - mkotp.php, mkotp2.php, mkotp3.php
    - create-otp.php, create-otp3.php, create-otp4.php
    - test-otp.php, test-otp2.php
    - check-js.php, check-paid.php, check-quotes.php, check-sub.php, check-user.php
    - deep-check-js.php, extract-js.php, remove-debug.php
    - fix-quotes.php, fix-upgprices.php, patch-db.php, patch-verify-otp.php
    - security-patch-2026-06-01.php, sub-filter-fix.php
    - csp-insert.php, csp-location.php
    - nginx-csp-com.php, nginx-com-ssl.php, nginx-rebuild.php
    - nginx-cors-patch.php, nginx-com-patch.php, cross-origin-patch.php
    - debug-acct.php

12. **Удалены с прода:**
    - map-test.html, tmp-reg.html, account_broken.html
    - html-fix.zip, html-v47.zip

13. **secret-scanner.php — воссоздан**
    - Предыдущий исчез (не деплоен или удалён)
    - Новый: ищет только реальные значения секретов (читает из .env)
    - Не ложные срабатывания на placeholders

---

## Деплой на прод (45.132.50.161)

### Загруженные файлы
- auth.php
- callback.php
- cancel-subscription.html
- send-form.php
- secret-scanner.php
- PROJECT-STATE-2026-05-27.md
- PROJECT-STATE-2026-05-28.md
- PROJECT-STATE-2026-05-29.md
- PROJECT-STATE-2026-05-30.md
- PROJECT-STATE-2026-06-01.md
- PROJECT-STATE-2026-06-08-BEFORE-TARIFF-REBRAND.md
- PROGRESS-2026-05-25.md
- PROGRESS-2026-05-26.md
- PROGRESS-2026-05-26-evening.md

### Проверки на проде
- `php -l` все 8 PHP файлов: **0 ошибок**
- Secret scanner: **OK** — утечек нет
- `/auth.php?action=me` → **401** (без сессии — правильно)
- `/gate.php?action=check` → **200**
- `/auth.php?action=logout` GET → **405** (POST-only работает)
- `/auth.php?action=send-otp` → **200** `{"ok":true,"sent":true}`
- `/auth.php?action=verify-otp` → rateLimit пропускает, 404 на несуществующий код
- `systemctl restart php8.1-fpm` → **OK**

### Бекап
- `/root/renovavia-backup-post-audit-20260609.tar.gz` (23MB) — на VDS

---

## Статус планов из PROGRESS-2026-06-09

### Приоритет 1 — Пилотные тесты: НЕ НАЧАТ
- [ ] Купить RenovaVia умные часы по нашей ссылке → проверить офферт AliExpress
- [ ] Интегрировать часы с платформой
- [ ] Live test: регистрация → OTP → верификация → тариф → оплата
- [ ] Live test: логин → rehab centers → МРТ/КТ → промокод
- [ ] Полный тест дневника: ввод → sync → CSV экспорт

### Приоритет 2 — Ротация ключей: НЕ НАЧАТ (заблокирован n8n API 401)
- [ ] n8n: UI → Settings → API Keys → удалить старый → создать новый
- [ ] Обновить N8N_API_KEY в docker-compose
- [ ] n8n DB: сменить пароль
- [ ] Т-Банк: проверить ЛК на подозрительные операции
- [ ] Turnstile: ротация secret key

### Приоритет 3 — Сколково: НЕ НАЧАТ
- [ ] Получить свежую выписку ЕГРЮЛ
- [ ] Заполнить заявку на sk.ru
- [ ] Паспортные данные в письмо-поручение
- [ ] 6 HTML документов → PDF

### Приоритет 4 — Функционал: ЧАСТИЧНО
- [ ] DMARC: усилить p=none → p=quarantine
- [ ] Добавить больше карточек оборудования

---

## Доп. исправления (после основного деплоя)

14. **Скидка МРТ-Эксперт: 5% → 10%**
    - По итогам переговоров с МРТ-Эксперт выбили 10% скидку
    - На сайте было 5% — не обновили после договорённостей
    - Исправлено на проде: diagnostics-mrt.html, diagnostics-kt.html, rehab-centers.html — везде 10%
    - Промокод RENOVA = 10% во всех центрах МРТ-Эксперт

15. **Smoke test → bounce на info@renovavia.ru**
    - При проверке send-otp отправил на `test@test.ru` — фейковый домен
    - Timeweb отклонил: `550 Disabled` → bounce вернулся на info@renovavia.ru
    - Реальная почта работает: OTP на gmail.com доставляется (DKIM подписан, TLS, Gmail 250 OK)
    - Правило: **тесты отправки только на реальный адрес**

16. **Посты о партнёрстве МРТ-Эксперт**
    - Созданы 3 варианта: Telegram, ВКонтакте, Дзен
    - Файл: `content/post-mrtexpert-20260609.txt`
    - Ключевые точки: промокод RENOVA 10%, 7 городов, цены от 4000₽

---

## Новые файлы проекта
- `progress/` — папка истории прогресса (аналог git log, но для humanos)
- `progress/2026-06-09-audit-security.md` — этот файл
- `content/post-mrtexpert-20260609.txt` — посты о партнёрстве МРТ-Эксперт
