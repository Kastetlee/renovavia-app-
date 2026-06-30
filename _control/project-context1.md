# Project Context — RenovaVia

## Stack
- **Backend:** PHP 8+ (без фреймворков, процедурный, `recovery.php`, `auth.php`, `lib.php`)
- **Frontend:** Vanilla JS, кастомный CSS (`style.css`)
- **Database:** MySQL (InnoDB)
- **Map:** Yandex Maps API 2.1
- **Hosting:** nginx, сервер `rv` (Ubuntu)

## Architecture decisions
- **Паспорт восстановления** — read-only dashboard на существующих данных из таблиц: `users`, `recovery_index`, `daily_missions`, `pressure_log`, `wellbeing_log`, `user_milestones`, `daily_stats`, `life_map`, `personal_goals`, `family_links`, `my_story`, `micro_victories`
- **doPassport()** — единый API-метод, возвращает все 15 разделов одним запросом (`recovery.php`)
- **loadPassport()** — рендеринг 15 разделов на `me.php`
- **`health.php`** — отдельная сущность (профиль здоровья), НЕ содержит 15 разделов
- **Файлы:** `recovery.php` — функция doPassport() (строки ~1336–1450), getRouteDetails()

## UI / Layout
- **Демо-кабинет:** двухколоночный layout на десктопе (видео слева, карусель скринштов справа), стек на мобиле
- **Видео-прототип:** YouTube (unlisted), ID: `D2WfsQ6UaoI`
- **Карусель:** flex + translateX(-100% × idx), пропорция 16:9 (соразмерна видео)
- **Скриншоты:** `screenshots/0.jpg`–`6.jpg`, контейнер `aspect-ratio:375/812` с `object-fit:cover`

## Security
- **CSRF-защита** — реализована (выход из кабинета, auth.php)
- **CSP:** `frame-src` включает `https://www.youtube.com`; `frame-ancestors 'none'` (защита от clickjacking)
- **2FA (TOTP)** — реализована в кабинете
- **X-Frame-Options: DENY** — удалён (конфликтовал с CSP)

## Git / Repository
- **Local repo:** `C:\site\renovavia\` (ветка `main`)
- **GitHub:** `https://github.com/Kastetlee/renovavia-app-`
- **Single commit:** `2026-06-30 — before AI changes` → потом серия правок через opencode
- **Remote origin:** `https://github.com/Kastetlee/renovavia-app-.git`

## Key data

### Организация
- **ООО «РеноваВиа»**
- ИНН 5029299978, КПП 502901001, ОГРН 1265000036905
- Адрес: 141021, Московская обл., г.о. Мытищи, г. Мытищи, ул. Благовещенская, д. 15, кв. 86
- Р/с: 40702810410002127836 в АО «ТБанк», БИК 044525974

### Сайт
- **Production:** https://renovavia.ru/
- **Nginx config:** `/etc/nginx/sites-enabled/renovavia`
- **Сервер:** `ssh rv`

### Контакты
- Телефон: 8-977-479-36-73
- Email: info@renovavia.ru
- Telegram: @renovavia

## Control files location
- `C:\site\renovavia\_control\01_sequence.md` — последовательность работ
- `C:\site\renovavia\_control\02_docs_status.md` — статус документов
- `C:\site\renovavia\_control\03_releases.md` — история релизов
- `C:\site\renovavia\_control\session-renovavia1.md` — лог сессии

## Screenshots
- `screenshots/0.jpg` — Главная страница приложения
- `screenshots/1.jpg` — Главный экран · Сегодня
- `screenshots/2.jpg` — Паспорт восстановления
- `screenshots/3.jpg` — Дневник здоровья
- `screenshots/4.jpg` — Дерево восстановления
- `screenshots/6.jpg` — Дополнительный экран

## Known bugs (fixed)
- HTTP 500: `weight_kg` отсутствовал в `users` (был только в `daily_stats`) — убран из SELECT
- Карусель: `translateX(100 × (j − idx)%)` не работала в flex-контейнере — исправлено на `−100 × idx%`
- Видео не грузилось: CSP `frame-src` не включал `www.youtube.com`

## Next up
1. Project Charter или SRS
2. Онбординг PHP-разработчика
3. Рефакторинг recovery.php (ООП)
4. Заполнить карту центров
