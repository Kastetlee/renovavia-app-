# RenovaVia — Файл состояния проекта
# Дата: 29.05.2026 (конец дня)
# Назначение: загрузить в новую сессию для продолжения работы без повторного изучения

## КОНТАКТЫ И ДОСТУПЫ
- FTP: cx905860_ftp / 8KJyMxnd @ vh464.timeweb.ru (корень сервера, НЕ public_html) — СТАРЫЙ ПАРОЛЬ SX2SaMwq НЕ РАБОТАЕТ
- VDS: 45.132.50.161 (n8n Docker + PostgreSQL)
- n8n: https://n8n.renovavia.ru | login: info@renovavia.ru / Renova2026! (v2.22.4)
- n8n API key: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiJkYTc1MjA4OC00M2Y1LTRiNjctODYwNi0zOTZlNWIxOTI1ZGQiLCJpc3MiOiJuOG4iLCJhdWQiOiJwdWJsaWMtYXBpIiwianRpIjoiYzM1ZjdhMTAtOWFmOS00NWViLTkwYWItOGQ1ZWQ5YjA2ZDk4IiwiaWF0IjoxNzc5NTU5NzcwLCJleHAiOjE3ODIxMDA4MDB9.IVhQ5eIpKDDIfzfs6NcST6rNYW95sQTxnwudz_7V78k
- n8n Lead Router: fKpiBoWbVxXRq8fJ | Form Handler: ZSgcnHjlyYFy8Nrm
- VDS Mail API: http://45.132.50.161:8899/ (POST, key=[RV_SECRET_KEY -- см. .env]) — systemd сервис rv-mail-api
- Google Sheet лиды: 1Kf7Jdz2r1iNTz24QaZcSxGVXZk9EMW4xqbEu4RbDRAo
- Google Sheet аутрич B2B: 11Jh0-URLXJMTvGRpwMdJaQeDr05kq148lpn-5uOi3xk
- Turnstile: Site 0x4AAAAAADWKEBLadgvP_S8y | Secret [TURNSTILE_SECRET -- см. .env]
- Т-Банк PROD терминал: [TBANK_TERMINAL_KEY -- см. .env] / [TBANK_PASSWORD -- см. .env] — АКТИВИРОВАН, IP WL добавлены (92.53.96.132 + 45.132.50.161)
- Т-Банк Merchant_id: 200000001751825, Terminal_id: 25893755, Sbp_merchant_id: MA0006366274
- ЮKassa: ShopID [YOOKASSA_SHOP_ID -- см. .env], Secret Key [YOOKASSA_SECRET_KEY -- см. .env], LegalID LA0005422069, MerchantID MA0006371264, МСС 7311 — ОДОБРЕНО (карты+СБП+T-Pay+SberPay, лимит 100К/мес)
- ЮKassa webhook: https://renovavia.ru/callback.php (4 события: succeeded, waiting_for_capture, canceled, refund.succeeded)
- ЮKassa vat_code: 6 (УСН, НДС не облагается)
- Т-Рассрочки Showcase: 7cced7b6 | Shop: 9b64c3ff — РАБОТАЕТ, тест 5000₽ через gift5000 прошёл
- ООО «РеноваВиа» ИНН 5029299978 | ОГРН 1265000036905 | КПП 502901001 | ОКПО 88437213
- ОКАТО 46446000000 | ОКТМО 46746000001 | ОКОГУ 4210014 | ОКФС 16 | ОКОПФ 12300
- р/с 40702810410002127836 в АО «ТБанк» БИК 044525974
- Т-Банк счета: Операционный + Бизнес-копилка (5% авто, цель 100К) + Накопительный инвестсчет (до 11.88%, но нужен статус квалифицированного инвестора — пока пустой)
- Юрадрес: 141021, Московская обл., г. Мытищи, ул. Благовещенская, д. 15, кв. 86
- VDS SMTP: только порт 25 (465/587 заблокированы исходящие)
- Контур-Экстерн: настроен, ООО на УСН 15%, тариф 01, травматизм 0.2%
- AliExpress Portals: aeplatform.ru — на проверке, документы загружены (лист записи, решение №1, справка финотчётность, справка штат, задолженность — потом через КЭП)
- КЭП: ПОЛУЧЕНА 28.05 в ФНС
- MySQL Timeweb: cx905860_renovavia / cx905860_renovavia / [DB_PASS -- см. .env] (localhost на Timeweb)

## ЛОКАЛЬНЫЕ ФАЙЛЫ ПРОЕКТА
- Корень: C:\site\renovavia\
- Бэкап: F:\renovavia-backup\

## ВАЖНО: СКРЫТЫЕ УСЛУГИ (пилот, не показывать пока)
- Онлайн-консультация специалиста (2 500₽) — pilot в pay.php
- Программа реабилитации 30 дней (4 900₽) — pilot в pay.php
- Программа реабилитации 90 дней (12 900₽) — pilot в pay.php
- Консультация для родственников (1 500₽) — pilot в pay.php
- Консультация специалиста 15 мин (1 000₽) — pilot в pay.php
- B2B для клиник (30 000₽/мес) — убрана с pricing.html
- Все услуги с врачами/неврологами — слово «врач» заменено на «специалист»
- «Книга хирурга» → «Доступ к базе знаний»
- «Связь с врачом» → «Экстренный вызов куратора»
- «AI-рекомендации» → «AI-рекомендации по поиску услуг»
- Вернуть когда: клиники подключатся

## Т-БАНК ШЛЮЗ В pay.php (для рассрочки)
- Услуги через Т-Банк (gateway=tbank): gift5000 (5 000₽) — РАБОТАЕТ, рассрочка доступна
- Когда pilot снимем, через Т-Банк пойдут: program30 (4 900₽), program90 (12 900₽) — рассрочка от 3 000₽
- Услуги < 3 000₽ — через ЮKassa (рассрочка недоступна): support 190₽, support_family 290₽, yearly 1 900₽, gift 2 500₽, prevention 1 900₽
- Т-Банк Token генерация: Password в массив как ключ 'Password', ksort, implode values, sha256, unset Password перед отправкой

## ЧТО СДЕЛАНО 29.05
1. auth.php: добавлена ОБЯЗАТЕЛЬНАЯ Turnstile проверка при регистрации (без токена → 403)
2. main.js: добавлена отправка cf-turnstile-response токена в auth.php
3. main.js: исправлен fetch error handling — теперь показывает серверную ошибку вместо "Ошибка соединения"
4. .htaccess: заблокирован lib.php (credentials БД были доступны по прямой ссылке!), добавлен auth.php в no-cache
5. callback.php: добавлена запись платежей в БД (таблица payments), поддержка подписок (support/support_family/yearly), обновление статусов при cancel/refund
6. auth.php: добавлен n8n webhook при регистрации (prereg endpoint)
7. auth.php: убран мёртвый Google Sheet URL (AKfycbwZGCdNBKX4V7Gy5gO7qHmFHxb_JGIJxKDVb2rB3vx3/dev — Apps Script удалён/не опубликован)
8. translations.js: Предзапись → Регистрация в навбаре
9. .htaccess CSP: добавлен http://45.132.50.161:8899 в connect-src
10. VDS Mail API: создан Flask-сервис на :8899, systemd unit rv-mail-api, автоперезапуск
11. Почта: PHP mail() с -f info@renovavia.ru — ОСНОВНОЙ метод отправки (через Timeweb SMTP, SPF проходит)
12. VDS Postfix: relayhost = [mx1.timeweb.ru]:25 (для @renovavia.ru), прямая отправка на Gmail невозможна без SPF

## ПРОБЛЕМЫ ПОЧТЫ (КРИТИЧЕСКИ)
- PHP mail() на Timeweb: работает, но письма на Gmail идут в СПАМ
- VDS Postfix → mx1.timeweb.ru: relay блокирует внешние адреса (550 Disabled)
- VDS Postfix → Gmail напрямую: SPF не проходит (IP 45.132.50.161 не в SPF)
- SPF запись НЕ ОБНОВЛЕНА: должна быть v=spf1 ip4:45.132.50.161 include:_spf.timeweb.ru ~all
  Сейчас: v=spf1 include:_spf.timeweb.ru ~all — БЕЗ ip4:45.132.50.161
- Google Apps Script Web App УДАЛЁН — нужно пересоздать для записи в Google Sheet

## ПОЛЬЗОВАТЕЛИ В БД (id=4,5,6)
- id=4: Константин Емельянов, emeljanovka1978lee@gmail.com, patient, verified=1
- id=5: Татьяна Ли, Nicalist@list.ru, relative, verified=0
- id=6: Tatyana Lee, leemonamee@gmail.com, relative, verified=0
- Для id=5 и id=6: письма с подтверждением отправлены через PHP mail(), проверить спам

## ЧТО СДЕЛАНО (полный список до 28.05)
1. Сайт: 40+ HTML страниц, UTF-8 без BOM, мобильная адаптация
2. Навигация: Пациентам / Специалистам / Центры / Ещё ▾ / Тарифы / Регистрация
3. Карты: iframe OpenStreetMap (Leaflet JS заблокирован MIME на Timeweb)
4. Формы: Предзапись → PHP → n8n → Telegram + Email + Google Sheet → {"ok":true,"refCode":"..."}
5. send-form.php: case-insensitive getPost(), honeypot на 4 формах, autocomplete на 6
6. n8n: Lead Router + Form Handler работают
7. Email: Postfix на VDS → mx1.timeweb.ru:25 + Python Mail API (переписан на Flask)
8. Google Sheets: Apps Script Web App — УДАЛЁН, нужно пересоздать
9. Turnstile на register.html + в auth.php (обязательная проверка)
10. SEO: Schema.org на 13 страниц, meta keywords на 27, sitemap.xml
11. ООО реквизиты в contacts.html + footer (ИНН) на 29 страницах
12. bulat.png→webp fix, MP4 видео загружены
13. CSP: media-src, wss://, Turnstile img-src, VDS Mail API connect-src
14. catalog.html: полная переработка, 6 платёжных кнопок + модалка → pay.php
15. pricing.html: полная переработка, 4 платёжных кнопки, noindex/nofollow УБРАН
16. Т-Партнёрс: 8 офферов живыми ссылками
17. Т-Банк эквайринг: ПОДКЛЮЧЁН PROD 27.05, тест 10₽ прошёл 28.05, чек сформирован
18. ЮKassa ПОДКЛЮЧЕНА как ОСНОВНОЙ эквайринг (карты 3.5% + СБП 0.5% + T-Pay + SberPay)
19. Т-Рассрочки: РАБОТАЮТ — тест gift5000 (5 000₽) через Т-Банк шлюз
20. Бухгалтерия Т-Банка: 14 вопросов отвечены, овердрафт ОТКЛОНЁН
21. Navbar: «Тарифы» + «Видеосвязь» на всех страницах
22. pricing.html карточки: «Поддержка» и B2B с тёмным фоном
23. ЮKassa→RenovaVia обновлено в pricing FAQ, pricing payment list, terms 7.3
24. B2B аутрич план: 75 организаций (68 Москва + 7 других городов)
25. 20 B2B писем ОТПРАВЛЕНЫ (10 волна 1 — 27.05 + 10 волна 2 — 28.05)
26. 14 B2B писем волна 3 ГОТОВЫ (LETTERS-28MAY-WAVE3.md)
27. КЭП ПОЛУЧЕНА 28.05 в ФНС
28. МФЦ: уведомление Роспотребнадзор ПОДАНО 28.05
29. Т-Банк 3 счёта: Операционный + Бизнес-копилка (5% авто, цель 100К) + Инвестсчет (до 11.88%)
30. Т-Банк IP WL: 92.53.96.132 + 45.132.50.161 добавлены
31. video-consult.html — информационная страница о Контур.Толк
32. privacy.html раздел 12 — «Видеосвязь со специалистом (Контур.Толк)»: E2E-шифрование, ФЗ-152, не телемедицина
33. pay.php: Т-Банк шлюз для рассрочки (gift5000 5 000₽), Token генерация исправлена
34. Т-Банк Token фикс: Password как ключ 'Password' в массиве, ksort, implode values, sha256, unset перед отправкой
35. reshenie-1.html — Решение №1 единственного учредителя
36. spravka-finotchet.html — Справка об отсутствии финансовой отчётности
37. spravka-shtat.html — Справка о численности сотрудников
38. Печать ООО ЗАБРАНА 27.05 (круглая + угловая)
39. Контент из методички: 4 статьи созданы (НЕ на сервере, выход по воскресеньям)
40. Сколково: 7 документов переписаны
41. Уведомление Роспотребнадзор: подготовлено, ПОДАНО 28.05 в МФЦ
42. Коды Росстата ПОЛУЧЕНЫ 27.05
43. Альфа-Банк ОТМЕНЁН → One-bank scheme (ТБанк 3 счёта)
44. SberPay подключён к ЮKassa
45. 279 врачей → doctors-outreach-tracker.csv
46. doctor-call-script.md — скрипт звонка специалисту

## В ПРОЦЕССЕ
- SPF запись: добавлена в Timeweb, НЕ РАСПРОСТРАНИЛАСЬ в DNS (ждём)
- B2B аутрич: 20/75 писем отправлено; 14 готовы (волна 3); follow-up Д3=30.05, Д7=03.06
- AliExpress Portals: документы частично загружены на aeplatform.ru, задолженность — через КЭП
- Live test: регистрация работает, оплата не тестирована, почта в спам
- Контент-план: 4 статьи сосуды — выход по воскресеньям (31.05, 07.06, 14.06, 21.06)
- Росстат websbor: ждём активацию аккаунта
- Контур.Толк: видео-связь — страница и privacy раздел готовы, интеграция потом
- Google Apps Script Web App: нужно пересоздать (старый URL мёртвый)

## ЗАБЛОКИРОВАНО
- Уставной капитал 10 000₽: оплатить на р/с до 03.06 (для Сколково)
- Яндекс Маркет: нужен ОКВЭД 47.91.2 добавлен в ЕГРЮЛ (через КЭП онлайн)
- partnership@tbank.ru МЁРТВ — использовать partner cabinet + d.d.trofimov@tbank.ru
- Т-Банк инвестсчет: нужен статус квалифицированного инвестора (пока недоступен)
- VDS Postfix на Gmail: SPF не проходит, письма bounced

## КЛЮЧЕВЫЕ РЕШЕНИЯ
- ЮKassa = основной эквайринг (карты 3.5% + СБП 0.5% + T-Pay + SberPay), Т-Банк = резерв + рассрочка
- ЮKassa vat_code=6 (УСН) — 0 вызывает «Invalid request parameter receipt.items[0].vat_code»
- Т-Банк шлюз для рассрочки: услуги от 3 000₽ через Т-Банк, остальные через ЮKassa
- Скрыть все врач-зависимые услуги пока клиники не подключатся
- Чеки ЮKassa auto (54-ФЗ); Т-Бизнес 1.5%/чек как backup
- One-bank: ТБанк 3 счёта; Альфа-Банк отложен
- Копилка = 15% (5% авто + 10% руками) от поступлений; налоги и резервы из копилки
- Овердрафт ОТКЛОНЁН
- Долями отложена — Т-Рассрочки достаточно
- Т-Партнёрс SUB: ?sub1=site&sub2={page}&sub3={offer}
- B2B: 75 orgs, follow-up Д0→Д3→Д7
- Вайбериз = приоритет #1 маркетплейс
- AliExpress Portals = партнёрка CPA до 11%
- НЕ подключать МФО/займы офферы
- Контур.Толк: бесплатная видеосвязь вместо телемедицины (пока клиники не подключены)
- Благотворительность → Целевой счёт (копилка), стройка → Операционный счёт
- Почта: PHP mail() на Timeweb = основной (SPF проходит), VDS Mail API = fallback
- FTP пароль: 8KJyMxnd (старый SX2SaMwq НЕ работает)

## КРИТИЧЕСКИЕ ТЕХ. ДЕТАЛИ
- ЮKassa API: POST api.yookassa.ru/v3/payments, Basic auth (ShopID:SecretKey), Idempotence-Key header, JSON body
- ЮKassa vat_code=6 для УСН (НЕ 0) — 0 вызывает API ошибку
- pay.php: form-urlencoded работает ($_POST), JSON Content-Type: application/json НЕ парсится в $_POST
- callback.php: 4 ЮKassa события; НЕ обрабатывает payment_method.active пока
- callback.php: payment.waiting_for_capture → auto-capture
- callback.php: ТЕПЕРЬ записывает в БД payments при succeeded, обновляет статус при canceled/refunded
- callback.php: подписки (support/support_family/yearly) автоматически получают subscription_expires
- Т-Банк Token: Password в массив как ключ 'Password', ksort, implode values, sha256, unset Password перед отправкой — НЕ prepend в конец
- Т-Банк PayType O: одностадийная, обязательно
- Буква $ в Т-Банк passwords: экранировать в Python или chr(36)
- Receipt: PaymentMethod=full_payment, PaymentObject=service (ФФД 1.2)
- Amount ЮKassa в рублях (НЕ копейки), Amount Т-Банк в копейках
- success.html = «Оплачено», fail.html = «Не получилось оплатить»
- pilot услуги в pay.php: 'pilot' => true → returns 400 «Услуга в пилотном проекте»
- Google Apps Script Web App: УДАЛЁН, нужно пересоздать
- HTTPS redirect: nginx делает, НЕ .htaccess (бесконечный цикл на Timeweb)
- VDS порты: 465/587 исходящие заблокированы, только 25 для SMTP
- PHP $_POST keys case-sensitive → getPost() helper
- CSS .card: background: var(--white) — тёмные карточки нуждаются в inline background
- FTP curl.exe -T: иногда timeout на больших файлах — --max-time 120
- Timeweb MIME: .js = application/x-javascript — нельзя Leaflet
- Карты: iframe OpenStreetMap только
- CSP: frame-src https://www.openstreetmap.org, media-src 'self', wss://mc.yandex.ru в connect-src, http://45.132.50.161:8899 в connect-src
- auth.php: Turnstile ОБЯЗАТЕЛЕН при регистрации (без токена → 403)
- auth.php: PHP mail() с -f info@renovavia.ru — основной метод отправки почты
- auth.php: VDS Mail API http://45.132.50.161:8899 — fallback если mail() вернёт false
- auth.php: n8n webhook на /webhook/prereg при регистрации
- lib.php: заблокирован в .htaccess (Require all denied)
- main.js: fetch error handling — показывает серверную ошибку, не "Ошибка соединения"
- MySQL Timeweb: cx905860_renovavia / cx905860_renovavia / [DB_PASS -- см. .env] (localhost)
- Таблицы БД: users, payments, sessions — все существуют

## СЛЕДУЮЩИЕ ШАГИ (30.05)
1. Проверить SPF: v=spf1 ip4:45.132.50.161 include:_spf.timeweb.ru ~all — должна распространиться
2. Когда SPF обновится — проверить отправку на Gmail без спама
3. Пересоздать Google Apps Script Web App для записи в Google Sheet (регистрации + платежи)
4. B2B follow-up Д3 для 10 орг волны 1
5. Выложить blog-checkup-vessels.html на сервер
6. Подписать ЭДО с ЮKassa через Контур.Диадок (КЭП получен)
7. Проверить AliExpress Portals — ответ по площадке
8. Live test: полный платёжный флоу (регистрация → оплата → чек → личный кабинет)
9. Подтвердить email для пользователей id=5 (Nicalist@list.ru) и id=6 (leemonamee@gmail.com)
10. 03.06: B2B follow-up Д7 если Д3 без ответа
11. 03.06: Подать документы в Сколково
12. Оплатить уставной капитал 10 000₽ до 03.06
13. Добавить ОКВЭД 47.91.2 через КЭП онлайн (nalog.gov.ru) — для Яндекс Маркет

## ФАЙЛЫ ДЛЯ СПРАВКИ
- pay.php — ЮKassa API (5 active + 1 tbank + 5 pilot), Basic auth, Idempotence-Key, receipt vat_code=6; Т-Банк шлюз
- callback.php — ЮKassa webhook (4 события, auto-capture, БД payments, Google Sheet, n8n)
- auth.php — регистрация/логин/verify/reset (Turnstile, PHP mail -f, n8n webhook, sessions)
- lib.php — БД PDO, env(), jsonOut(), rateLimit(), startSession(), generateToken()
- .env — PROD: Т-Банк [TBANK_TERMINAL_KEY -- см. .env]/[TBANK_PASSWORD -- см. .env], ЮKassa [YOOKASSA_SHOP_ID -- см. .env]/[YOOKASSA_SECRET_KEY -- см. .env]
- .htaccess — блокировка .env/.md/.log/.db/payment.log/lib.php, CSP, кэш, HTTPS redirect
- catalog.html — 2 услуги (сертификат + профилактика), остальные скрыты
- pricing.html — 4 тарифа (бесплатно, поддержка, родственник, годовая), B2B скрыт
- video-consult.html — Видеосвязь со специалистом (Контур.Толк)
- privacy.html — раздел 12: видеосвязь, E2E-шифрование, ФЗ-152
- pay-regfee.html — тестовый платёж 10₽ (убрать после проверки)
- pay-gift5000.html — тестовый платёж 5 000₽ рассрочка (убрать после проверки)
- doctors.html / patients.html — 8 партнёрских офферов
- terms.html — «платёжную систему RenovaVia»
- style.css v27, main.js v27, translations.js v7
- login.html — вход (email + пароль → auth.php?action=login → account.html)
- account.html — личный кабинет (профиль + подписка + история платежей)
- reset.html — сброс пароля (email → ссылка → новый пароль)
- schema.sql — 3 таблицы (users, payments, sessions)
- rv-mail-api.py — Flask Mail API на VDS :8899 (POST, key, to, subject, body, reply_to)
