# RenovaVia — Файл состояния проекта
# Дата: 28.05.2026 (конец дня)
# Назначение: загрузить в новую сессию для продолжения работы без повторного изучения

## КОНТАКТЫ И ДОСТУПЫ
- FTP: cx905860_ftp / SX2SaMwq @ vh464.timeweb.ru (корень сервера, НЕ public_html)
- VDS: 45.132.50.161 (n8n Docker + PostgreSQL)
- n8n: https://n8n.renovavia.ru | login: info@renovavia.ru / Renova2026! (v2.22.4)
- n8n API key: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiJkYTc1MjA4OC00M2Y1LTRiNjctODYwNi0zOTZlNWIxOTI1ZGQiLCJpc3MiOiJuOG4iLCJhdWQiOiJwdWJsaWMtYXBpIiwianRpIjoiYzM1ZjdhMTAtOWFmOS00NWViLTkwYWItOGQ1ZWQ5YjA2ZDk4IiwiaWF0IjoxNzc5NTU5NzcwLCJleHAiOjE3ODIxMDA4MDB9.IVhQ5eIpKDDIfzfs6NcST6rNYW95sQTxnwudz_7V78k
- n8n Lead Router: fKpiBoWbVxXRq8fJ | Form Handler: ZSgcnHjlyYFy8Nrm
- Mail API: 172.18.0.1:8899/?key=[RV_SECRET_KEY -- см. .env]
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
- КЭП: ПОЛУЧЕНА 28.05 в ФНС, Рутокен S/Lite (не 3.0)
- КЭП ПО для nalog.gov.ru: КриптоПро CSP 5.0 R3 установлен, Chromium-Gost 148 установлен, расширения Рутокен установлены
- КЭП проблема: lkip2.nalog.ru пускает только на ИП кабинет, нужен кабинет ЮРЛИЦА — не найдён на главной странице. Попробовать: https://lkip2.nalog.ru/lk/ → вход по ЭП → выбрать ООО, или зайти через nalog.gov.ru → «Личный кабинет налогоплательщика – Юридическое лицо»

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

## ЧТО СДЕЛАНО (полный список)
1. Сайт: 40+ HTML страниц, UTF-8 без BOM, мобильная адаптация
2. Навигация: Пациентам / Специалистам / Центры / Ещё ▾ / Тарифы / Регистрация
3. Карты: iframe OpenStreetMap (Leaflet JS заблокирован MIME на Timeweb)
4. Формы: Предзапись → PHP → n8n → Telegram + Email + Google Sheet → {"ok":true,"refCode":"..."}
5. send-form.php: case-insensitive getPost(), honeypot на 4 формах, autocomplete на 6
6. n8n: Lead Router + Form Handler работают
7. Email: Postfix на VDS → mx1.timeweb.ru:25 + Python Mail API
8. Google Sheets: Apps Script Web App (GET с query params)
9. Turnstile на register.html
10. SEO: Schema.org на 13 страниц, meta keywords на 27, sitemap.xml
11. ООО реквизиты в contacts.html + footer (ИНН) на 29 страницах
12. bulat.png→webp fix, MP4 видео загружены
13. CSP: media-src, wss://, Turnstile img-src
14. catalog.html: полная переработка, 6 платёжных кнопок + модалка → pay.php
15. pricing.html: полная переработка, 4 платёжных кнопки, noindex/nofollow УБРАН
16. Т-Партнёрс: 8 офферов живыми ссылками (Eduson, НИИДПО, НЦРДО, Skillbox, Netology, Профи.ру, Учи.Дома, Т-Банк Кредит)
17. Т-Банк эквайринг: ПОДКЛЮЧЁН PROD 27.05, тест 10₽ прошёл 28.05, чек сформирован (КЛАУДКАССИР)
18. ЮKassa ПОДКЛЮЧЕНА как ОСНОВНОЙ эквайринг (карты 3.5% + СБП 0.5% + T-Pay + SberPay)
19. Т-Рассрочки: РАБОТАЮТ — тест gift5000 (5 000₽) через Т-Банк шлюз, рассрочка доступна на странице оплаты
20. Бухгалтерия Т-Банка: 14 вопросов отвечены, овердрафт ОТКЛОНЁН
21. Navbar: «Тарифы» + «Видеосвязь» на всех страницах
22. pricing.html карточки: «Поддержка» и B2B с тёмным фоном
23. ЮKassa→RenovaVia обновлено в pricing FAQ, pricing payment list, terms 7.3
24. B2B аутрич план: 75 организаций (68 Москва + 7 других городов)
25. 20 B2B писем ОТПРАВЛЕНЫ (10 волна 1 — 27.05 + 10 волна 2 — 28.05)
26. 14 B2B писем волна 3 ГОТОВЫ (LETTERS-28MAY-WAVE3.md): 7 Москва + 7 других городов (СПб, Н.Новгород, Казань, Екатеринбург, Краснодар, Новосибирск)
27. КЭП ПОЛУЧЕНА 28.05 в ФНС
28. МФЦ: уведомление Роспотребнадзор ПОДАНО 28.05
29. Т-Банк 3 счёта: Операционный + Бизнес-копилка (5% авто, цель 100К) + Инвестсчет (до 11.88%)
30. Т-Банк IP WL: 92.53.96.132 + 45.132.50.161 добавлены
31. video-consult.html — информационная страница о Контур.Толк (видеосвязь со специалистом)
32. privacy.html раздел 12 — «Видеосвязь со специалистом (Контур.Толк)»: E2E-шифрование, ФЗ-152, не телемедицина
33. pay.php: Т-Банк шлюз для рассрочки (gift5000 5 000₽), Token генерация исправлена (Password в массив)
34. Т-Банк Token фикс: Password как ключ 'Password' в массиве, ksort, implode values, sha256, unset перед отправкой
35. reshenie-1.html — Решение №1 единственного учредителя (для AliExpress Portals)
36. spravka-finotchet.html — Справка об отсутствии финансовой отчётности (для AliExpress Portals)
37. spravka-shtat.html — Справка о численности сотрудников (для AliExpress Portals)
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
- B2B аутрич: 20/75 писем отправлено; 14 готовы (волна 3); follow-up Д3=30.05, Д7=03.06
- AliExpress Portals: документы частично загружены на aeplatform.ru, задолженность — через КЭП
- Live test: полный платёжный флоу (регистрация → оплата → чек)
- Контент-план: 4 статьи сосуды — выход по воскресеньям (31.05, 07.06, 14.06, 21.06)
- Росстат websbor: ждём активацию аккаунта
- Контур.Толк: видео-связь — страница и privacy раздел готовы, интеграция потом

## ЗАБЛОКИРОВАНО
- Уставной капитал 10 000₽: оплатить на р/с до 03.06 (для Сколково)
- Яндекс Маркет: нужен ОКВЭД 47.91.2 добавлен в ЕГРЮЛ (через КЭП онлайн)
- partnership@tbank.ru МЁРТВ — использовать partner cabinet + d.d.trofimov@tbank.ru
- Т-Банк инвестсчет: нужен статус квалифицированного инвестора (пока недоступен)
- Т-Банк рекуррентные платежи (автоповтор подписок): ТРЕБУЕТСЯ:
  1. Создать subscription-agreement.html — отдельное соглашение о подписке (не оферта!)
  2. Указать периодичность и размер списания (190₽/мес, 290₽/мес, 1900₽/год)
  3. Указать правила отмены + контакты (privacy@renovavia.ru, +79774793673)
  4. Добавить чекбокс согласия в платёжную форму (pay.php модалка на pricing.html + catalog.html)
  5. Чекбокс НЕ по умолчанию, читабельный шрифт
  6. Создать cancel-subscription.html — страница отмены подписки (email → отмена)
  7. Ссылка на соглашение о подписке с чекбокса
  - Требования Т-Банка к интернет-магазину: https://acdn.tinkoff.ru/static/documents/docs-requirements-for-online-store.pdf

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

## КРИТИЧЕСКИЕ ТЕХ. ДЕТАЛИ
- ЮKassa API: POST api.yookassa.ru/v3/payments, Basic auth (ShopID:SecretKey), Idempotence-Key header, JSON body
- ЮKassa vat_code=6 для УСН (НЕ 0) — 0 вызывает API ошибку
- pay.php: form-urlencoded работает ($_POST), JSON Content-Type: application/json НЕ парсится в $_POST
- callback.php: 4 ЮKassa события; НЕ обрабатывает payment_method.active пока
- callback.php: payment.waiting_for_capture → auto-capture
- Т-Банк Token: Password в массив как ключ 'Password', ksort, implode values, sha256, unset Password перед отправкой — НЕ prepend в конец
- Т-Банк PayType O: одностадийная, обязательно
- Буква $ в Т-Банк passwords: экранировать в Python или chr(36)
- Receipt: PaymentMethod=full_payment, PaymentObject=service (ФФД 1.2)
- Amount ЮKassa в рублях (НЕ копейки), Amount Т-Банк в копейках
- success.html = «Оплачено», fail.html = «Не получилось оплатить»
- pilot услуги в pay.php: 'pilot' => true → returns 400 «Услуга в пилотном проекте»
- Google Apps Script: POST → 302 redirect, теряет body → GET с query params
- HTTPS redirect: nginx делает, НЕ .htaccess (бесконечный цикл на Timeweb)
- VDS порты: 465/587 исходящие заблокированы, только 25 для SMTP
- PHP $_POST keys case-sensitive → getPost() helper
- CSS .card: background: var(--white) — тёмные карточки нуждаются в inline background
- FTP curl.exe -T: иногда timeout на больших файлах — --max-time 120
- Timeweb MIME: .js = application/x-javascript — нельзя Leaflet
- Карты: iframe OpenStreetMap только
- CSP: frame-src https://www.openstreetmap.org, media-src 'self', wss://mc.yandex.ru в connect-src

## СЛЕДУЮЩИЕ ШАГИ (после загрузки файла)
1. 28.05: Оплатить уставной капитал 10 000₽ на р/с ООО (назначение: «Оплата уставного капитала ООО "РеноваВиа" по решению №1 от 22.05.2026»)
2. 28.05: Отправить 14 писем волна 3 (LETTERS-28MAY-WAVE3.md)
3. 29.05: Подписать ЭДО с ЮKassa через Контур.Диадок (КЭП получен)
4. 29.05: Проверить AliExpress Portals — ответ по площадке
5. 29.05: Закончить загрузку документов на aeplatform.ru (задолженность через КЭП → nalog.gov.ru)
6. 29.05: Live test — регистрация пациента, полный платёжный флоу
7. 30.05: B2B follow-up Д3 для 10 орг волны 1
8. 30.05: Выложить blog-checkup-vessels.html на сервер
9. 03.06: B2B follow-up Д7 если Д3 без ответа
10. 03.06: Подать документы в Сколково
11. Добавить ОКВЭД 47.91.2 через КЭП онлайн (nalog.gov.ru) — для Яндекс Маркет
12. Когда AliExpress Portals одобрен → выбрать товары, интегрировать
13. Когда B2B партнёры ответят → разместить на сайте, добавить в каталог
14. Когда клиники подключатся → раскрыть pilot услуги, переключить program30/90 на Т-Банк
15. Зарегистрировать Вайбериз → создать чат-бот для пациентов
16. Зарегистрировать Яндекс Маркет → продавать подписки
17. Когда Т-Банк менеджер ответит → letter-tbank-full.txt
18. Когда Лимфатек ответит → letter-lymphatech-full.txt
19. Контур.Толк: интегрировать ссылки на звонки в платформу когда клиники подключатся

## ФАЙЛЫ ДЛЯ СПРАВКИ
- pay.php — ЮKassa API (5 active + 1 tbank + 5 pilot), Basic auth, Idempotence-Key, receipt vat_code=6; Т-Банк шлюз (Token генерация, Init API, рассрочка)
- callback.php — ЮKassa webhook (4 события, auto-capture, Google Sheet+n8n)
- success.html / fail.html — результаты оплаты
- .env — PROD: Т-Банк [TBANK_TERMINAL_KEY -- см. .env]/[TBANK_PASSWORD -- см. .env], ЮKassa [YOOKASSA_SHOP_ID -- см. .env]/[YOOKASSA_SECRET_KEY -- см. .env]
- .htaccess — блокировка .env/.md/.log/.db/payment.log
- catalog.html — 2 услуги (сертификат + профилактика), остальные скрыты
- pricing.html — 4 тарифа (бесплатно, поддержка, родственник, годовая), B2B скрыт
- video-consult.html — Видеосвязь со специалистом (Контур.Толк)
- privacy.html — раздел 12: видеосвязь, E2E-шифрование, ФЗ-152
- pay-regfee.html — тестовый платёж 10₽ (убрать после проверки)
- pay-gift5000.html — тестовый платёж 5 000₽ рассрочка (убрать после проверки)
- doctors.html / patients.html — 8 партнёрских офферов
- terms.html — «платёжную систему RenovaVia»
- style.css v27, main.js v26, translations.js v6
- letter-lymphatech.txt — отправлено
- letter-lymphatech-full.txt — полное КП для Лимфатек
- letter-tbank-manager.txt — Трофимову
- letter-tbank-full.txt — полное КП для Т-Банка
- LETTERS-27MAY-2026.md — 10 писем волна 1 + follow-up Д3/Д7
- LETTERS-28MAY-2026.md — 10 писем волна 2
- LETTERS-28MAY-WAVE3.md — 14 писем волна 3 (7 Москва + 7 других городов)
- outreach-tracker-june-2026.csv — 75 orgs трекер
- doctors-outreach-tracker.csv — 279 врачей трекер
- presentation-memo.html — памятка для встреч
- ustav-23.html — типовой устав №23
- MARKETPLACE-PLAN.md — план маркетплейсов
- doctor-call-script.md — скрипт звонка специалисту
- uvedomlenie-rospotrebnadzor.html — уведомление Роспотребнадзор (ПОДАНО 28.05)
- reshenie-1.html — Решение №1 единственного учредителя
- spravka-finotchet.html — Справка об отсутствии финотчётности
- spravka-shtat.html — Справка о численности сотрудников
- blog-checkup-vessels.html — обследования сосудов (локально, НЕ на сервере)
- blog-vessels-habits.html — 7 привычек (локально, НЕ на сервере)
- blog-vessels-food.html — 10 продуктов (локально, НЕ на сервере)
- vessels-checklist.html — годовой чеклист (локально, НЕ на сервере)
- skolkovo/ — 7 документов переписаны
