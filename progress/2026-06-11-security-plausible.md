# Прогресс 11.06.2026 — Безопасность + Plausible

## Выполнено

### 1. Security Headers (все домены)
- CSP: полный (11 директив) на .ru, минимальный на .com и api
- HSTS: max-age=31536000; includeSubDomains; preload
- X-Frame-Options: DENY
- X-Content-Type-Options: nosniff
- Referrer-Policy: strict-origin-when-cross-origin
- Permissions-Policy: camera=(), microphone=(), geolocation=()
- Cross-Origin-Opener-Policy: same-origin
- Cross-Origin-Resource-Policy: same-origin
- 6 PHP файлов: все 6 заголовков
- Nginx: заголовки на всех server blocks + .com HTTPS

### 2. Критические файлы — 403
- .git, .env, .claude, логи — заблокированы через .htaccess + nginx
- security-check.php на проде: 8/8 headers OK, 4/4 files blocked

### 3. Rate Limiting
- lib::rateLimit() на 5 PHP эндпоинтов:
  - auth.php: 30/мин
  - send-form.php: 2/30сек
  - send-prereg.php: 5/мин
  - pay.php: 10/мин
  - gate.php: 30/мин
  - consent-api.php: 10/мин

### 4. Двухуровневое согласие (152-ФЗ)
- consent.html: Часть I (ПДн, ст.6) + Часть II (медданные, ст.10)
- consent-api.php: grant/revoke/status + таблица consents в БД
- main.js: логирует при регистрации (personal+health) и cookie-баннере (analytics+functional)
- account.html: карточка «Согласия и данные» + кнопки отзыва медданных и удаления аккаунта

### 5. Яндекс.Метрика → Plausible
- Plausible CE v3.2.1 self-hosted на VDS
  - Docker: /opt/plausible/ (3 контейнера: app, postgres, clickhouse)
  - URL: https://stats.renovavia.ru
  - SSL: Let's Encrypt (до 09.09.2026)
  - Регистрация: закрыта
  - Логин: info@renovavia.ru / R3n0vaV1a2026Secure
  - Домен: renovavia.ru (скрипт pa-DZRgZKyLKGzjqL0jADLJj.js)
- main.js: loadAnalytics() → Plausible (6 KB vs 271 KB)
- Custom события: plausible('Register'), plausible('Click Phone'), plausible('Click Email')
- CSP: unsafe-inline убран из script-src, mc.yandex.ru убран
- CSP: добавлен stats.renovavia.ru + wss://stats.renovavia.ru
- Nginx: WebSocket proxy для Phoenix LiveView
- Cookieless — 152-ФЗ: согласия на аналитику не нужны

### 6. DNS CAA
- renovavia.ru: 0 issue "letsencrypt.org" + Cloudflare партнёры (на Cloudflare)
- renovavia.com: Timeweb не поддерживает CAA — пропущено

### 7. robots.txt
- 86 строк → 19 строк (убраны конкретные имена внутренних файлов)
- Паттерны: /*.log$, /*.md$, /*.sql$ и PHP эндпоинты

### 8. Nginx security (stats.renovavia.ru)
- WebSocket proxy (Upgrade/Connection)
- Все security headers
- SSL сертификат

## Остаточные риски

| Риск | Критичность | План |
|---|---|---|
| `unsafe-inline` в style-src CSP | Низкий | Nonce-based (трудоёмко) |
| DNSSEC не включён | Низкий | Cloudflare dashboard + DS record |
| DMARC p=none | Низкий | p=quarantine после тестов |
| Nginx conflicting server_name warnings | Косметический | Убрать дубли |
| Нет ежегодного пентеста | Средний | После первого revenue |

## Файлы изменены

### PHP
- auth.php — rateLimit, security headers
- send-form.php — rateLimit, lib.php require, security headers
- send-prereg.php — rateLimit, security headers
- pay.php — rateLimit, security headers
- gate.php — rateLimit, security headers
- consent-api.php — НОВЫЙ (grant/revoke/status)
- security-check.php — НОВЫЙ (аудит)
- lib.php — не изменён (rateLimit уже была)

### HTML/JS/CSS
- main.js v53 — Plausible, consent API, убрать Яндекс.Метрику
- account.html — карточка согласий + кнопки отзыва/удаления
- .htaccess — CSP обновлён (убран unsafe-inline script, mc.yandex, добавлен stats.renovavia.ru + wss)

### Nginx
- /etc/nginx/sites-enabled/renovavia — CSP обновлён, .com HTTPS headers
- /etc/nginx/sites-enabled/stats.renovavia.ru — НОВЫЙ (proxy + WS + SSL)

### Docker
- /opt/plausible/docker-compose.yml — НОВЫЙ (plausible + postgres + clickhouse)
- /opt/plausible/clickhouse-config.xml — НОВЫЙ (listen_host, logging)

### DNS
- stats.renovavia.ru A 45.132.50.161 (DNS only)
- renovavia.ru CAA 0 issue "letsencrypt.org" (на Cloudflare)

## Навыки обновлены
- .opencode/skills/security-audit.md — НОВЫЙ (проверки, инструменты, расписание, экстренный контакт)
