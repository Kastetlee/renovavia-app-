# RenovaVia — Файл состояния проекта
# Дата: 08.06.2026 (v12 — ребрендинг тарифов: RenovaVia Защита/Восстановление/Сопровождение, пилот Сопровождение, verify-otp session fix)
# Назначение: загрузить в новую сессию для продолжения работы без повторного изучения
# Откат: PROJECT-STATE-2026-06-08-BEFORE-TARIFF-REBRAND.md (v11)

## ПРАВИЛО #1: ДВА ДОМЕНА — ИДЕНТИЧНОСТЬ

**renovavia.ru и renovavia.com ДОЛЖНЫ БЫТЬ ИДЕНТИЧНЫ всегда.**
- При любом обновлении файлов — проверять ОБА домена
- Проверка: `ssh rv "curl -s -m 5 -o /dev/null -w '%{http_code}' https://renovavia.ru/"; echo; ssh rv "curl -s -m 5 -o /dev/null -w '%{http_code}' https://renovavia.com/"; echo`
- Проверка sub_filter: `ssh rv "curl -s -m 5 -H 'Accept-Encoding: identity' https://renovavia.com/ | grep -c 'renovavia.ru'"` → должно быть **0**
- Проверка security headers: `ssh rv "curl -s -m 5 -D - https://renovavia.com/ -o /dev/null 2>/dev/null | grep -iE 'content-security|x-frame|strict-transport|permissions|cross-origin'"` → все 6+ заголовков

### Механизм идентичности:
1. **Nginx sub_filter** в .com server block: `sub_filter 'renovavia.ru' 'renovavia.com'; sub_filter_once off;` — автоматически заменяет все `renovavia.ru` → `renovavia.com` в HTML, JSON, JS, CSS
2. **main.js rvSiteUrl** = `window.location.protocol + '//' + window.location.hostname` — динамические ссылки в чат-боте, рефералах
3. **auth.php URLs** = `$_SERVER['HTTP_HOST']` — verify/reset ссылки в email используют домен запроса
4. **pay.php return_url** = из Origin header — после оплаты возврат на тот же домен
5. **CORS** = Nginx map `$cors_origin` + PHP origin checks: оба домена разрешены
6. **Canonical/OG/JSON-LD** в HTML файлах хардкод `renovavia.ru` → sub_filter заменяет на .com

### DNS оба домена:
- renovavia.ru: NS Cloudflare (kara.ns.cloudflare.com, mitch.ns.cloudflare.com), A → 45.132.50.161
- renovavia.com: NS Timeweb (ns1.timeweb.ru, ns2.timeweb.ru, ns3.timeweb.org, ns4.timeweb.org), A → 45.132.50.161
- www.renovavia.com: A → 45.132.50.161
- AAAA записи: УДАЛЕНЫ (VDS без IPv6)
- api.renovavia.ru: A → 45.132.50.161 (общий для обоих доменов)

## ИНФРАСТРУКТУРА

### Продакшн: VPS 45.132.50.161
- **SSH**: `ssh rv` (ключ %USERPROFILE%\.ssh\renovavia-deploy-key, без пароля)
- **SSH alias**: Host rv → 45.132.50.161, root, ключ ~/.ssh/renovavia-deploy-key
- **Ключ бэкап**: F:\renovavia-deploy-key + .pub (на флешке)
- **Nginx 1.18**: /etc/nginx/sites-available/renovavia (nginx-full.conf uploaded 08.06)
  - 3 server block: renovavia.ru, renovavia.com, api.renovavia.ru
  - sub_filter на .com: `sub_filter 'renovavia.ru' 'renovavia.com'; sub_filter_once off; sub_filter_types application/json application/javascript text/css;`
  - CSP/HSTS/X-Frame-Options/Permissions-Policy/Cross-Origin-* в КАЖДОМ location блоке
  - Nginx map `$cors_origin` для динамического Access-Control-Allow-Origin
  - **ВАЖНО**: certbot перезаписывает конфиг! Всегда бэкапить перед certbot
- **PHP 8.1 FPM**: /run/php/php8.1-fpm.sock
- **MySQL 8.0**: cx905860_renovavia / cx905860_renovavia:[DB_PASS -- см. .env] @ localhost
- **SSL .ru**: Let's Encrypt (до 28.08.2026, автопродление certbot)
- **SSL .com**: Let's Encrypt (до 06.09.2026, получен 08.06.2026 certbot --nginx)
- **n8n**: https://n8n.renovavia.ru (порт 5678, проксируется Nginx)
- **Корень сайта**: /var/www/renovavia/
- **Nginx local**: C:\site\renovavia\nginx-full.conf — SOURCE OF TRUTH для конфига

### DNS: Cloudflare (.ru) + Timeweb (.com)
- renovavia.ru A → 45.132.50.161 (NS: Cloudflare)
- www.renovavia.ru A → 45.132.50.161
- n8n.renovavia.ru A → 45.132.50.161
- renovavia.com A → 45.132.50.161 (NS: Timeweb, обновлён 08.06 со старого 92.53.96.132)
- www.renovavia.com A → 45.132.50.161
- AAAA записи: УДАЛЕНЫ (VDS без IPv6)
- api.renovavia.ru A → 45.132.50.161

### TimeWeb (СТАРЫЙ, не используется для прода)
- FTP: cx905860_ftp / 8KJyMxnd @ vh464.timeweb.ru — файлы устарели, DNS не указывает сюда
- MySQL Timeweb: старая БД с тестовыми данными, не используется

### Деплой
- `scp file.html rv:/var/www/renovavia/file.html` — мгновенно, без кэша
- `ssh rv "команда"` — выполнение на сервере
- PHP обновление: `ssh rv "systemctl restart php8.1-fpm"` (OPcache)
- Nginx: `ssh rv "nginx -t && systemctl reload nginx"`
- **SCP может молча не перезаписать** — проверять `wc -l` или `grep` на сервере; при проблемах: `ssh rv "rm /path/file"` затем scp
- **PHP opcache кэширует** — всегда `systemctl restart php8.1-fpm`
- **PowerShell ломает кавычки в SSH** — использовать PHP-патчи (scp patch.php rv:/tmp/; ssh rv "php /tmp/patch.php")
- **Патч-скрипты могут обнулить файлы** — проверять wc -l после

## КОНТАКТЫ И ДОСТУПЫ
- n8n: https://n8n.renovavia.ru | login: info@renovavia.ru / Renova2026! (v2.22.4)
- n8n API key: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiJkYTc1MjA4OC00M2Y1LTRiNjctODYwNi0zOTZlNWIxOTI1ZGQiLCJpc3MiOiJuOG4iLCJhdWQiOiJwdWJsaWMtYXBpIiwianRpIjoiYzM1ZjdhMTAtOWFmOS00NWViLTkwYWItOGQ1ZWQ5YjA2ZDk4IiwiaWF0IjoxNzc5NTU5NzcwLCJleHAiOjE3ODIxMDA4MDB9.IVhQ5eIpKDDIfzfs6NcST6rNYW95sQTxnwudz_7V78k
- n8n Lead Router: fKpiBoWbVxXRq8fJ | Form Handler: ZSgcnHjlyYFy8Nrm
- VDS Mail API: http://45.132.50.161:8899/ (POST, key=[RV_SECRET_KEY -- см. .env]) — systemd сервис rv-mail-api
- Google Sheet лиды: 1Kf7Jdz2r1iNTz24QaZcSxGVXZk9EMW4xqbEu4RbDRAo
- Google Sheet аутрич B2B: 11Jh0-URLXJMTvGRpwMdJaQeDr05kq148lpn-5uOi3xk
- Turnstile: Site 0x4AAAAAADWKEBLadgvP_S8y | Secret — в .env TURNSTILE_SECRET (НЕ хардкод)
- Т-Банк PROD терминал: [TBANK_TERMINAL_KEY -- см. .env] / [TBANK_PASSWORD -- см. .env] — АКТИВИРОВАН, IP WL добавлены
- Т-Банк Merchant_id: 200000001751825, Terminal_id: 25893755, Sbp_merchant_id: MA0006366274
- ЮKassa: ShopID [YOOKASSA_SHOP_ID -- см. .env], Secret Key — в .env YOOKASSA_SECRET_KEY (НЕ хардкод)
- ЮKassa webhook: https://renovavia.ru/callback.php (4 события, ОБЯЗАТЕЛЬНА проверка HMAC-SHA256)
- ЮKassa vat_code: 6 (УСН, НДС не облагается)
- Т-Рассрочки Showcase: 7cced7b6 | Shop: 9b64c3ff — РАБОТАЕТ
- ООО «РеноваВиа» ИНН 5029299978 | ОГРН 1265000036905 | КПП 502901001 | ОКПО 88437213 | ЗАРЕГИСТРИРОВАНО 22.05.2026
- Генеральный директор: Емельянов Константин Александрович (ИНН 502991620859)
- ОКАТО 46446000000 | ОКТМО 46746000001 | ОКОГУ 4210014 | ОКФС 16 | ОКОПФ 12300
- ОКВЭД основной: 62.01 | дополнительные: 41.20, 43.21-43.39, 43.99, 62.02, 63.11, 86.90
- **ДОБАВИТЬ ОКВЭД (Р13014)**: 46.14, 46.46, 47.74, 47.91.2, 73.11
- Уставный капитал: 10 000₽ (Емельянов К.А. — 100%)
- УСН 15% (уведомление 26.2-1 подано при регистрации)
- Типовой устав №23
- РКН уведомление: ПОДАНО 30.05.2026 — код 100303442, ключ 30865047
- КЭП: ПОЛУЧЕНА 28.05 в ФНС
- р/с 40702810410002127836 в АО «ТБанк» БИК 044525974
- Юрадрес: 141021, Московская обл., г. Мытищи, ул. Благовещенская, д. 15, кв. 86
- VDS SMTP: только порт 25 (465/587 заблокированы исходящие)
- Контур-Экстерн: настроен, ООО на УСН 15%, тариф 01, травматизм 0.2%

## ЛОКАЛЬНЫЕ ФАЙЛЫ ПРОЕКТА
- Корень: C:\site\renovavia\
- Бэкапы: F:\renovavia-backup\ (exFAT) + C:\site\renovavia-backup-pre-format\
- SSH ключ: %USERPROFILE%\.ssh\renovavia-deploy-key (бэкап F:\renovavia-deploy-key)

## ТАРИФЫ (08.06.2026 — РЕБРЕНДИНГ)

| Код | Название | Цена | Подписка | Статус |
|---|---|---|---|---|
| ~~start~~ | ~~Старт~~ | ~~190₽~~ | — | **УДАЛЁН 01.06** |
| prevention | RenovaVia Защита | 290₽/мес (29000 kop) | Да | Активен |
| support | RenovaVia Восстановление (ФЛАГМАН) | 490₽/мес (49000 kop) | Да | Активен |
| support_family | RenovaVia Сопровождение | 990₽/мес (99000 kop) | Да | **ПИЛОТ** (заблокирован) |
| yearly | Годовая защита | 4900₽/год (490000 kop) | Да | Активен |
| gift | Подарочный сертификат | 2500₽ (250000 kop) | Нет | Активен |
| gift5000 | Сертификат Премиум | 5000₽ (500000 kop, tbank) | Нет | Активен |

Source of truth: pay.php $services array.
$upgradeOrder: prevention→0, support→1, support_family→2, yearly→3.

### Названия тарифов — логика продаж:
- **RenovaVia Защита** — Снижение риска инсульта (профилактика)
- **RenovaVia Восстановление** — Возвращение к активной жизни (ФЛАГМАН)
- **RenovaVia Сопровождение** — Полная поддержка пациента и семьи (ПИЛОТ, 990₽/мес, disabled)

### RenovaVia в названиях выделяется: `<span style="color:#1b998b;font-weight:700">RenovaVia</span>`

## ПОЛЬЗОВАТЕЛИ (01.06.2026)

| id | Имя | Email | ref_code | referred_by | Тариф | До |
|---|---|---|---|---|---|---|
| 1 | Константин Емельянов | emeljanovka1978lee@gmail.com | 55BDCF59 | — | RenovaVia Восстановление (support) | 01.07.2026 |
| 2 | Никита Горячковский | master.depmaster@gmail.com | 84D467E6 | — | RenovaVia Защита (prevention) | 30.06.2026 |
| 3 | Татьяна Ли | leemonamee@gmail.com | 7C1D5D37 | 55BDCF59 | RenovaVia Защита (prevention) | 30.06.2026 |

**01.06 миграция**: Никита и Татьяна переведены с start→prevention (бесплатно, ранний доступ).

## ДОСТУП К ФЛАГМАНу
- RenovaVia Восстановление (support) + Годовая (yearly) = полный доступ
- RenovaVia Сопровождение (support_family) = доступ после kinship_confirmed (ПИЛОТ — заблокирован)
- RenovaVia Защита (prevention) = заблокировано с предложением апгрейда

## БЕЙДЖИ ТАРИФОВ (account.html, 08.06.2026)
- 🛡️ RenovaVia Защита (teal #1b998b)
- 🧭 RenovaVia Восстановление (gold #e9c46a)
- 🤝 RenovaVia Сопровождение (teal #1b998b) — ПИЛОТ
- ⭐ Годовая защита (gold #e9c46a)

## ДОРОЖНАЯ КАРТА — 8 МЕТОДИЧЕК (roadmap.html, 1363 строки)

| # | Название | Секции | Чек-листы | Upload |
|---|----------|--------|-----------|--------|
| 8 | Флагман RenovaVia | 6 | month1, month3, month6, year1 | discharge |
| 1 | Жизнь после инсульта: первые 90 дней | 11 | safety, 90days, control | MRI, blood, lipid, coag |
| 2 | Как избежать повторный инсульт | 11 | smoking, risks | lipid, glucose |
| 3 | Руководство для родственников | 10 | depression, motivation, burnout | — |
| 4 | Питание после инсульта | 10 | dash | lipid |
| 5 | Восстановление движения | 7 | balance, exercises | — |
| 6 | Восстановление речи | 8 | aphasia_type, speech_ex | — |
| 7 | Психология восстановления | 8 | family_burnout | — |

Total: 71 секция, 18 чек-листов, 8 upload-зон

## localStorage Keys
- rv_roadmap_{N}_checks — чекбоксы (N=1..8)
- rv_roadmap_{N}_fields — текстовые поля
- rv_roadmap_{N}_uploads — загруженные файлы (base64, max 5MB)
- rv_diary_YYYY — дневник
- rv_vessel_checks — обследования сосудов
- rv_avatar — аватар аккаунта
- rv_daily_YYYY-MM-DD — суточный контроль
- rv_prevention_bp — давление/пульс трекер
- Cookie rv_consent — JSON {necessary,analytics,functional,date}, Secure/SameSite=Lax, 1 год

## DB Schema
- users: id, name, email, phone, password_hash, role, verified, badges(JSON), ref_code, referred_by, kinship_confirmed(TINYINT DEFAULT 0)
- payments: id, user_id, service, amount, payment_id, status, is_subscription, subscription_active, subscription_expires, metadata(JSON), created_at, updated_at

## СКРЫТЫЕ УСЛУГИ (пилот, заблокированы в pay.php)
- consultation: 2500₽, program30: 4900₽, program90: 12900₽, relative: 1500₽, consultation_v: 1000₽
- Все с pilot=>true, doctor=>true — возвращают 400 "пилотный проект"
- Разблокировать когда: клиники подключатся

## GATE-СИСТЕМА (регистрационный шлюз)

### 10 защищённых страниц (rv-protected-page):
services.html, rehab-centers.html, equipment.html, catalog.html, bonuses.html, adaptation.html, vessels-checklist.html, video-consult.html, diagnostics-mrt.html, diagnostics-kt.html

### Механизм:
1. `<body class="rv-protected-page">` на защищённых страницах
2. main.js вызывает `auth.php?action=me` при загрузке
3. Если 401 (гость) → overlay "Зарегистрируйтесь бесплатно" с кнопками
4. Навбар: `nav-protected` класс → `.rv-guest .nav-protected { display: none }`
5. Залогиненные: `rv-logged-in` класс → кнопка "Регистрация" → имя → account.html

### Врач-контент:
- `nav-doctors-link` класс → скрыт через CSS
- Включить: `document.documentElement.classList.add('rv-doctors-enabled')`

## АУДИТ БЕЗОПАСНОСТИ v7 + VPS (30.05.2026) — 19 ИСПРАВЛЕНИЙ

### КРИТИЧЕСКИЕ:
1. callback.php: webhook подпись ОБЯЗАТЕЛЬНА — HMAC-SHA256
2. callback.php: мёртвый Google Apps Script URL удалён
3. account.html: XSS через user.name — esc()
4. prereg_data/ защищена — 403
5. lib.php: DB credentials из .env
6. auth.php + send-prereg.php: Turnstile secret из .env
7. pay.php/callback.php: PII убран из логов (152-ФЗ)

### ВЫСОКИЕ:
8. 44 tmp-* файла удалены
9. pay.php: rate limiting (30/60с)
10. callback.php: двойной php://input исправлен
11. callback.php: refund.succeeded → payment_id
12. send-form.php: $safeFormType

### VPS-СПЕЦИФИЧНЫЕ:
13. Nginx: .env, lib.php → 403
14. Nginx: .log/.db/.sql/.bak/.md/.ps1 → 403
15. Nginx: .git/, prereg_data/, bot/ → 403
16. PHP hardening: open_basedir, expose_php=Off, display_errors=Off
17. Session cookies: Secure + HttpOnly + SameSite=Lax
18. Security headers на ВСЕХ location блоках
19. server_tokens off

### ДОПОЛНИТЕЛЬНО (31.05 + 01.06):
- Security audit 6/6: cookie таблица, rv_consent cookie, несовершеннолетние, security.txt, CSP/HSTS, отзыв согласия
- privacy.html: перенумерованные секции, consent revocation instruction
- main.js: consent через cookie (Secure/SameSite=Lax) вместо localStorage
- /.well-known/security.txt (RFC 9116, security@renovavia.ru)

## АУДИТ v9 — УБРАНЫ ВРАЧИ/КОНСУЛЬТАЦИИ/B2B (30.05.2026)
- pricing.html: убраны "Бесплатно", Консультация врача, B2B; "Связь с врачом" → "Доступ для родственника"
- catalog.html: убраны Консультация, B2B; цены обновлены
- bonuses.html: убраны секции для центров/врачей/сервисов
- index.html: клиники/врачи убраны с карты
- patients.html: убраны Консультация, B2B
- doctors.html: "Для клиник" → "Для специалистов"
- rehab-centers.html: затуманена + gate overlay
- account.html: убран consultation_v
- terms.html, register.html, volunteer.html, contacts.html, about.html, services.html, video-consult.html — обновлены

## МИКРО-ПОДСКАЗКИ РЕГИСТРАЦИИ (30.05.2026)
- Lock-бейджи "🔒 Бесплатно" (rv-guest)
- Тост при клике на защищённые ссылки
- Кнопка "Регистрация" с пульсацией
- CSS: .rv-lock-badge, .rv-toast, rv-pulse-reg
- JS: rvShowToast(), rvAddLockBadges(), rvProtectPaidLinks()

## СКРЫТЫЕ ЭЛЕМЕНТЫ roadmap.html
- #chat-widget, .autoscroll-indicator, .back-to-top, .shortcuts-overlay — display:none!important

## Яндекс.Метрика
- Счётчик: 109525571
- reachGoal: purchase, register

## .env СТРУКТУРА (/etc/renovavia/.env, 640 www-data:www-data)
```
TBANK_TERMINAL_KEY=[TBANK_TERMINAL_KEY -- см. .env]
TBANK_PASSWORD=[TBANK_PASSWORD -- см. .env]
TBANK_API_URL=https://securepay.tinkoff.ru/v2/
YOOKASSA_SHOP_ID=[YOOKASSA_SHOP_ID -- см. .env]
YOOKASSA_SECRET_KEY=[YOOKASSA_SECRET_KEY -- см. .env]
RV_SECRET_KEY=[RV_SECRET_KEY -- см. .env]
TURNSTILE_SECRET=[TURNSTILE_SECRET -- см. .env]
DB_HOST=localhost
DB_NAME=cx905860_renovavia
DB_USER=cx905860_renovavia
DB_PASS=[DB_PASS -- см. .env]
```

## КРИТИЧЕСКИЕ ТЕХ. ДЕТАЛИ
- ЮKassa API: POST api.yookassa.ru/v3/payments, Basic auth, Idempotence-Key header
- ЮKassa vat_code=6 для УСН (НЕ 0)
- Amount ЮKassa в рублях, Amount Т-Банк в копейках
- Т-Банк Token: Password в массив, ksort, implode values, sha256, unset Password
- Т-Банк PayType O: одностадийная
- Receipt: PaymentMethod=full_payment, PaymentObject=service (ФФД 1.2)
- callback.php: ОБЯЗАТЕЛЬНА проверка X-YOOKASSA-Signature
- callback.php: 4 ЮKassa события; payment.waiting_for_capture → auto-capture
- callback.php: refund.succeeded → payment_id (родительский)
- auth.php?action=me → subscription info (service, active, expires)
- pay.php: form-urlencoded ($_POST), JSON НЕ парсится
- PHP $_POST keys case-sensitive → getPost() helper
- auth.php: Turnstile ОБЯЗАТЕН при регистрации
- auth.php: PHP mail() с -f info@renovavia.ru, Mail API fallback
- auth.php: n8n webhook на /webhook/prereg
- VDS порты: 465/587 исходящие заблокированы
- CSP: frame-src openstreetmap, media-src 'self', wss://mc.yandex.ru, http://45.132.50.161:8899
- **sub_filter только на несжатых ответах** — gzip OK, Nginx обрабатывает sub_filter перед gzip
- **sub_filter_types** НЕ включает text/html (он default, дубликат вызовет warning MIME)
- **PHP add_header inheritance** — заголовки в location блоке ПОЛНОСТЬЮ заменяют (не добавляют к) server-level. CSP/HSTS/и т.д. ОБЯЗАТЕЛЬНО повторять в каждом location.
- **certbot --nginx перезаписывает Nginx конфиг** — всегда бэкапить перед certbot
- **renovavia.com NS = Timeweb** (не Cloudflare) — управляется отдельно от .ru

## КЭШ-БАСТЕР
- style.css: v46
- main.js: v48
- translations.js: v19

## ВАЖНЫЕ УРОКИ (не повторять!)
- **PowerShell Set-Content ломает UTF-8** → файлы с русским текстом превращаются в Windows-1251 с вопросиками. ИСПОЛЬЗОВАТЬ ТОЛЬКО: `[System.IO.File]::WriteAllText($path, $content, (New-Object System.Text.UTF8Encoding $false))`
- **Бэкап F: обновлять ПОСЛЕ каждого деплоя** — только текущие правильные файлы. Не откатывать к старым версиям.
- **nav-pricing, nav-login, nav-guest-only, nav-doctors-link, catalog.html, video-consult nav-protected** — обязательные элементы навбара на ВСЕХ публичных страницах. Проверять после любого массового обновления.

## ALIEXPRESS ПАРТНЁРКА (08.06.2026)
- Программа: AliExpress RU&CIS, CPA модель
- Базовая ссылка: https://ali.click/96utd13?gc=vv3q4oey1v6bcdc30861b6d1781017&erid=2bL9aMPo2e49hMef4pdzo6JkYp
- ERID: 2bL9aMPo2e49hMef4pdzo6JkYp
- Cookie жизни: 30 дней (каждый клик сбрасывает)
- SubId: обязателен для отслеживания конкретных товаров
- Часть дохода → фонд «Детям»

### Deeplink-и (конкретные товары):
| # | Товар | Цена | Deeplink | SubId |
|---|---|---|---|---|
| 1 | Ортез для рук UOSU | 3 309 ₽ | https://ali.click/4gu3e1o?gc=vv3q4oey1v6bcdc30861b6d1781017&erid=2bL9aMPo2e49hMef4pdzo6JkYp&i=1 | — |
| 2 | Ручной тренажёр для захвата 5–60 кг | 291 ₽ | https://ali.click/dqw3e13?gc=vv3q4oey1v6bcdc30861b6d1781017&erid=2bL9aMPo2e49hMef4pdzo6JkYp&i=1 | Hand+trainer |
| 3 | Электрический педальный тренажёр | 2 667 ₽ | https://ali.click/i9x3e1z?gc=vv3q4oey1v6bcdc30861b6d1781017&erid=2bL9aMPo2e49hMef4pdzo6JkYp&i=1 | pedal+exerciser |
| 4 | Массажный ролик для пальцев | 186 ₽ | https://ali.click/lqx3e1z?gc=vv3q4oey1v6bcdc30861b6d1781017&erid=2bL9aMPo2e49hMef4pdzo6JkYp&i=1 | finger+roller |
| 5 | Массажёр для ног 2-в-1 | 2 148 ₽ | https://ali.click/59z3e15?gc=vv3q4oey1v6bcdc30861b6d1781017&erid=2bL9aMPo2e49hMef4pdzo6JkYp&i=1 | Foot+massager |
| 6 | AACAR Фиксатор локтя | 126 ₽ | https://ali.click/zhz3e1a?gc=vv3q4oey1v6bcdc30861b6d1781017&erid=2bL9aMPo2e49hMef4pdzo6JkYp&i=1 | AACAR |
| 7–17 | Остальные (без deeplink) | от 400₽ | Базовая ссылка | — |

### Остальные карточки equipment.html (ждут deeplink-и):
7. Аппарат магнитотерапии (от 4 000₽)
8. Инфракрасный прогреватель (от 3 500₽)
9. Поручни для ванной (от 1 500₽)
10. Адаптированная посуда (от 500₽)
11. Нескользящий коврик (от 800₽)
12. Ручка-держатель для одежды (от 400₽)
13. Ходунки складные (от 4 000₽)
14. Трость с четырьмя опорами (от 1 500₽)
15. Ортез на голеностоп (от 3 000₽)
16. Тонометр автоматический (от 2 000₽)
17. Пульсоксиметр (от 1 000₽)
18. Фитнес-браслет (от 2 500₽)

### main.js изменения для AliExpress:
- rvAddLockBadges: исключены карточки с `.rv-pay-btn` или `a[href*="ali.click"]` — замочки «Бесплатно» не показываются на карточках с партнёрскими ссылками

### Дисклеймер:
- На каждой кнопке: «Реклама. ООО „РеноваВиа"»
- Плашка внизу страницы: партнёрская программа, ERID, часть дохода → фонд «Детям»

## ПРОГРЕСС 31.05.2026

### Bugfixes:
- roadmap.html: китайские символы → русский, localStorage quota try/catch, upload click propagation, .catch() на fetch, race condition, приоритет подписок, прогресс-бары по фазам, parseFloat >= 0
- diary.html: старые rv_roadmap_checks → rv_roadmap_1_checks, try/catch на setItem, контраст «Сосуды не болят»
- start.html: .catch() на fetch
- account.html: +consultation_v, +b2b в serviceNames, исправлено relative, try/catch на avatar, .catch() на logout

### Инфраструктура:
- F: reformatted FAT32 → exFAT (chkdsk починил 4 повреждённых цепочки)
- Полный бэкап на F:\renovavia-backup\

## ПРОГРЕСС 01.06.2026

### Тариф Старт 190₽ — УДАЛЁН
- Из pay.php: нет 'start' в $services
- Из account.html: нет 'start' в serviceNames, upgOrder, upgPrices
- Из pricing.html, catalog.html: убран ранее

### Миграция пользователей start→prevention
- id=2 Никита: start→prevention, amount=290, до 30.06
- id=3 Татьяна Ли: start→prevention, amount=290, до 30.06
- Бесплатно (ранний доступ), $0 → $290 в БД для корректного отображения

### Бейджи тарифов (account.html)
- tariffBadges map: prevention(🛡️ teal), support(🧭 gold), support_family(👨‍👩‍👦 orange), yearly(⭐ gold)
- Отображаются рядом с «Активная подписка» как цветной бейдж с иконкой

### Security audit 6/6 (из предыдущей сессии, подтверждено)
1. Таблица cookie в privacy.html (PHPSESSID, rv_auth, rv_consent, _ym_*)
2. localStorage→cookie rv_consent (Secure/SameSite=Lax/1 год)
3. Раздел про несовершеннолетних (запрет до 14 лет)
4. /.well-known/security.txt (RFC 9116)
5. CSP/HSTS/X-Frame-Options/Referrer-Policy/Permissions-Policy
6. Инструкция отзыва согласия (info@renovavia.ru, 30 дней)

### Р13014 форма (готова к подаче)
- Лист К: ОКВЭД 46.14, 46.46, 47.74, 47.91.2, 73.11
- Лист Н: заявитель Емельянов К.А.
- ОГРН: 1265000036905 (исправлен пробел)
- Подача: МФЦ Мытищи (бесплатно, без нотариуса, паспорт + решение учредителя)
- Решение учредителя №2: C:\site\renovavia\R13014_filled.txt

## АУДИТ v11 — КРОСС-ДОМЕННАЯ ИДЕНТИЧНОСТЬ .ru/.com (08.06.2026) — 20+ ИСПРАВЛЕНИЙ

### КРИТИЧЕСКИЕ:
1. **notify-telegram.php**: auth был отключен (`if(false)`) → включён, требуется Bearer token
2. **.htaccess**: www.renovavia.com → renovavia.com редирект; HTTPS редирект сохраняет домен
3. **Nginx sub_filter**: .com server block с `sub_filter 'renovavia.ru' 'renovavia.com'` заменяет все .ru→.com в HTML/JSON/JS/CSS
4. **nginx-full.conf**: полная переработка — 3 server block (.ru/.com/api), CSP во ВСЕХ location блоках, CORS map

### ВЫСОКИЕ:
5. **pay.php**: .com в origin regex; OPTIONS → 204 (был 405); return_url динамический из Origin
6. **auth.php**: все verify/reset/update URL используют `$_SERVER['HTTP_HOST']`; verify success → `/login.html`
7. **callback.php**: localhost вызов notify-telegram + Authorization header
8. **main.js**: XSS fix innerHTML→DOM API для role display; rvShowToast санитизирует ссылки + close btn; chatbot answers через `${rvSiteUrl}`; referral link динамический; rvDomain/rvSiteUrl переменные
9. **gate.php**: CORS + credentials + OPTIONS handling
10. **send-form.php**: убран дубликат $allowedOrigins; notify-telegram через localhost
11. **send-prereg.php**: убран X-Forwarded-For (spoofable) → REMOTE_ADDR только
12. **DNS renovavia.com**: A 92.53.96.132 (Timeweb) → 45.132.50.161 (VPS); AAAA удалены
13. **SSL renovavia.com**: Let's Encrypt cert получен (до 06.09.2026)

### СРЕДНИЕ:
14. **Nginx CORS map**: `$cors_origin` map для динамического Access-Control-Allow-Origin (.ru/.com/api.renovavia.ru)
15. **Nginx Cross-Origin headers**: Cross-Origin-Opener-Policy + Cross-Origin-Resource-Policy на .ru блоке
16. **CSS**: убран дубликат `.card.teal-border` rule

### НИЗКИЕ:
17. **Cache busters**: унифицированы main.js→v46, style.css→v46, translations.js→v19 во всех HTML
18. **/tmp/ cleanup**: удалено ~150 временных PHP патч-файлов с VPS

### ВЕРИФИКАЦИЯ (08.06):
- .ru → 200 на всех страницах ✅
- .com → 200 на всех страницах ✅
- Security headers идентичны (.ru == .com): CSP, HSTS, X-Frame-Options, Permissions-Policy, Cross-Origin-*, Referrer-Policy ✅
- sub_filter: 0 вхождений renovavia.ru на .com домене ✅
- canonical на .com: `https://renovavia.com/` ✅
- CORS preflight: auth/gate/pay/send-form → 204 + правильный Access-Control-Allow-Origin на обоих доменах ✅
- gate.php: 400 без токена (ожидаемо) ✅
- pay.php OPTIONS: 204 ✅

## АУДИТ v12b — ИСПРАВЛЕНИЯ UI/CODE (08.06.2026)

### catalog.html:
- Удалён тариф "Старт 190₽" полностью (карточка, JSON-LD, serviceNames)
- "🔒 Доказательная медицина" → "🔒 Подписки RenovaVia"

### main.js:
- Gate overlay: "Доказательная медицина" → "RenovaVia Восстановление" (teal highlight)
- Profile link fix: убран nav-guest-only класс при логине (CSS больше не скрывает кнопку)
- Cookie consent fix: убрано безусловное удаление rv_consent при загрузке (сохраняется 180 дней)
- Удалены inline Metrika из 80 HTML файлов (152-ФЗ)

### account.html:
- "Консьерж-сервис помощь восстановления" → "ФЛАГМАН RenovaVia"
- Features тарифов обновлены (9/13/20 пунктов)
- Yearly upgrade: исправлен расчёт (был Math.max(1,...) давал 1₽)

### pricing.html:
- Удалён тариф "Бесплатно / 0₽"
- Удалена "Консультация врача 1 000₽/15 мин"

### index.html:
- Цены ₽: заменены сломанные "?" на &#8381; (290₽/490₽)
- a11y-панель: "??" → ♿, 🔊, ⏩
- "28 центров" → "Партнёрская сеть развивается"
- Trust bar: + "Данные хранятся на серверах РФ · 152-ФЗ · HTTPS"
- FAQ SEO: 5 вопросов после инсульта

## АУДИТ v12 — РЕБРЕНДИНГ ТАРИФОВ + VERIFY-OTP FIX (08.06.2026) — 20+ ФАЙЛОВ

### auth.php verify-otp session fix:
1. **doVerifyOtp()** теперь создаёт PHP сессию после успешной OTP верификации:
   - `session_start(); $_SESSION['uid'] = (int)$user['id']; session_regenerate_id(true);`
   - Возвращает `['ok' => true, 'user' => ['id' => $user['id']]]` при найденном пользователе
   - Бэкап: auth.php.bak.0806 на VPS

### Ребрендинг тарифов (pay.php, main.js, translations.js, 17+ HTML):
2. **pay.php**: prevention→RenovaVia Защита, support→RenovaVia Восстановление, support_family→RenovaVia Сопровождение 990₽ + pilot=true
3. **main.js**: serviceNames, tariffBadges, upgDaily, upgPrices обновлены; 🤝 для Сопровождение; cache buster v47→v48
4. **translations.js**: 7 тарифных строк обновлены
5. **catalog.html**: полные списки фич (9/13/20), Флагман бейдж, Пилотный проект бейдж + disabled "Скоро"
6. **pricing.html**: полная переработка — 3 тарифа + консультация + годовая + B2B; Сопровождение пилот disabled
7. **account.html**: serviceNames/tariffBadges/tariffPlans/upgDaily/upgPrices; rvHL() функция для подсветки RenovaVia; Пилотный проект disabled для support_family
8. **17 доп. файлов**: subscription-agreement, prevention, reports, patients, terms, services, bonuses, customer-discovery, pilot-patient-algo, financial-model, action-plan, business-plan, content-guide, content-maker-plan, adaptation, index, letter-artem

### Подсветка RenovaVia в тарифных названиях:
- `<span style="color:#1b998b;font-weight:700">RenovaVia</span>` — во всех карточках, заголовках, бейджах, таблицах

### ПИЛОТНЫЙ Сопровождение (support_family):
- pay.php: `'pilot' => true` → 400 "Пилотный проект" при попытке оплаты
- catalog/pricing: бейдж "Пилотный проект", кнопка "Скоро" disabled
- account: upgrade кнопка disabled с "Пилотный проект"

### ВЕРИФИКАЦИЯ (08.06):
- .ru/.com: оба 200 на catalog, pricing ✅
- Идентичный контент на обоих доменах ✅
- Старые названия (Профилактика, Восстановление + Семья, 690₽): 0 в тарифных контекстах ✅
- Пилотный проект badge + disabled на Сопровождении ✅

## ЗАБЛОКИРОВАНО
- n8n API RvN8n2026ApiKey → 401; обход: notify-telegram.php
- Skolkovo docs + ~15 бизнес-доков содержат старые тарифы
- Яндекс Маркет: нужен ОКВЭД 47.91.2 в ЕГРЮЛ (через Р13014)
- Уставной капитал 10 000₽: оплатить на р/с до 03.06
- partnership@tbank.ru МЁРТВ — использовать partner cabinet + d.d.trofimov@tbank.ru
- Т-Банк инвестсчет: нужен статус квалифицированного инвестора
- Для родственников — суточный контроль — ждёт реализации

## ПЛАН НА СЛЕДУЮЩУЮ СЕССИЮ

### Приоритет 1 — Live-тестирование
1. Полный флоу логина: send-otp → verify-otp → сессия создана → redirect account.html
2. Регистрация на .com → проверить email содержит renovavia.com ссылку
3. Оплата prevention на .com → проверить return_url на .com
4. Gate check на .com → проверить CORS с .com origin

### Приоритет 2 — Сопровождение (пилот)
5. Заключить договора со специалистами для тарифа Сопровождение
6. Снять pilot=true когда будет готово
7. kinship_confirmed flow — подтверждение родства

### Приоритет 3 — Юридическое / Регистрация
8. **Подать Р13014** — МФЦ Мытищи (ОКВЭД 46.14, 46.46, 47.74, 47.91.2, 73.11)
9. После подтверждения ОКВЭД → обновить privacy.html

### Приоритет 4 — Контент / Продукт
10. **Заполнить методички контентом** — Константин заполняет методичку 8
11. **11 оставшихся AliExpress deeplink-ов** (магнитотерапия, инфракрасный, поручни и т.д.)
12. **Напоминания лекарств** — реализация

### Приоритет 5 — Маркетинг / Инфраструктура
13. **SPF DNS** — проверить/обновить на Cloudflare: v=spf1 ip4:45.132.50.161 ~all
14. **ЭДО с ЮKassa** — через Контур.Диадок (КЭП получен)
15. **Подать документы в Сколково** (после оплаты УК)

## РАНЕЕ ЗАВЕРШЁННОЕ (контекст)
- Email OTP auth, регистрация, логин
- Реферальная система (+14 дней за каждого)
- Early access program (badge + бесплатный Старт)
- Upgrade подписки с пропорциональной доплатой
- «Авторские методики» → «Доказательная медицина» (8+ files)
- start.html → redirect на prevention.html, diary.html — хабы тарифов
- kinship_confirmed column в users table
- Контраст: text ≥ 0.85, bg ≥ 0.8, font ≥ 15px
- Cloudflare bypass, DKIM/SPF/DMARC, Turnstile CAPTCHA
- PTR → renovavia.ru — Gmail принимает почту ✅
- РКН уведомление зарегистрировано ✅
- Контур-Экстерн настроен ✅
