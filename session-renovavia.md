# Сессия RenovaVia — 2026-06-29

## 🔐 Аудит безопасности (4 пункта)

### 1. TOTP fallback — Exception вместо plaintext
**Файлы:** `lib.php`, `monitoring-api.php`

- `decryptTotpSecret()`: возврат `string` вместо `?string`, все ошибки → `\RuntimeException`
- `monTotpDisable`: try-catch вокруг decrypt, при ошибке — сообщение с предложением recovery-кода
- **Дополнительно:** проверка backup-кода выполняется до попытки дешифровки (`strlen($code) >= 10`)

### 2. login_token_expires + атомарное потребление
**Файлы:** `lib.php`, `health.php`, `me.php`, `monitoring.php`

- `issueLoginToken(int $userId): string` — генерирует токен, сохраняет sha256-хеш + `DATE_ADD(NOW(), INTERVAL 5 MINUTE)`
- `consumeLoginToken(int $userId, string $rawToken): bool` — атомарный UPDATE с `WHERE id = ? AND login_token = ? AND login_token_expires > NOW()`, проверка `rowCount() > 0`
- Все 3 кабинета переписаны с `consumeLoginToken()` вместо неатомарного SELECT+UPDATE (устранена race condition)

### 3. Redis rate limit (graceful fallback)
**Файлы:** `lib.php`

- Все Redis-функции (`rateLimit`, `totpBackoffCheck/Fail/Clear`) обёрнуты в `catch (\Throwable $e)` → `return true` / `return`
- **Исправлен баг:** в `totpBackoffCheck()` `$r->close()` вызывался до `$r->ttl()` — запрос TTL шёл по мёртвому соединению, backoff никогда не блокировал

### 4. rvt GET → session + IP/UA привязка
**Файлы:** `auth.php`, `login.php`, `lib.php`, `health.php`, `me.php`, `monitoring.php`

- `rvt` удалён из URL, хранится в `$_SESSION['pending_rvt']`
- Добавлены `pending_rvt_uid`, `pending_rvt_ip`, `pending_rvt_ua`
- При потреблении проверяется совпадение IP и User-Agent
- Все 4 места в `auth.php` + `login.php` проставлены

### 5. CSP style-src — nonce-based
**Файлы:** `lib.php`, `monitoring.php`, `family.php`, `pay.php`, `pay-result.php`, `subject-request.php`, `auth.php`

- `cspHeader()` разделена на `style-src` (unsafe-inline fallback), `style-src-elem` (nonce), `style-src-attr` (unsafe-inline)
- Nonce добавлен на `<style>` во всех страницах

### 6. Backup codes — только хеши в сессии
**Файлы:** `monitoring-api.php`, `health.php`, `me.php`

- Убран `$_SESSION['totp_backup_codes_plain']` (plaintext backup-коды)
- Из `monTotpEnable()` убрана выдача backup_codes (показываются только в setup)
- JS `totpConfirm()` больше не вызывает `totpShowBackupModal()`

## 🧪 Аудит кода (исправления по результатам ревью)

### Проблема 9 — Дублирование cookie
**Файлы:** `lib.php`, `health.php`, `me.php`, `monitoring.php`, `auth.php`

- Добавлены комментарии к каждой паре `setcookie('rv_auth', '', ...)`:
  - Первый вызов — с `domain='.renovavia.ru'` (сброс cookie на всех поддоменах)
  - Второй вызов — без domain (сброс cookie, установленной на точный host без домена)

### Проблема 10 — Audit log на чтение
**Файлы:** `recovery.php`, `health.php`, `me.php`, `monitoring.php`

- Добавлены `auditLog('read', ...)` в:
  - `recovery.php`: `doUser()` (профиль), `doToday()` (здоровье/давление/самочувствие), `doHistory()` (история)
  - `health.php`: загрузка пользователя в кабинет Protect
  - `me.php`: загрузка пользователя в кабинет пациента
  - `monitoring.php`: загрузка в кабинет родственника
- Логи пишутся в `data_processing_log` с action='read', scope, userId, IP, UA

## 📧 n8n + DNS

### DNS-записи
| Запись | Значение | Статус |
|--------|----------|--------|
| SPF | `v=spf1 include:_spf.timeweb.ru ip4:92.255.104.183 ~all` | ✅ Обновлено |
| DKIM | `dkim._domainkey.renovavia.ru` → публичный ключ RSA | ✅ Уже было |
| DMARC | `v=DMARC1; p=quarantine; rua=mailto:dmarc@renovavia.ru; ruf=mailto:dmarc@renovavia.ru; fo=1` | ✅ Добавлен |

### n8n (45.132.50.161 / Docker на сервере)
- **SMTP настроен** (`localhost:25`, `noreply@renovavia.ru`)
- docker-compose.yml обновлён, контейнеры перезапущены
- Письма отправляются и доставляются

## 🧭 Кабинет Protect (health.php)

- Добавлены кнопки **«🏠 На главную»** (ссылка на `/index.html`) и **«🚪 Выйти»** (POST-форма с CSRF) в сайдбар
- CSS-стили `.cab-foot` для единообразного отображения

## 📄 Изменённые файлы

| Файл | Изменения |
|------|-----------|
| `lib.php` | `totpBackoffCheck/Fail/Clear`, `consumeLoginToken`, CSP nonce, cookie comments, Redis fallback |
| `monitoring-api.php` | `monTotpEnable/Disable` — exponential backoff, backup code fallback, убран `_codes_plain` |
| `auth.php` | pending_rvt IP/UA/uid (4 места), CSP nonce на inline `<style>` |
| `login.php` | pending_rvt IP/UA/uid |
| `health.php` | Атомарный consumeLoginToken + IP/UA привязка, кнопки на главную/выйти, auditLog |
| `me.php` | Атомарный consumeLoginToken + IP/UA привязка, auditLog |
| `monitoring.php` | Атомарный consumeLoginToken + IP/UA привязка, auditLog |
| `recovery.php` | auditLog в doUser/doToday/doHistory |
| `family.php` | CSP nonce на `<style>` |
| `pay.php` | CSP nonce на `<style>` |
| `pay-result.php` | CSP nonce на `<style>` |
| `subject-request.php` | CSP nonce на `<style>` |
| `/opt/n8n/docker-compose.yml` | SMTP-конфигурация n8n |

## ❌ Что не доделано / на заметку

- [ ] **CSRF не проверяется** в POST-обработчиках `/health.php` (X-CSRF-Token в заголовках JS есть, но сервер игнорирует)
- [ ] **DKIM-подпись** на уровне MTA не настроена (DNS-запись есть, но нужна конфигурация OpenDKIM на сервере)
- [ ] **Ручная процедура emergency TOTP disable** через БД не документирована
- [ ] **Мониторинг Redis memory** при DDoS не настроен
- [ ] **Короткоживущий JWT** вместо session для rvt (рассмотреть в будущем)

## 🔜 Следующий шаг

Проверить работу кабинета Protect в браузере: навигацию по разделам, отображение данных, кнопки «На главную» и «Выйти».
