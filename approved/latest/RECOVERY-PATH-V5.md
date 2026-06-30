# RENOVA VIA RECOVERY PATH™
# ЦИФРОВАЯ СИСТЕМА МАРШРУТИЗАЦИИ ВОССТАНОВЛЕНИЯ ПОСЛЕ ИНСУЛЬТА
# Версия 5.0 — ФИНАЛЬНАЯ ПРОДУКТОВАЯ АРХИТЕКТУРА
# Зафиксирована как базовый документ проекта

---

# ОПРЕДЕЛЕНИЕ

**RenovaVia Recovery Path™** — цифровая система маршрутизации восстановления после инсульта.

```
Пациент видит путь
Родственник видит контроль
Специалист видит динамику
Система видит риски
═══════════════════════════════════════════
Все работают по одной карте восстановления
```

**Модель RenovaVia:**

```
Жизнь → Путь → Поддержка семьи → Прогресс → Новая жизнь
```

Другие: Статья → Упражнение → Контроль
RenovaVia: **Жизнь → Путь → Семья → Прогресс → Новая жизнь**

---

# ЮРИДИЧЕСКАЯ ОСНОВА

## Дисклеймер (обязательно на каждой странице платформы)

> **RenovaVia не заменяет консультацию врача и не оказывает медицинские услуги. Платформа предназначена для информационной поддержки, самоорганизации и сопровождения восстановления.**

## Разделение утверждений

| Тип | Пример | Где допустимо |
|-----|--------|---------------|
| Образовательное | «Контроль давления — важный фактор профилактики» | На платформе, с дисклеймером |
| Медицинская рекомендация | «Снижает риск инсульта на 40%» | **Запрещено** без клинических доказательств |
| Информационное | «Регулярная активность связана с улучшением кровообращения» | Допустимо, формулировка «связана с» |

## Правило формулировок

Вместо «снижает риск инсульта на 40%» → «Контроль давления — один из ключевых факторов профилактики повторного инсульта по данным медицинских исследований»

Вместо «помогает мозгу создавать новые связи» → «Регулярная активность связана с улучшением кровообращения и поддержанием когнитивных функций»

---

# ЧАСТЬ 0. ЧТО ИЗМЕНИЛОСЬ В ВЕРСИИ 5.0

| Было (v4) | Стало (v5) | Почему |
|-----------|-----------|--------|
| Цели + вехи + история, но нет большой жизненной цели | **Карта жизни** — «Вернуться к: прогулкам, рыбалке, работе...» | Пациент восстанавливается не ради давления — ради жизни |
| Индекс = одно число | + **Колесо восстановления** — 5 доменов по % | Специалисту и родственнику видна структура, слабые места |
| Индекс семьи = участие | + **Риск выгорания семьи** — еженедельный опрос | Выгорает не пациент — выгорает родственник |
| «Что делать сегодня» | + **План на неделю** — горизонт планирования | Сегодня = тактика. Неделя = стратегия |
| Нет ближайшей цели | **Следующий шаг** — «До уровня осталось 4 задания» | Важно понимать ближайшую цель |
| MVP один большой | **MVP 1.0 → 1.5 → 2.0** — поэтапный запуск | Ускоряет выход к пользователям |
| Медицинские формулировки | **Дисклеймер + правило формулировок** | Юридическая защита при масштабировании |
| Нет стратегии данных | **Анонимизированная база маршрутов** — главный актив будущего | Аналитическая ценность для партнёров, клиник, исследователей |

---

# ЧАСТЬ 1. КАРТА ЖИЗНИ

## 1.1. Принцип

Пациент восстанавливается не ради давления.
Он восстанавливается ради жизни.

Карта жизни = список того, к чему пациент хочет вернуться.

## 1.2. Визуал

```
── Моя карта жизни ──

Вернуться к:
☑ Самостоятельным прогулкам
☑ Поездкам на дачу
☐ Рыбалке
☐ Работе
☐ Вождению
☐ Путешествиям
☐ Игре с внуками на полу
☐ Приготовлению любимых блюд
```

## 1.3. Как формируется

При регистрации (после определения маршрута) пациенту предлагается:

> «К чему вы хотите вернуться? Выберите или добавьте своё»

Предустановленные варианты по маршрутам:

| Маршрут | Предустановленные варианты |
|---------|---------------------------|
| А Лёгкое | Прогулки, дача, хобби, работа, путешествия |
| Б Двигательное | Прогулки 30 мин, дача, вождение, рыбалка, танцы |
| В Речевое | Разговор с близкими, телефон, чтение вслух, работа |
| Г Когнитивное | Чтение, карта, планирование, работа, вождение |
| Д Комплексное | Все варианты из А-Г |

Пациент может добавить своё.

## 1.4. Связь с другими элементами

| Элемент | Связь |
|---------|-------|
| Вехи | Каждая веха = шаг к пункту карты жизни |
| Мои цели | Цель = декомпозиция пункта карты |
| Паспорт | Карта жизни — раздел паспорта |
| Семья | Родственник видит: «Константин хочет вернуться к рыбалке. Помогите ему.» |

## 1.5. Таблица БД

```sql
CREATE TABLE life_map (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_text VARCHAR(200) NOT NULL,
    is_predefined TINYINT(1) NOT NULL DEFAULT 1,
    is_checked TINYINT(1) NOT NULL DEFAULT 0,
    checked_at DATETIME DEFAULT NULL,
    route ENUM('all','A_light','B_motor','C_speech','D_cognitive','E_complex') NOT NULL DEFAULT 'all',
    sort_order TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 2. КОЛЕСО ВОССТАНОВЛЕНИЯ

## 2.1. Принцип

Индекс восстановления = одно число. Это хорошо для пациента.
Колесо восстановления = структура по доменам. Это хорошо для специалиста и родственника.

## 2.2. 5 доменов

| Домен | Что измеряет | Источник данных | Вес в индексе |
|-------|-------------|-----------------|---------------|
| 🏃 Движение | Прогулки, упражнения, активность | Миссии активности, дневник | 25% |
| 🗣 Речь | Коммуникация, артикуляция | Самоотметка + задания (маршрут В) | 15% |
| 🧠 Память | Когнитивные задания, ориентация | Самоотметка + задания (маршрут Г) | 15% |
| 😊 Настроение | Эмоциональное состояние | Дневник самочувствия | 15% |
| 🏠 Самостоятельность | Бытовые навыки, независимость | Вехи, Barthel | 30% |

## 2.3. Визуал

```
── Колесо восстановления ──

        Движение
         70%
      ╱         ╲
  Память         Речь
   80%           60%
    ╲           ╱
  Самостоятельность
      65%

     Настроение
       75%
```

### Для специалиста

```
── Профиль восстановления: Константин ──

Колесо:
🏃 Движение          ████████░░  70%
🗣 Речь              ██████░░░░  60%  ⚠ Слабое место
🧠 Память            ████████░░  80%
😊 Настроение        ███████░░░  75%
🏠 Самостоятельность ██████░░░░  65%

Рекомендация: обратить внимание на речевые упражнения.
Маршрут Б — речь вторична, но 60% ниже ожидаемого.
```

### Для родственника

```
── Колесо Константина ──

🏃 Движение    70% ✅
🗣 Речь        60% ⚠ Обратите внимание
🧠 Память      80% ✅
😊 Настроение  75% ✅
🏠 Самость     65% △

Специалист видит детали. Вы видите общую картину.
```

### Для пациента

Пациент видит **только Индекс восстановления** (одно число).
Колесо — для специалиста и родственника.

## 2.4. Цветовые зоны доменов

| % | Цвет | Значение |
|---|------|----------|
| 80-100 | Зелёный | Сильная сторона |
| 60-79 | Бирюзовый | Норма |
| 40-59 | Жёлтый | Внимание |
| 20-39 | Оранжевый | Слабое место |
| 0-19 | Красный | Критично |

## 2.5. Таблица БД

```sql
CREATE TABLE recovery_wheel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    movement TINYINT NOT NULL DEFAULT 0,
    speech TINYINT NOT NULL DEFAULT 0,
    memory TINYINT NOT NULL DEFAULT 0,
    mood TINYINT NOT NULL DEFAULT 0,
    independence TINYINT NOT NULL DEFAULT 0,
    UNIQUE KEY uk_user_date (user_id, date),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 3. РИСК ВЫГОРАНИЯ СЕМЬИ

## 3.1. Принцип

После инсульта часто выгорает не пациент — выгорает родственник.
Это то, чего нет почти нигде.

## 3.2. Еженедельный опрос

Раз в неделю (воскресенье вечер) родственнику:

| Вопрос | Варианты | Балл |
|--------|----------|------|
| Как вы себя чувствуете за эту неделю? | Отлично / Нормально / Устал(а) / Очень устал(а) | 4 / 3 / 2 / 1 |
| Как ваше настроение? | Хорошее / Спокойное / Тревожное / Тяжёлое | 4 / 3 / 2 / 1 |
| Как вы спали? | Хорошо / Нормально / Плохо / Очень плохо | 4 / 3 / 2 / 1 |
| Насколько тяжело помогать? | Легко / Нормально / Тяжело / Невыносимо | 4 / 3 / 2 / 1 |
| Хватает ли вам поддержки? | Полностью / Частично / Мало / Нет | 4 / 3 / 2 / 1 |

Максимум: 20 баллов.

## 3.3. Шкала выгорания

| Баллы | Уровень | Действие системы |
|-------|---------|------------------|
| 17-20 | Зелёный — всё хорошо | «Вы справляетесь. Вы сильны.» |
| 13-16 | Бирюзовый — есть усталость | «Вы много делаете. Не забывайте о себе.» |
| 9-12 | Жёлтый — выраженная усталость | «Вам тяжело. Это нормально. Вот ресурсы поддержки...» |
| 5-8 | Оранжевый — риск выгорания | «Похоже, вам нужна помощь. Рекомендуем обратиться к специалисту.» |
| 1-4 | Красный — выгорание | Красный флаг пациенту + рекомендации родственнику |

## 3.4. Визуал

### В кабинете родственника

```
── Ваше состояние ──

Балл самочувствия: 14/20
████████████████░░░░ 70%

✅ Настроение: спокойное
⚠ Сон: плохо на этой неделе
⚠ Нагрузка: тяжело

Елена, вы много делаете для Константина.
Но важно заботиться и о себе.
```

### Красный флаг пациенту (если родственник <9 баллов 2+ недели)

> «Ваша семья очень устаёт. Это нормально — забота требует сил. Если возможно, попросите помощи у других родственников или обратитесь к нашему списку ресурсов поддержки.»

## 3.5. Таблица БД

```sql
CREATE TABLE family_burnout (
    id INT AUTO_INCREMENT PRIMARY KEY,
    family_user_id INT NOT NULL,
    patient_user_id INT NOT NULL,
    week_start DATE NOT NULL,
    q1_feeling TINYINT NOT NULL,
    q2_mood TINYINT NOT NULL,
    q3_sleep TINYINT NOT NULL,
    q4_burden TINYINT NOT NULL,
    q5_support TINYINT NOT NULL,
    total TINYINT NOT NULL,
    level ENUM('green','teal','yellow','orange','red') NOT NULL,
    UNIQUE KEY uk_family_week (family_user_id, week_start),
    INDEX idx_patient (patient_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 4. ПЛАН НА НЕДЕЛЮ

## 4.1. Принцип

«Что делать сегодня» = тактика.
«План на неделю» = стратегия.

Горизонт планирования даёт ощущение контроля.

## 4.2. Визуал

```
── Неделя 8 ──

Цель недели:
✓ 5 прогулок (4/5)
✓ Давление 7 дней (5/7)
✓ 3 тренировки (2/3)
✓ Заполнить дневник каждый день (6/7)

Прогресс недели: 82%
████████████████░░░░

Вы почти выполнили план!
```

## 4.3. Как формируется

Автоматически на основе:
- Маршрута пациента
- Текущего уровня
- Миссий дня
- Целей пациента

Пациент может скорректировать план.

## 4.4. Связь с миссиями дня

Каждая миссия дня = часть плана на неделю.
Выполнил миссию → план недели обновился.

## 4.5. Таблица БД

```sql
CREATE TABLE weekly_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    week_number INT NOT NULL,
    week_start DATE NOT NULL,
    target_walks TINYINT DEFAULT NULL,
    target_pressure TINYINT DEFAULT NULL,
    target_exercises TINYINT DEFAULT NULL,
    target_diary TINYINT DEFAULT NULL,
    actual_walks TINYINT DEFAULT 0,
    actual_pressure TINYINT DEFAULT 0,
    actual_exercises TINYINT DEFAULT 0,
    actual_diary TINYINT DEFAULT 0,
    completion_pct TINYINT DEFAULT 0,
    UNIQUE KEY uk_user_week (user_id, week_number),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 5. СЛЕДУЮЩИЙ ШАГ

## 5.1. Принцип

Людям важно понимать ближайшую цель.
Не «через год» — а «что прямо сейчас».

## 5.2. Визуал

### На главном экране

```
── Следующий шаг ──

До уровня «Возвращение активности»
осталось выполнить 4 задания.

[Посмотреть требования →]
```

### Типы ближайших целей

| Тип | Пример |
|-----|--------|
| Переход уровня | «До уровня 3 осталось: 14 дней + 70% заданий + 1 босс» |
| Ближайшая веха | «Следующая веха: «Первый выход из дома» — осталось отметить» |
| Цель недели | «До выполнения плана недели: 1 прогулка + 1 дневник» |
| Личная цель | «До цели «Гулять 30 мин»: осталось 12 дней» |
| Карта жизни | «Ближайший пункт карты: «Поездка на дачу» — 60% готовности» |

## 5.3. Приоритет показа

1. Переход уровня (если близко — <5 заданий)
2. Ближайшая веха
3. План недели
4. Личная цель
5. Карта жизни

---

# ЧАСТЬ 6. ОБНОВЛЁННЫЙ ГЛАВНЫЙ ЭКРАН (v5)

### Пациент видит (Уровень 2, Маршрут Б)

```
┌──────────────────────────────────────────────────┐
│  Здравствуйте, Константин.                        │
│  День №42 · Маршрут: Двигательное 🦵              │
│                                                   │
│  ── Индекс восстановления ──                      │
│  72/100  ████████████████░░░░░░░░  ▲ +4          │
│                                                   │
│  ✅ Риск повторного инсульта: под контролем       │
│                                                   │
│  ☀ Сегодня давление лучше, чем неделю назад.     │
│                                                   │
│  ── Следующий шаг ──                              │
│  До уровня «Возвращение активности»               │
│  осталось выполнить 4 задания.                    │
│                                                   │
│  ── Что делать сегодня ──                         │
│  ✓ Измерить давление                              │
│     Зачем: контроль давления — ключевой фактор    │
│  ✓ Отметить самочувствие                          │
│     Зачем: вы и врач увидите реальный прогресс    │
│  □ Упражнения 15 мин                              │
│     Зачем: активность связана с улучшением        │
│  □ Прогулка 10 мин                                │
│     Зачем: даже 10 мин улучшают кровообращение    │
│  Осталось 2 действия.                             │
│                                                   │
│  ── Неделя 8 ──                                   │
│  ✓ 5 прогулок (4/5)  ✓ Давление 7д (5/7)        │
│  □ 3 тренировки (2/3)  □ Дневник (6/7)           │
│  Прогресс: 82%                                    │
│                                                   │
│  ── Мои цели ──                                   │
│  🚶 Гулять 30 минут        18/30 дней             │
│  🍳 Приготовить ужин сам   3/5 навыков            │
│                                                   │
│  ── Дерево ──                                     │
│  🌿 28 листьев · 4 ветки · 1 плод · 2 вехи ⭐    │
│                                                   │
│  ── Карта жизни ──                                │
│  ☑ Самостоятельные прогулки                       │
│  ☐ Поездки на дачу                               │
│  ☐ Рыбалка                                       │
│                                                   │
│  🔥 12 дней подряд                               │
│                                                   │
│  RenovaVia не заменяет консультацию врача.        │
└──────────────────────────────────────────────────┘
```

### Иерархия элементов (финальная v5)

| Приоритет | Элемент | Почему |
|-----------|---------|--------|
| 1 | Индекс восстановления | Одно число — всё понятно |
| 2 | Риск повторного инсульта | Главное, что волнует |
| 3 | Микропобеда | Мотивация прямо сейчас |
| 4 | **Следующий шаг** | Ближайшая цель |
| 5 | «Что делать сегодня» + Зачем | Конкретные действия со смыслом |
| 6 | **План на неделю** | Стратегический горизонт |
| 7 | Мои цели | Эмоциональная связь |
| 8 | Дерево + вехи | Визуальный прогресс |
| 9 | Карта жизни | Большая жизненная цель |
| 10 | Стрик | Привычка |

---

# ЧАСТЬ 7. MVP — ПОЭТАПНЫЙ ЗАПУСК

## MVP 1.0 — Ядро (4-6 недель)

| # | Компонент | Сложность |
|---|-----------|-----------|
| 1 | Регистрация + профиль пациента | Средняя |
| 2 | Определение маршрута (5 вопросов) | Низкая |
| 3 | Уровни 1-2 | Средняя |
| 4 | Дневник давления | Средняя |
| 5 | Дневник самочувствия | Низкая |
| 6 | Ежедневные миссии + «Что делать сегодня» + «Зачем» | Средняя |
| 7 | Индекс восстановления (0-100) | Средняя |
| 8 | Микропобеды | Низкая |
| 9 | Мои цели (предустановленные + свои) | Низкая |
| 10 | Моя история (авто + ручные записи) | Низкая |
| 11 | Семейный доступ (4 индикатора) | Средняя |
| 12 | Уведомления | Средняя |
| 13 | **Следующий шаг** (ближайшая цель) | Низкая |
| 14 | **План на неделю** | Низкая |
| 15 | **Карта жизни** (выбор + свой вариант) | Низкая |
| 16 | **Дисклеймер** на каждой странице | Низкая |

**Нет в MVP 1.0:** Дерево, вехи, паспорт, индекс семьи, выгорание семьи, красные флаги, колесо восстановления, боссы рисков, шкалы, графики, оплата.

## MVP 1.5 — Визуализация и безопасность (4-6 недель после MVP 1.0)

| # | Компонент |
|---|-----------|
| 1 | Дерево восстановления (листья, плоды, серебристые вехи) |
| 2 | Система вех (самоотметка пациента) |
| 3 | Паспорт восстановления |
| 4 | Индекс семьи (0-100) |
| 5 | Риск выгорания семьи (еженедельный опрос) |
| 6 | Красные флаги (6 шт для MVP) |
| 7 | Колесо восстановления (для специалиста/родственника) |
| 8 | Боссы рисков (4 шт для MVP) |
| 9 | Капсула времени |
| 10 | Выбор тарифа + оплата |

## MVP 2.0 — Полная система (6-8 недель после MVP 1.5)

| # | Компонент |
|---|-----------|
| 1 | Уровни 3-4 полные |
| 2 | Barthel, PHQ-9, MoCA |
| 3 | Трекер восстановления (4 домена) |
| 4 | Специфика по маршрутам (А-Д) |
| 5 | Графики 7/30/90 дней |
| 6 | Все 6 боссов рисков |
| 7 | Все 13 красных флагов |
| 8 | Контрольная панель семьи (полная аналитика) |
| 9 | Комментарии специалиста |
| 10 | Уровень 5 |

## MVP 3.0 — Сообщество

- Публичные «Мои истории»
- Клуб RenovaVia
- Наставничество
- Тариф «Сопровождение»

---

# ЧАСТЬ 8. ПОЛНЫЙ SQL (ВСЕ ТАБЛИЦЫ v5)

## Таблицы MVP 1.0

```sql
-- Пользователи (существующая таблица, расширить)
ALTER TABLE users ADD COLUMN route ENUM('A_light','B_motor','C_speech','D_cognitive','E_complex') DEFAULT NULL AFTER role;
ALTER TABLE users ADD COLUMN current_level TINYINT NOT NULL DEFAULT 1 AFTER route;
ALTER TABLE users ADD COLUMN day_number INT NOT NULL DEFAULT 1 AFTER current_level;
ALTER TABLE users ADD COLUMN streak_days INT NOT NULL DEFAULT 0 AFTER day_number;
ALTER TABLE users ADD COLUMN is_family TINYINT(1) NOT NULL DEFAULT 0 AFTER streak_days;
ALTER TABLE users ADD COLUMN linked_patient_id INT DEFAULT NULL AFTER is_family;

-- Дневник давления
CREATE TABLE pressure_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    systolic SMALLINT NOT NULL,
    diastolic SMALLINT NOT NULL,
    pulse SMALLINT DEFAULT NULL,
    measured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    note VARCHAR(200) DEFAULT NULL,
    INDEX idx_user_date (user_id, measured_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Дневник самочувствия
CREATE TABLE wellbeing_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    mood TINYINT NOT NULL COMMENT '1-5',
    energy TINYINT NOT NULL COMMENT '1-5',
    sleep_quality TINYINT NOT NULL COMMENT '1-5',
    note VARCHAR(200) DEFAULT NULL,
    logged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_date (user_id, logged_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ежедневные миссии
CREATE TABLE daily_missions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    mission_type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    why_text VARCHAR(300) NOT NULL,
    is_done TINYINT(1) NOT NULL DEFAULT 0,
    done_at DATETIME DEFAULT NULL,
    UNIQUE KEY uk_user_date_type (user_id, date, mission_type),
    INDEX idx_user_date (user_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- «Зачем» для миссий
CREATE TABLE mission_whys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mission_type VARCHAR(50) NOT NULL UNIQUE,
    why_text VARCHAR(300) NOT NULL,
    route ENUM('all','A_light','B_motor','C_speech','D_cognitive','E_complex') NOT NULL DEFAULT 'all',
    level_min TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Индекс восстановления
CREATE TABLE recovery_index (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    total TINYINT NOT NULL,
    pressure_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    activity_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    diary_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    mood_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    missions_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    UNIQUE KEY uk_user_date (user_id, date),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Микропобеды
CREATE TABLE micro_victories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    text VARCHAR(300) NOT NULL,
    icon VARCHAR(10) NOT NULL DEFAULT '☀️',
    UNIQUE KEY uk_user_date (user_id, date),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Личные цели
CREATE TABLE personal_goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    icon VARCHAR(10) NOT NULL DEFAULT '🎯',
    title VARCHAR(200) NOT NULL,
    target_value INT NOT NULL DEFAULT 100,
    current_value INT NOT NULL DEFAULT 0,
    unit VARCHAR(50) NOT NULL DEFAULT 'дней',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Моя история
CREATE TABLE my_story (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    entry_type ENUM('auto_level','auto_achievement','auto_milestone','auto_capsule','manual') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    icon VARCHAR(10) DEFAULT NULL,
    day_number INT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_day (user_id, day_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Карта жизни
CREATE TABLE life_map (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    item_text VARCHAR(200) NOT NULL,
    is_predefined TINYINT(1) NOT NULL DEFAULT 1,
    is_checked TINYINT(1) NOT NULL DEFAULT 0,
    checked_at DATETIME DEFAULT NULL,
    route ENUM('all','A_light','B_motor','C_speech','D_cognitive','E_complex') NOT NULL DEFAULT 'all',
    sort_order TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- План на неделю
CREATE TABLE weekly_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    week_number INT NOT NULL,
    week_start DATE NOT NULL,
    target_walks TINYINT DEFAULT NULL,
    target_pressure TINYINT DEFAULT NULL,
    target_exercises TINYINT DEFAULT NULL,
    target_diary TINYINT DEFAULT NULL,
    actual_walks TINYINT DEFAULT 0,
    actual_pressure TINYINT DEFAULT 0,
    actual_exercises TINYINT DEFAULT 0,
    actual_diary TINYINT DEFAULT 0,
    completion_pct TINYINT DEFAULT 0,
    UNIQUE KEY uk_user_week (user_id, week_number),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Семейный доступ
CREATE TABLE family_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    family_user_id INT NOT NULL,
    patient_user_id INT NOT NULL,
    relation VARCHAR(50) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_family_patient (family_user_id, patient_user_id),
    INDEX idx_patient (patient_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Уведомления
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_unread (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## Таблицы MVP 1.5

```sql
-- Дерево восстановления
CREATE TABLE recovery_tree (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    leaves INT NOT NULL DEFAULT 0,
    branches INT NOT NULL DEFAULT 0,
    fruits INT NOT NULL DEFAULT 0,
    silver_leaves INT NOT NULL DEFAULT 0 COMMENT 'вехи',
    stage ENUM('sprout','branches','crown','fruits','mighty') NOT NULL DEFAULT 'sprout',
    UNIQUE KEY uk_user_date (user_id, date),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Вехи жизни
CREATE TABLE milestones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    milestone_key VARCHAR(50) NOT NULL,
    level TINYINT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    is_auto TINYINT(1) NOT NULL DEFAULT 0,
    reached_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_key (user_id, milestone_key),
    INDEX idx_user (user_id),
    INDEX idx_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Паспорт восстановления (view, не отдельная таблица — данные из других таблиц)

-- Индекс семьи
CREATE TABLE family_index (
    id INT AUTO_INCREMENT PRIMARY KEY,
    family_user_id INT NOT NULL,
    patient_user_id INT NOT NULL,
    date DATE NOT NULL,
    total TINYINT NOT NULL,
    missions_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    activity_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    flags_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    summary_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    UNIQUE KEY uk_family_date (family_user_id, date),
    INDEX idx_patient (patient_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Риск выгорания семьи
CREATE TABLE family_burnout (
    id INT AUTO_INCREMENT PRIMARY KEY,
    family_user_id INT NOT NULL,
    patient_user_id INT NOT NULL,
    week_start DATE NOT NULL,
    q1_feeling TINYINT NOT NULL,
    q2_mood TINYINT NOT NULL,
    q3_sleep TINYINT NOT NULL,
    q4_burden TINYINT NOT NULL,
    q5_support TINYINT NOT NULL,
    total TINYINT NOT NULL,
    level ENUM('green','teal','yellow','orange','red') NOT NULL,
    UNIQUE KEY uk_family_week (family_user_id, week_start),
    INDEX idx_patient (patient_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Красные флаги
CREATE TABLE red_flags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    flag_type VARCHAR(50) NOT NULL,
    severity ENUM('attention','alarm','critical') NOT NULL,
    message VARCHAR(300) NOT NULL,
    is_resolved TINYINT(1) NOT NULL DEFAULT 0,
    resolved_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_unresolved (user_id, is_resolved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Колесо восстановления
CREATE TABLE recovery_wheel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    movement TINYINT NOT NULL DEFAULT 0,
    speech TINYINT NOT NULL DEFAULT 0,
    memory TINYINT NOT NULL DEFAULT 0,
    mood TINYINT NOT NULL DEFAULT 0,
    independence TINYINT NOT NULL DEFAULT 0,
    UNIQUE KEY uk_user_date (user_id, date),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Капсула времени
CREATE TABLE time_capsule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    day_number INT NOT NULL,
    question VARCHAR(300) NOT NULL,
    answer TEXT NOT NULL,
    trigger_type ENUM('monthly','level_up','return') NOT NULL DEFAULT 'monthly',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_day (user_id, day_number),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Жизненные достижения
CREATE TABLE achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    achievement_key VARCHAR(50) NOT NULL,
    level TINYINT NOT NULL,
    title VARCHAR(200) NOT NULL,
    icon VARCHAR(10) DEFAULT NULL,
    reached_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_key (user_id, achievement_key),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Боссы рисков
CREATE TABLE bosses_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    boss_key VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    progress_pct TINYINT NOT NULL DEFAULT 0,
    is_defeated TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_boss (user_id, boss_key),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Тарифы/подписки
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan ENUM('free','protect','recovery','accompany') NOT NULL DEFAULT 'free',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 9. АКТИВ БУДУЩЕГО — БАЗА МАРШРУТОВ

## 9.1. Принцип

Через 1-2 года главный актив RenovaVia — не сайт, не статьи, не приложение.
А **база анонимизированных маршрутов восстановления**.

## 9.2. Пример данных

```
10 000 пациентов
Возраст 55-65
Маршрут: Двигательное восстановление

Среднее достижение вехи:
  Первый выход из дома — день 34
  Самостоятельная прогулка — день 58
  Поход в магазин — день 89
  Возвращение к хобби — день 142
```

## 9.3. Ценность

| Для кого | Что даёт база |
|----------|---------------|
| Клиники | Нормативы восстановления по маршрутам |
| Исследователи | Данные для публикаций |
| Партнёры | Обоснование эффективности |
| Страховые | Оценка рисков и сроков |
| Пациенты | «Люди с вашим маршрутом обычно достигают этой вехи на день 34» |

## 9.4. Юридические основы

- Все данные анонимизированы
- 152-ФЗ: пациент даёт согласие на обработку ПД при регистрации
- Отдельное согласие на использование анонимизированных данных в исследованиях
- ФЗ-168: все интерфейсы и отчёты на русском языке

---

# ЧАСТЬ 10. ФОРМУЛИРОВКИ «ЗАЧЕМ» (с корректировкой)

| Миссия | Было (v4) | Стало (v5) |
|--------|-----------|-----------|
| Измерить давление | «Снижает риск повторного инсульта на 40%» | «Контроль давления — ключевой фактор профилактики повторного инсульта» |
| Отметить самочувствие | «Вы и врач увидите реальный прогресс» | «Вы и врач увидите реальный прогресс, а не догадки» |
| Упражнения | «Помогает мозгу создавать новые связи» | «Регулярная активность связана с улучшением кровообращения и поддержанием функций» |
| Прогулка | «Улучшает кровообращение мозга» | «Даже 10 минут ходьбы связаны с улучшением кровообращения» |
| Вода | «Снижает вязкость крови» | «Достаток воды — важный фактор поддержания нормальной вязкости крови» |
| Лекарства | «Главный триггер повторного инсульта» | «Регулярный приём препаратов — один из ключевых факторов профилактики» |
| Дневник | «Без записей путь не виден» | «Дневник — ваша карта. Без записей путь не виден» (остаётся — не медицинское) |

---

# ЧАСТЬ 11. ПРИОРИТЕТ РАЗРАБОТКИ (ФИНАЛЬНЫЙ)

## MVP 1.0 — 16 компонентов (4-6 недель)

```
1.  Регистрация + профиль + маршрут
2.  Уровни 1-2
3.  Дневник давления
4.  Дневник самочувствия
5.  Ежедневные миссии + «Что делать сегодня» + «Зачем»
6.  Индекс восстановления
7.  Микропобеды
8.  Мои цели
9.  Моя история
10. Карта жизни
11. План на неделю
12. Следующий шаг
13. Семейный доступ (4 индикатора)
14. Уведомления
15. Дисклеймер на каждой странице
16. Тариф «Защита» (бесплатный старт)
```

## MVP 1.5 — 10 компонентов (4-6 недель)

```
1.  Дерево восстановления
2.  Вехи жизни
3.  Паспорт восстановления
4.  Индекс семьи
5.  Риск выгорания семьи
6.  Красные флаги (6 шт)
7.  Колесо восстановления
8.  Боссы рисков (4 шт)
9.  Капсула времени
10. Тариф «Восстановление» + оплата
```

## MVP 2.0 — 10 компонентов (6-8 недель)

```
1.  Уровни 3-4
2.  Barthel / PHQ-9 / MoCA
3.  Трекер восстановления
4.  Специфика маршрутов А-Д
5.  Графики 7/30/90
6.  Все боссы (6 шт)
7.  Все красные флаги (13 шт)
8.  Полная панель семьи
9.  Комментарии специалиста
10. Уровень 5
```

---

# ЧАСТЬ 12. ДОРОЖНАЯ КАРТА ПРОЕКТА

## Этап 1: Прототип интерфейса (2 недели)
- Wireframes всех экранов MVP 1.0
- Пользовательские сценарии
- Тестирование на 2-3 людях 55+

## Этап 2: MVP 1.0 (4-6 недель)
- Разработка всех 16 компонентов
- Деплой
- Регистрация первых пользователей

## Этап 3: 10-20 реальных пациентов (4 недели)
- Приглашение пациентов через партнёров
- Сбор обратной связи
- Исправление критических проблем

## Этап 4: Сбор обратной связи + MVP 1.5 (4-6 недель)
- Анализ использования
- MVP 1.5 — дерево, вехи, паспорт, семья, флаги
- Расширение до 50-100 пациентов

## Этап 5: Новые функции только по данным
- Если данные показывают необходимость — добавляем
- MVP 2.0 только когда MVP 1.5 стабильно работает

---

# ЧАСТЬ 13. ФОРМУЛА БРЕНДА

**RenovaVia Recovery Path™**

```
Пациент видит путь
Родственник видит контроль
Специалист видит динамику
Система видит риски
```

Размещается:
- На главной странице
- В презентациях
- В партнёрских материалах
- В инвестиционной презентации
- Во флагмане

---

*Версия 5.0 зафиксирована как базовый документ проекта.*
*Дальнейшие изменения — только по результатам обратной связи от реальных пользователей.*
