# RenovaVia — Файл состояния проекта
# Дата: 30.05.2026 (аудит v9 — убраны врачи/консультации/B2B до подписания договоров + микро-подсказки регистрации)
# Назначение: загрузить в новую сессию для продолжения работы без повторного изучения

## ИНФРАСТРУКТУРА (НОВАЯ!)

### Продакшн: VPS 45.132.50.161
- **SSH**: `ssh rv` (ключ %USERPROFILE%\.ssh\renovavia-deploy-key, без пароля)
- **SSH alias**: Host rv → 45.132.50.161, root, ключ ~/.ssh/renovavia-deploy-key
- **Ключ бэкап**: F:\renovavia-deploy-key + .pub (на флешке)
- **Nginx 1.18**: /etc/nginx/sites-available/renovavia (SSL + security headers + PHP-FPM)
- **PHP 8.1 FPM**: /run/php/php8.1-fpm.sock
- **MySQL 8.0**: cx905860_renovavia / cx905860_renovavia:[DB_PASS -- см. .env] @ localhost
- **SSL**: Let's Encrypt (до 28.08.2026, автопродление certbot)
- **n8n**: https://n8n.renovavia.ru (порт 5678, проксируется Nginx)
- **Корень сайта**: /var/www/renovavia/

### DNS: Cloudflare (DNS only, серое облако)
- renovavia.ru A → 45.132.50.161
- www.renovavia.ru A → 45.132.50.161
- n8n.renovavia.ru A → 45.132.50.161

### TimeWeb (СТАРЫЙ, не используется для прода)
- FTP: cx905860_ftp / 8KJyMxnd @ vh464.timeweb.ru — файлы устарели, DNS не указывает сюда
- MySQL Timeweb: старая БД с тестовыми данными, не используется

### Деплой
- `scp file.html rv:/var/www/renovavia/file.html` — мгновенно, без кэша
- `ssh rv "команда"` — выполнение на сервере
- PHP обновление: `ssh rv "systemctl restart php8.1-fpm"` (OPcache)
- Nginx: `ssh rv "nginx -t && systemctl reload nginx"`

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
- ООО «РеноваВиа» ИНН 5029299978 | ОГРН 1265000036905 | КПП 502901001 | ОКПО 88437213 | **ЗАРЕГИСТРИРОВАНО 22.05.2026**
- Генеральный директор: Емельянов Константин Александрович (ИНН 502991620859)
- ОКАТО 46446000000 | ОКТМО 46746000001 | ОКОГУ 4210014 | ОКФС 16 | ОКОПФ 12300
- ОКВЭД основной: 62.01 | дополнительный: 86.90
- Уставный капитал: 10 000₽ (Емельянов К.А. — 100%)
- УСН 15% (уведомление 26.2-1 подано при регистрации)
- Типовой устав №23
- РКН уведомление: **ПОДАНО 30.05.2026** (ожидает регистрации)
- КЭП: ПОЛУЧЕНА 28.05 в ФНС
- р/с 40702810410002127836 в АО «ТБанк» БИК 044525974
- Юрадрес: 141021, Московская обл., г. Мытищи, ул. Благовещенская, д. 15, кв. 86
- VDS SMTP: только порт 25 (465/587 заблокированы исходящие)
- Контур-Экстерн: настроен, ООО на УСН 15%, тариф 01, травматизм 0.2%
- КЭП: ПОЛУЧЕНА 28.05 в ФНС

## ЛОКАЛЬНЫЕ ФАЙЛЫ ПРОЕКТА
- Корень: C:\site\renovavia\
- Бэкап последний: F:\renovavia-backup\renovavia-2026-05-30_21-35\ (326 файлов)
- SSH ключ: %USERPROFILE%\.ssh\renovavia-deploy-key (бэкап F:\renovavia-deploy-key)

## АУДИТ БЕЗОПАСНОСТИ v7 + VPS (30.05.2026) — 19 ИСПРАВЛЕНИЙ

## АУДИТ v9 — УБРАНЫ ВРАЧИ/КОНСУЛЬТАЦИИ/B2B (30.05.2026)
Пока договоры не подписаны, убрано со всех публичных страниц:
- **pricing.html**: убраны "Бесплатно" блок, Консультация врача, B2B для клиник; "Авторские методики врачей" → "Авторские методики реабилитации"; "Связь с врачом" → "Доступ для родственника"
- **catalog.html**: убраны Консультация врача, B2B; цены обновлены (690₽, 4900₽)
- **bonuses.html**: убран `rv-protected-page`; убраны секции "Для центров", "Для врачей", "Для сервисов"; акции переписаны под пациентов
- **index.html**: партнёры-клиники/врачи убраны с карты; "Связь с врачом" убрана
- **patients.html**: убраны Консультация, B2B, онлайн-консультации из FAQ
- **doctors.html**: "Для клиник" → "Для специалистов"; убран блок про консультации/B2B
- **rehab-centers.html**: карта затуманена для гостей + gate overlay "Зарегистрируйтесь бесплатно"
- **account.html**: убран consultation_v из serviceNames
- **terms.html**: тарифы обновлены; "связь с врачом" → "координация с медицинскими специалистами"
- **register.html**: "B2B" → "размещение методик"/"кабинета партнёра"; "связь с врачом" → "координация со специалистами"
- **volunteer.html**: "Связь с врачом" → "Координация со специалистами" (6 мест)
- **contacts.html**: убраны клиники/врачи с карты; "Консультации по лечению" → "Лечение"
- **about.html**: "B2B-пилот" → "пилотный проект"
- **services.html**: "Консультация юриста" → "Справка юриста"
- **video-consult.html**: keywords обновлены

## МИКРО-ПОДСКАЗКИ РЕГИСТРАЦИИ (30.05.2026)
Для гостей на всех страницах:
- **Lock-бейджи** "🔒 Бесплатно" на карточках gold-border и ссылок на защищённые страницы (видны только rv-guest)
- **Тост** снизу экрана при клике на защищённые ссылки: "Зарегистрируйтесь бесплатно" + ссылки на register/login
- **Кнопка "Регистрация"** в навбаре: teal фон + пульсация для гостей
- **Защищённые ссылки** в контенте (video-consult, bonuses, diagnostics, vessels-checklist, adaptation): перехват клика + тост
- CSS: .rv-lock-badge, .rv-toast, rv-pulse-reg animation
- JS: rvShowToast(), rvAddLockBadges(), rvProtectPaidLinks()

### КРИТИЧЕСКИЕ (аудит v7):
1. **callback.php: webhook подпись ОБЯЗАТЕЛЬНА** — HMAC-SHA256 проверка X-YOOKASSA-Signature. Без подписи → 403
2. **callback.php: мёртвый Google Apps Script URL удалён** — PII утекала на мёртвый endpoint
3. **account.html: XSS через user.name** — esc() для всех пользовательских данных в innerHTML
4. **prereg_data/ защищена** — 403 в Nginx (и .htaccess)
5. **lib.php: DB credentials из .env** — env() вместо хардкода
6. **auth.php + send-prereg.php: Turnstile secret из .env** — env('TURNSTILE_SECRET')
7. **pay.php/callback.php: PII убран из логов** — email, name не пишутся в payment.log (152-ФЗ)

### ВЫСОКИЕ (аудит v7):
8. **44 tmp-* файла удалены** — мусор с email + ключами
9. **pay.php: rate limiting** — rateLimit('pay', 30) + Content-Length 8KB
10. **callback.php: двойной php://input исправлен** — один раз в $rawInput
11. **callback.php: refund.succeeded использует payment_id** — не refund id
12. **send-form.php: $safeFormType** — санитизированный тип формы

### VPS-СПЕЦИФИЧНЫЕ (переезд 30.05):
13. **Nginx: .env, lib.php → 403** — deny all для секретов
14. **Nginx: .log/.db/.sql/.bak/.md/.ps1 → 403** — все опасные расширения
15. **Nginx: .git/, prereg_data/, bot/ → 403** — скрытые директории
16. **PHP hardening**: open_basedir=/var/www/renovavia:/tmp, expose_php=Off, display_errors=Off
17. **Session cookies**: Secure + HttpOnly + SameSite=Lax (php.ini)
18. **Security headers на ВСЕХ location блоках**: HSTS preload, CSP, X-Frame-Options DENY, Permissions-Policy, X-Content-Type-Options nosniff
19. **server_tokens off** — Nginx не выдаёт версию

### ПРОВЕРКИ НА ПРОДЕ (30.05, все OK):
- .env → 403 | lib.php → 403 | payment.log → 403 | .git/ → 403
- callback.php без подписи → "Missing signature"
- pay.php rate limit → 429 после 6 запросов (5/60с sliding window)
- pay.php большой payload → 413 (Nginx client_max_body_size 8K)
- pay.php consultation → "пилотный проект" (doctor услуги заблокированы)
- auth.php?action=me → 401 для гостей
- Все security headers присутствуют (CSP, HSTS, X-Frame-Options, Permissions-Policy)
- channel.html / map-test.html / main22.js → 404 (удалены)

## НОВЫЕ ТАРИФЫ (30.05)

| Код | Название | Цена | Было | Подписка |
|---|---|---|---|---|
| start | Старт | 190₽/мес (19000 kop) | Новый | Да |
| prevention | Профилактика | 290₽/мес (29000 kop) | 1900₽ | Да |
| support | Восстановление | 490₽/мес (49000 kop) | 190₽ | Да |
| support_family | Восстановление + Семья | 690₽/мес (69000 kop) | 290₽ | Да |
| yearly | Годовая защита | 4900₽/год (490000 kop) | 1900₽ | Да |
| gift | Подарочный сертификат | 2500₽ (250000 kop) | — | Нет |
| gift5000 | Сертификат Премиум | 5000₽ (500000 kop, tbank) | — | Нет |

Старые коды support/support_family/yearly сохранены для обратной совместимости.
Безубыточность: 65 подписчиков при ARPU 490₽.

## Яндекс.Метрика (30.05)
- Счётчик: **109525571** (новый, принадлежит владельцу)
- Старый 109107197 заменён везде: 123 HTML + main.js
- Сниппет: ssr:true, webvisor:true, clickmap:true, ecommerce:dataLayer, accurateTrackBounce:true, trackLinks:true
- reachGoal в main.js: purchase, register

## СКРЫТЫЕ УСЛУГИ (пилот, заблокированы в pay.php)
- consultation: 2500₽, program30: 4900₽, program90: 12900₽, relative: 1500₽, consultation_v: 1000₽
- Все с `'pilot'=>true, 'doctor'=>true` — возвращают 400 "пилотный проект"
- Разблокировать когда: клиники подключатся

## GATE-СИСТЕМА (регистрационный шлюз)

### 10 защищённых страниц (rv-protected-page):
services.html, rehab-centers.html, equipment.html, catalog.html, bonuses.html, adaptation.html, vessels-checklist.html, video-consult.html, diagnostics-mrt.html, diagnostics-kt.html

### Механизм:
1. `<body class="rv-protected-page">` на защищённых страницах
2. main.js вызывает `auth.php?action=me` при загрузке
3. Если 401 (гость) → создаёт overlay div "Зарегистрируйтесь бесплатно" с кнопками
4. Навбар: `nav-protected` класс → `.rv-guest .nav-protected { display: none }`
5. Залогиненные: `rv-logged-in` класс → кнопка "Регистрация" меняется на имя пользователя → account.html

### Врач-контент:
- `nav-doctors-link` класс → скрыт через CSS
- Включить одной строкой: `document.documentElement.classList.add('rv-doctors-enabled')`

## ОБНОВЛЁННЫЕ СТРАНИЦЫ (30.05)
- reset.html — полный навбар + footer (был truncated)
- success.html — навбар + main.js + ссылка "Личный кабинет" вместо "На главную"
- fail.html — навбар + main.js + ссылка "Выбрать тариф" вместо "Повторить оплату"
- sitemap.xml — 7 новых страниц (video-consult, diagnostics-*, vessels-checklist, blog-vessels-*, blog-checkup-vessels)

## УДАЛЁННЫЕ ФАЙЛЫ (с VPS)
- channel.html, map-test.html, main22.js, tmp-reg.html, deploy-refresh.php, test-db.php

## .env СТРУКТУРА (на VPS /var/www/renovavia/.env)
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
- ЮKassa API: POST api.yookassa.ru/v3/payments, Basic auth, Idempotence-Key header, JSON body
- ЮKassa vat_code=6 для УСН (НЕ 0) — 0 вызывает API ошибку
- Amount ЮKassa в рублях (НЕ копейки), Amount Т-Банк в копейках
- Т-Банк Token: Password в массив как ключ 'Password', ksort, implode values, sha256, unset Password перед отправкой
- Т-Банк PayType O: одностадийная, обязательно
- Receipt: PaymentMethod=full_payment, PaymentObject=service (ФФД 1.2)
- callback.php: ОБЯЗАТЕЛЬНА проверка X-YOOKASSA-Signature (HMAC-SHA256) — без подписи 403
- callback.php: 4 ЮKassa события; payment.waiting_for_capture → auto-capture
- callback.php: refund.succeeded использует payment_id (родительский платёж)
- auth.php?action=me — возвращает subscription info (service, active, expires) для JS gate
- pay.php: form-urlencoded работает ($_POST), JSON Content-Type: application/json НЕ парсится в $_POST
- PHP $_POST keys case-sensitive → getPost() helper
- auth.php: Turnstile ОБЯЗАТЕН при регистрации
- auth.php: PHP mail() с -f info@renovavia.ru — основной метод, Mail API fallback
- auth.php: n8n webhook на /webhook/prereg при регистрации
- VDS порты: 465/587 исходящие заблокированы, только 25 для SMTP
- CSP: frame-src https://www.openstreetmap.org, media-src 'self', wss://mc.yandex.ru в connect-src, http://45.132.50.161:8899 в connect-src

## СЛЕДУЮЩИЕ ШАГИ (31.05+)
1. **Live test: полный платёжный флоу** — регистрация → оплата 190₽ → чек → личный кабинет
2. **Live test: регистрация** — форма, Turnstile, email verification, логин
3. **Заполнить разделы контентом** — services, equipment, blog posts, rehab-centers данные
4. Проверить SPF: v=spf1 ip4:45.132.50.161 ~all — обновить на Cloudflare
5. Пересоздать Google Apps Script Web App для записи в Google Sheet
6. Подписать ЭДО с ЮKassa через Контур.Диадок (КЭП получен)
7. 03.06: Оплатить уставной капитал 10 000₽ на р/с
8. 03.06: Подать документы в Сколково
9. Добавить ОКВЭД 47.91.2 через КЭП онлайн (nalog.gov.ru) — для Яндекс Маркет
10. B2B follow-up Д3/Д7

## ЗАБЛОКИРОВАНО
- Уставной капитал 10 000₽: оплатить на р/с до 03.06 (для Сколково)
- Яндекс Маркет: нужен ОКВЭД 47.91.2 добавлен в ЕГРЮЛ (через КЭП онлайн)
- partnership@tbank.ru МЁРТВ — использовать partner cabinet + d.d.trofimov@tbank.ru
- Т-Банк инвестсчет: нужен статус квалифицированного инвестора (пока недоступен)
- VDS Postfix на Gmail: SPF не проходит, письма bounced
