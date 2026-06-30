# Последовательность работ — RenovaVia

## Статус: Documentation Release 0.1

---

### ✅ Сделано

| # | Задача | Статус | Документ |
|---|--------|--------|----------|
| 1 | Product Vision v1 | ✅ Done | `02_Product_Vision.md` |
| 2 | Product Vision v2 (расширенная) | ✅ Done | `Product_Vision_2.md` |
| 3 | CSRF fix (выход из кабинета) | ✅ Done | `auth.php`, `lib.php` |
| 4 | Навигация / логотип / кодировка | ✅ Done | `nav.html`, `nav.js`, стили |
| 5 | Email: ответ «Белой книге РФ» | ✅ Done | `email_whitebook_response.md` |
| 6 | Спецификация Паспорта восстановления | ✅ Done | `docs\003_Requirements\PV-002_Passport_Spec.md` |
| 7 | Паспорт восстановления: бэкенд (doPassport) + фронтенд (loadPassport) | ✅ Done | `recovery.php`, `me.php` |
| 8 | Баг-фикс: HTTP 500 (weight_kg в users) | ✅ Done | `recovery.php` |
| 9 | Прототип: видео YouTube на главную + карусель скриншотов | ✅ Done | `index.html`, `demo.html`, nginx CSP |
| 10 | Карусель: баг-фикс translateX (пустые слайды) | ✅ Done | `index.html` |
| 11 | Карусель: соразмерность видео (16:9) | ✅ Done | `index.html` |
| 12 | Скриншоты загружены (0–6), дубликат 5.jpg удалён | ✅ Done | `screenshots/` |
| 13 | GitHub репозиторий создан, код запушен | ✅ Done | https://github.com/Kastetlee/renovavia-app- |
| 14 | Ответ разработчику (стек, команда, вакансии) | ✅ Done | `_control/developer_response.md` |
| 15 | Категория «Фитнес-центры» на карте | ✅ Done | `rehab-centers.html` |
| 16 | Интеграция 3 фитнес-центров из Excel на карту | ✅ Done | `rehab-centers.html` |
| 17 | Интеграция всех 30+ организаций из Excel на карту | ✅ Done | `rehab-centers.html` |
| 18 | Новая категория «УЗИ» на карте (DocMed, MyMedicus, Гемотест) | ✅ Done | `rehab-centers.html` |

### 🔄 В работе

| # | Задача | Статус | Документ |
|---|--------|--------|----------|
| 19 | Поиск разработчика (fullstack PHP) | ✅ Done | Разработчик найден, согласился на проектную работу 20-30 ч/нед |

### 📋 Очередь

| # | Задача | Приоритет |
|---|--------|-----------|
| 1 | **Онбординг разработчика** — доступ к репозиторию, ревью кода, погружение в архитектуру | 🔴 High |
| 2 | **Рефакторинг recovery.php** — ООП, разделение на модули | 🔴 High |
| 3 | **Project Charter (PM-001)** — устав проекта | 🟡 Medium |
| 4 | **SRS** — Software Requirements Specification | 🟡 Medium |
| 5 | **Тесты** — PHPUnit / интеграционные тесты | 🟢 Low |
| 6 | **REST API Specification** — OpenAPI 3.1 | 🟢 Low |
| 7 | **Security Architecture** — Security by Design | 🟢 Low |
| 8 | **AI Module Design** — проектирование AI-модуля | 🟢 Low |

---

### Решения, которые нужны от вас

- [ ] Утвердить Product_Vision_2.md (или правим?)
- [ ] Дать доступ разработчику к репозиторию?
- [ ] Отправить письмо «Белой книге РФ» сейчас или правим?
- [ ] Выбрать следующий документ: Project Charter или SRS

---

### 📅 Запланировано

| Дата | Задача |
|------|--------|
| 2026-07-02 | Скриншоты кабинета (✅ сделаны, загружены 0–6) |
| 2026-07-02 | GitHub репозиторий (✅ создан) |
| TBD | Project Charter или SRS — утвердить следующий документ |
