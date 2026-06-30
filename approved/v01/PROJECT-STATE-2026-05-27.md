# RenovaVia — Файл состояния проекта
# Дата: 27.05.2026 (конец дня)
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
- Т-Банк DEMO терминал: 1779800943590DEMO / s$xOTnRIo5%138KD
- Т-Банк PROD терминал: [TBANK_TERMINAL_KEY -- см. .env] / [TBANK_PASSWORD -- см. .env] — АКТИВИРОВАН 27.05.2026
- Т-Банк Merchant_id: 200000001751825, Terminal_id: 25893755, Sbp_merchant_id: MA0006366274
- ЮKassa: ShopID [YOOKASSA_SHOP_ID -- см. .env], Secret Key [YOOKASSA_SECRET_KEY -- см. .env], LegalID LA0005422069, MerchantID MA0006371264, МСС 7311 — ОДОБРЕНО (карты+СБП+T-Pay+SberPay, лимит 100К/мес)
- ЮKassa webhook: https://renovavia.ru/callback.php (4 события: succeeded, waiting_for_capture, canceled, refund.succeeded)
- ЮKassa vat_code: 6 (УСН, НДС не облагается)
- Т-Рассрочки Showcase: 7cced7b6-641a-4462-8cfc-5a3c00718f1e | Shop: 9b64c3ff-dee1-45b2-90cf-c70d2cd68fba
- ООО «РеноваВиа» ИНН 5029299978 | ОГРН 1265000036905 | КПП 502901001 | ОКПО 88437213
- ОКАТО 46446000000 | ОКТМО 46746000001 | ОКОГУ 4210014 | ОКФС 16 | ОКОПФ 12300
- р/с 40702810410002127836 в АО «ТБанк» БИК 044525974
- Юрадрес: 141021, Московская обл., г. Мытищи, ул. Благовещенская, д. 15, кв. 86
- VDS SMTP: только порт 25 (465/587 заблокированы исходящие)
- Контур-Экстерн: настроен, ООО на УСН 15%, тариф 01, травматизм 0.2%
- AliExpress Portals: на проверке, площадка renovavia.ru, ответ ~24ч

## ЛОКАЛЬНЫЕ ФАЙЛЫ ПРОЕКТА
- Корень: C:\site\renovavia\
- Бэкап: F:\renovavia-backup\ (последний renovavia-backup-2026-05-27.zip — PROJECT-STATE + все ключевые файлы)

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
- Вернуть когда: клиники подключатся, ЮKassa/эквайринг одобрят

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
17. Т-Банк эквайринг: ПОДКЛЮЧЁН PROD 27.05, 3 теста пройдены (success+fail+refund)
    - Т-Банк: резервный шлюз + рассрочка (keys в .env)
    - success.html: «Оплачено»
    - fail.html: «Не получилось оплатить»
    - .htaccess: блокирует .env, .tbank-keys, payment.log, .md
18. ЮKassa ПОДКЛЮЧЕНА как ОСНОВНОЙ эквайринг (карты 3.5% + СБП 0.5% + T-Pay)
    - pay.php переписан: POST api.yookassa.ru/v3/payments, Basic auth (ShopID:SecretKey), Idempotence-Key, JSON body
    - callback.php переписан: 4 ЮKassa события (succeeded, waiting_for_capture, canceled, refund.succeeded)
    - Чеки ЮKassa auto (54-ФЗ), Т-Бизнес (1.5%/чек) как backup
    - vat_code=6 (УСН) — 0 вызывает API ошибку
19. Т-Рассрочки настроены
20. Бухгалтерия Т-Банка: 14 вопросов отвечены, овердрафт ОТКЛОНЁН
21. Navbar: «Тарифы» добавлено на 40 файлов, «Ещё ▾» ярко-бирюзовый
22. pricing.html карточки: «Поддержка» и B2B с тёмным фоном (CSS .card белый)
23. ЮKassa→RenovaVia обновлено в pricing FAQ, pricing payment list, terms 7.3
24. ooo-requisites.html удалён с сервера
25. B2B аутрич план: 68 организаций Москвы, 10 категорий
26. Партнёрские письма: Лимфатек initial ОТПРАВЛЕНО; Т-Банк менеджеру готово
27. Уведомление №584 подано в МФЦ; Коды Росстата запрошены
28. Бэкап от 26.05 22:00 (21.8 MB)
29. presentation-memo.html — памятка для встреч/звонков
30. LETTERS-27MAY-2026.md — 10 писем для приоритетных партнёров + follow-up шаблоны Д3/Д7
31. outreach-tracker-june-2026.csv — 68 организаций, 16 колонок для трекинга
32. Google Sheet аутрич создан и импортирован: 11Jh0-URLXJMTvGRpwMdJaQeDr05kq148lpn-5uOi3xk
33. Т-Банк менеджеру письмо обновлено (ЮKassa→эквайринг ТБанка уже подключён)
45. Скрыты все врач-зависимые услуги: консультации, программы, B2B — pilot в pay.php
46. «Врач» → «специалист» по всему сайту, «невролог» убран
47. «Книга хирурга» → «Доступ к базе знаний», «Связь с врачом» → «Экстренный вызов куратора»
48. «AI-рекомендации» → «AI-рекомендации по поиску услуг»
49. B2B убран с pricing.html
50. 279 врачей из реабилитацияпослеинсульта.рф → doctors-outreach-tracker.csv (79 Москва+МО)
51. ustav-23.html — типовой устав №23 для PDF
52. 10 B2B писем ОТПРАВЛЕНЫ 27.05 (Три сестры, НМИЦ неврологии, ЭкзоАтлет, Инватакси, Без барьеров, МРТ-Эксперт, Ваш Доктор, РЕСО-Гарантия, Аптека.Ру, Валуево)
53. ЮKassa letter sent — объяснение корректировок сайта (нет врачей, информационная платформа)
54. MARKETPLACE-PLAN.md — план Ozon/Яндекс Маркет/Вайбериз/AliExpress
55. AliExpress Portals: зарегистрированы, площадка renovavia.ru на проверке
56. Печать ООО ЗАБРАНА 27.05 (круглая + угловая)
57. Альфа-Банк ОТМЕНЁН → 3 счёта в Т-Банке (операционный + накопительный + целевой)
58. SberPay подключён к ЮKassa (карты+СБП+T-Pay+SberPay)
59. Контент из методички «Здоровые сосуды»: 4 статьи созданы (7 привычек, 10 продуктов, обследования, чеклист) — на сервере ТОЛЬКО blog-checkup-vessels.html, потом снят; остальные локально + флешка
60. Все статьи обогащены научными источниками (AHA, ESC, NEJM, Cochrane, PREDIMED, SPRINT, INTERHEART и др.)
61. Контент-план: 1 статья/неделю на выходных — 31.05 обследования, 07.06 привычки, 14.06 продукты, 21.06 чеклист
62. Документы Сколково: ВСЕ 7 файлов переписаны (UTF-8 без BOM, «специалист», pilot услуги, ЮKassa основной, полные реквизиты)
63. Уведомление Роспотребнадзор: подготовлено (uvedomlenie-rospotrebnadzor.html), дата начала 22.05.2026, подача 28.05 в МФЦ
64. Коды Росстата ПОЛУЧЕНЫ 27.05 онлайн (rosstat.gov.ru)
65. Росстат websbor: регистрация отправлена 27.05
66. 10 B2B писем волна 2 на 28.05 (LETTERS-28MAY-2026.md): Преодоление, ФГБНУ НЦН, НМФ Матрица, Сиделки Москвы, Соц. такси, РЕНТГЕН-МЕДИКА, Центр соц-трудовых прав, Ингосстрах, Самсон-Фарма, Архангельское
67. Скрипт звонка специалисту: doctor-call-script.md — Patreon для медицины, 50/50, ГПХ

## В ПРОЦЕССЕ
- B2B аутрич: 20/68 писем (10 отправлены 27.05 + 10 готовы 28.05); follow-up Д3 = 30.05, Д7 = 03.06
- AliExpress Portals: площадка renovavia.ru на проверке
- Т-Банк 2 доп. счёта: открыть 28.05 через приложение
- Evening live test: регистрация пациента + родственник → полный платёжный флоу
- ЮKassa 3 тестовых платежа — нужно прогнать перед полной активацией
- MARKETPLACE-PLAN: Вайбериз приоритет #1 (чат-бот для пациентов 40-70 лет)
- Контент-план: 4 статьи сосуды — выход по воскресеньям (31.05, 07.06, 14.06, 21.06)
- Росстат websbor: ждём активацию аккаунта

## ЗАБЛОКИРОВАНО
- КЭП: идти в ФНС 28.05 (Рутокен + паспорт + СНИЛС + ИНН + выписка ЕГРЮЛ)
- Печать ООО: ЗАБРАНА 27.05 (круглая + угловая) ✓
- Уставной капитал 10 000₽: оплатить на р/с до 03.06 (для Сколково)
- Яндекс Маркет: нужен ОКВЭД 47.91.2 добавлен в ЕГРЮЛ
- partnership@tbank.ru МЁРТВ — использовать partner cabinet + d.d.trofimov@tbank.ru

## КЛЮЧЕВЫЕ РЕШЕНИЯ
- ЮKassa = основной эквайринг (карты 3.5% + СБП 0.5% + T-Pay + SberPay), Т-Банк = резерв + рассрочка
- ЮKassa vat_code=6 (УСН) — 0 вызывает «Invalid request parameter receipt.items[0].vat_code»
- Скрыть все врач-зависимые услуги пока клиники не подключатся
- Чеки ЮKassa auto (54-ФЗ) — не нужен CloudKassir; Т-Бизнес 1.5%/чек как backup
- Two-bank → One-bank: ТБанк 3 счёта (операционный + накопительный + целевой); Альфа-Банк отложен до роста оборота
- «Платёжная форма банка» — no PCI DSS
- Овердрафт ОТКЛОНЁН — не нужен на старте
- Долями отложена — Т-Рассрочки достаточно
- Т-Партнёрс SUB: ?sub1=site&sub2={page}&sub3={offer}
- B2B: 68 orgs, 3-4/день, follow-up Д0→Д3→Д7 (3 дня = повторное письмо ДА)
- Вайбериз = приоритет #1 маркетплейс — чат-бот для пациентов 40-70
- AliExpress Portals = партнёрка CPA до 11%, не продавец — без сертификации
- НЕ подключать МФО/займы офферы в Т-Партнёрс

## КРИТИЧЕСКИЕ ТЕХ. ДЕТАЛИ
- ЮKassa API: POST api.yookassa.ru/v3/payments, Basic auth (ShopID:SecretKey), Idempotence-Key header, JSON body
- ЮKassa vat_code=6 для УСН (НЕ 0) — 0 вызывает API ошибку
- pay.php: form-urlencoded работает ($_POST), JSON Content-Type: application/json НЕ парсится в $_POST
- callback.php: 4 ЮKassa события; НЕ обрабатывает payment_method.active пока
- callback.php: payment.waiting_for_capture → auto-capture
- Т-Банк Token: Password в массив как ключ 'Password', ksort, implode values — НЕ prepend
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
1. 28.05: МФЦ → подать уведомление Роспотребнадзор (выписка ЕГРЮЛ + распечатка)
2. 28.05: ФНС → получить КЭП (Рутокен + паспорт + СНИЛС + ИНН + выписка ЕГРЮЛ)
3. 28.05: Т-Банк приложение → открыть 2 доп. счёта (накопительный + целевой)
4. 28.05: Отправить 10 писем волна 2 (LETTERS-28MAY-2026.md)
5. 28.05: Оплатить уставной капитал 10 000₽ на р/с ООО
6. 29.05: Когда КЭП получен → подписать ЭДО с ЮKassa через Контур.Диадок
7. 29.05: Проверить AliExpress Portals — ответ по площадке
8. 29.05: Live test — регистрация пациента, полный платёжный флоу
9. 30.05: B2B follow-up Д3 для 10 орг (из LETTERS-27MAY-2026.md)
10. 30.05: Выложить blog-checkup-vessels.html на сервер
11. 03.06: B2B follow-up Д7 если Д3 без ответа
12. 03.06: Подать документы в Сколково
13. Когда AliExpress Portals одобрен → выбрать товары, интегрировать на equipment.html
14. Когда B2B партнёры ответят → разместить на сайте, добавить в каталог
15. Когда клиники подключатся → раскрыть pilot услуги (программы, консультации, B2B)
16. Добавить ОКВЭД 47.91.2 для Яндекс Маркет
17. Зарегистрировать Вайбериз → создать чат-бот для пациентов
18. Зарегистрировать Яндекс Маркет → продавать подписки как цифровые коды
19. Когда Т-Банк менеджер ответит → letter-tbank-full.txt
20. Когда Лимфатек ответит → letter-lymphatech-full.txt

## ФАЙЛЫ ДЛЯ СПРАВКИ
- pay.php — ЮKassa API (5 active + 5 pilot услуг, Basic auth, Idempotence-Key, receipt vat_code=6)
- callback.php — ЮKassa webhook (4 события, auto-capture, Google Sheet+n8n)
- success.html / fail.html — результаты оплаты
- .env — PROD: Т-Банк [TBANK_TERMINAL_KEY -- см. .env]/[TBANK_PASSWORD -- см. .env], ЮKassa [YOOKASSA_SHOP_ID -- см. .env]/[YOOKASSA_SECRET_KEY -- см. .env]
- .htaccess — блокировка .env/.md/.log/.db/payment.log
- catalog.html — 2 услуги (сертификат + профилактика), остальные скрыты
- pricing.html — 4 тарифа (бесплатно, поддержка, родственник, годовая), B2B скрыт
- doctors.html / patients.html — 8 партнёрских офферов
- terms.html — «платёжную систему RenovaVia»
- style.css v27, main.js v26, translations.js v6
- letter-lymphatech.txt — отправлено в info@lymphatech.ru
- letter-lymphatech-full.txt — полное КП для Лимфатек
- letter-tbank-manager.txt — Трофимову (обновлено)
- letter-tbank-full.txt — полное КП для Т-Банка
- LETTERS-27MAY-2026.md — 10 писем + follow-up Д3/Д7
- outreach-tracker-june-2026.csv — 68 orgs трекер (B2B партнёры)
- doctors-outreach-tracker.csv — 279 врачей трекер (79 Москва+МО)
- presentation-memo.html — памятка для встреч
- ustav-23.html — типовой устав №23 для PDF
- MARKETPLACE-PLAN.md — план Ozon/Яндекс Маркет/Вайбериз/AliExpress
- LETTERS-28MAY-2026.md — 10 писем волна 2 + follow-up Д3/Д7
- doctor-call-script.md — скрипт звонка специалисту (Patreon для медицины, 50/50, ГПХ)
- uvedomlenie-rospotrebnadzor.html — уведомление Роспотребнадзор (подача 28.05 в МФЦ)
- blog-checkup-vessels.html — обследования сосудов (локально + флешка, НЕ на сервере)
- blog-vessels-habits.html — 7 привычек для сосудов (локально + флешка, НЕ на сервере)
- blog-vessels-food.html — 10 продуктов для сосудов (локально + флешка, НЕ на сервере)
- vessels-checklist.html — годовой чеклист сосудов (локально + флешка, НЕ на сервере)
- skolkovo/ — 7 документов переписаны (project-description, founder-resume, product-roadmap, innovation, financial-model, presentation, checklist)
