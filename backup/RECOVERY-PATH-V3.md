# RENOVA VIA RECOVERY PATH™
# ЦИФРОВОЙ МАРШРУТ ВОССТАНОВЛЕНИЯ ПОСЛЕ ИНСУЛЬТА
# Версия 3.0 — Идеальная модель
# Для PDF — изучение, доработка, деплой

---

# ОФИЦИАЛЬНАЯ МЕТОДОЛОГИЯ

**RenovaVia Recovery Path™** — цифровой маршрут восстановления после инсульта.

Основана на формуле:

```
Пациент видит путь → Родственник видит контроль → Специалист видит динамику → Система видит риски
═══════════════════════════════════════════════════════════════════════════════
Все работают по одной карте восстановления
```

Это не сайт с упражнениями. Это продукт федерального уровня.
Потенциально показываем партнёрам, реабилитационным центрам и инвесторам.

---

# ЧАСТЬ 0. ЧТО ИЗМЕНИЛОСЬ В ВЕРСИИ 3.0

| Было (v2) | Стало (v3) | Почему |
|-----------|-----------|--------|
| 15 показателей на экране | **Индекс восстановления RenovaVia** (1 число 0-100) | Пациент сразу понимает своё состояние |
| Достижения — только долгие | + **Микропобеды** (ежедневные) | «Сегодня давление лучше, чем неделю назад» — моментальная мотивация |
| Миссии — просто список | **«Что делать сегодня?»** — отдельный блок с остатком | Не заставлять думать. «Осталось 2 действия» |
| Только системные цели | + **«Мои цели»** — личные | «Хочу гулять 30 минут» — эмоциональная связь |
| Нет истории пути | + **«Моя история»** — хроника вех | Через год открывает и видит весь путь |
| AI в этапе 4 | AI убран из ближайших этапов | Сначала идеально сделать базу, потом AI |

---

# ЧАСТЬ 1. ИНДЕКС ВОССТАНОВЛЕНИЯ RENOVA VIA

## 1.1. Принцип

Не показывать пациенту 15 показателей. Показывать **один**.

```
Индекс восстановления: 72/100
```

Пациент видит: 72. Вчера было 68. Он растёт.
Не нужно понимать давление, активность, настроение отдельно.
Одно число — всё понятно.

## 1.2. Формула

Индекс = взвешенная сумма 5 компонентов:

| Компонент | Вес | Источник | Макс. баллов |
|-----------|-----|----------|-------------|
| Контроль давления | 30% | diary_pressure: % дней <140/90 за 30 дней | 30 |
| Активность | 25% | daily_missions: % выполнения за 14 дней | 25 |
| Дневник | 15% | diary_wellbeing + diary_pressure: % дней с записями за 14 дней | 15 |
| Настроение | 15% | diary_wellbeing: средний rating за 14 дней, шкала 1-5 → 0-15 | 15 |
| Выполнение миссий | 15% | daily_missions: средний % выполнения за 14 дней | 15 |
| **Итого** | **100%** | | **100** |

## 1.3. Расчёт каждого компонента

### Контроль давления (0-30)

```
days_in_range = количество дней за 30 с давлением <140/90
pressure_score = (days_in_range / 30) × 30
```

Пример: 24 из 30 дней в норме → (24/30) × 30 = **24 балла**

### Активность (0-25)

```
active_days = количество дней за 14 с ≥1 миссией
activity_score = (active_days / 14) × 25
```

Пример: 12 из 14 дней активен → (12/14) × 25 = **21 балл**

### Дневник (0-15)

```
diary_days = количество дней за 14 с ≥1 записью (давление ИЛИ самочувствие)
diary_score = (diary_days / 14) × 15
```

Пример: 13 из 14 дней → (13/14) × 15 = **14 баллов**

### Настроение (0-15)

```
avg_mood = средний rating (1-5) за 14 дней из diary_wellbeing
mood_score = ((avg_mood - 1) / 4) × 15
```

Пример: среднее 3.8 → ((3.8-1)/4) × 15 = **10.5 баллов**

### Выполнение миссий (0-15)

```
avg_completion = средний % выполнения миссий за 14 дней
mission_score = (avg_completion / 100) × 15
```

Пример: среднее 82% → (82/100) × 15 = **12.3 балла**

### Итого для примера

```
24 + 21 + 14 + 10.5 + 12.3 = 81.8 → округляем → 82/100
```

## 1.4. Как отображается

### На главном экране

```
Индекс восстановления: 72

██████████████░░░░░░░░ 72%

▲ +4 за неделю
```

Стрелка ▲ или ▼ + изменение за неделю. Пациент видит тренд, не только число.

### Цветовые зоны

| Диапазон | Цвет | Значение | Комментарий |
|----------|------|----------|-------------|
| 80-100 | Зелёный | Отлично | «Вы в отличной форме. Продолжайте!» |
| 60-79 | Бирюзовый | Хорошо | «Хороший прогресс. Есть куда расти.» |
| 40-59 | Жёлтый | Внимание | «Есть моменты, требующие внимания.» |
| 20-39 | Оранжевый | Слабо | «Рекомендуется активнее вести дневник.» |
| 0-19 | Красный | Критично | Красный флаг 🚨 — связаться с врачом |

### Детализация (по нажатию)

```
Индекс восстановления: 72

Контроль давления  ████████░░  24/30
Активность          ████████░░  21/25
Дневник             █████████░  14/15
Настроение          ███████░░░  10/15
Миссии              ████████░░  12/15
```

## 1.5. Когда пересчитывается

- **Автоматически**: каждый день в 00:00 (cron)
- **При записи**: после каждого нового замера/миссии — мгновенное обновление дня
- **Не пересчитывается**: при просмотре (только при новом данных)

## 1.6. Таблица БД

```sql
CREATE TABLE recovery_index (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    total TINYINT NOT NULL,
    pressure_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    activity_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    diary_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    mood_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    mission_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    week_delta SMALLINT NOT NULL DEFAULT 0,
    UNIQUE KEY uk_user_date (user_id, date),
    INDEX idx_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 2. МИКРОПОБЕДЫ

## 2.1. Принцип

Достижения — это долгие вехи (7 дней, 30 дней, месяц). Но каждый день нужны маленькие подтверждения: «то, что вы сделали сегодня — важно».

Микропобеда — короткое сообщение, которое появляется после выполнения миссии или при входе. Генерируется автоматически на основе данных.

## 2.2. Примеры микропобед

| Условие | Микропобеда |
|---------|-------------|
| Все миссии выполнены сегодня | «Сегодня вы выполнили все задания. Это уже 5 дней движения вперёд!» |
| Давление лучше, чем неделю назад | «Сегодня давление лучше, чем неделю назад. Вы контролируете ситуацию.» |
| Стрик ≥3 | «3 дня подряд! Вы не сдаётесь.» |
| Впервые за неделю настроение ≥4 | «Ваше настроение сегодня — хорошее. Это тоже победа.» |
| Barthel вырос на 5+ пунктов | «Ваши бытовые навыки улучшаются. Вы возвращаете себя.» |
| Побеждён босс риска | «Босс „Высокое давление" побеждён! Вы защитили себя.» |
| Вернулся после пропуска | «С возвращением! Ваш путь на месте. Дерево ждёт.» |
| Индекс вырос на 5+ за неделю | «Индекс восстановления вырос на 5 пунктов. Вы двигаетесь вперёд.» |
| Первая прогулка ≥10 мин | «Первая прогулка 10 минут. Каждый шаг — шаг к восстановлению.» |
| 100 XP за сегодня | «Сегодня вы заработали 100 очков. Прекрасный день!» |
| Давление <130/80 (оптимум) | «Давление не просто в норме — в оптимуме! Так держать.» |
| 7 дней без курения | «7 дней без курения. Ваши сосуды говорят спасибо.» |
| Сон ≥8 часов | «Хороший сон — основа восстановления. Вы спали 8+ часов.» |

## 2.3. Как отображается

После выполнения миссии:

```
✓ Упражнения ЛФК выполнены

🎉 Микропобеда:
3 дня подряд! Вы не сдаётесь.
```

При входе (если есть свежая):

```
Здравствуйте, Константин.

☀ Сегодня давление лучше, чем неделю назад.
  Вы контролируете ситуацию.
```

## 2.4. Правила

- Максимум **1 микропобеда за вход** (самая актуальная)
- Не повторять одну и ту же 2 дня подряд
- Приоритет: красные флаги > микропобеды (если есть флаг — показываем флаг, не победу)
- Тон: поддерживающий, не навязчивый

## 2.5. Таблица БД

```sql
CREATE TABLE micro_victories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    victory_key VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    shown_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dismissed_at DATETIME DEFAULT NULL,
    UNIQUE KEY uk_user_key_date (user_id, victory_key, DATE(shown_at)),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 3. «ЧТО ДЕЛАТЬ СЕГОДНЯ?»

## 3.1. Принцип

Не заставлять человека думать, что ему делать.
Отдельный блок на главном экране — сразу понятно.

## 3.2. Визуал

```
── Что делать сегодня ──

✓ Измерить давление      (132/84 ✅)
✓ Отметить самочувствие   (хорошее ✅)
□ Выполнить упражнения    15 мин
□ Прогулка                10 мин

Осталось 2 действия.
```

## 3.3. Отличие от «Миссии дня»

Миссии дня — полный список (5 шт).
«Что делать сегодня» — **только невыполненные**, с конкретными рекомендациями.

Если всё выполнено:

```
── Сегодня ──

✓ Все задания выполнены! 🎉

Завтра: измерить давление утром и вечером,
выполнить упражнения, прогуляться 10 минут.
```

---

# ЧАСТЬ 4. «МОИ ЦЕЛИ»

## 4.1. Принцип

Системные цели (недельные, долгосрочные) — хорошо.
Но личные цели — **эмоциональная связь** с платформой.

«Хочу гулять 30 минут» — это не системная цель.
Это мечта пациента. И платформа помогает её достичь.

## 4.2. Примеры личных целей

| Цель | Тип отслеживания | Прогресс |
|------|-----------------|----------|
| Хочу гулять 30 минут | Прогулка ≥30 мин | 18 из 30 дней |
| Хочу самостоятельно ходить в магазин | Barthel ≥80 + прогулка без помощи | 0/1 (Barthel 65) |
| Хочу вернуться к вождению | Врач разрешил + активность ≥80% | В обсуждении с врачом |
| Хочу играть с внуком на полу | Упражнения на баланс + самостоятельность | 40% |
| Хочу приготовить ужин сам | Бытовые навыки в Barthel | 3 из 5 пунктов |

## 4.3. Визуал

```
── Мои цели ──

🚶 Хочу гулять 30 минут
   ████████████████░░░░ 18/30 дней
   Ещё 12 дней — и цель достигнута!

🍳 Хочу приготовить ужин сам
   ████████░░░░░░░░░░░░ 3/5 бытовых навыков
   Осталось: одевание, подъём по лестнице

[+ Добавить цель]
```

## 4.4. Предустановленные цели (по маршруту)

| Маршрут | Предустановленные цели |
|---------|----------------------|
| А Лёгкое | «Давление в оптимуме 30 дней», «Вернуться к работе» |
| Б Двигательное | «Хочу гулять 30 минут», «Хочу подняться по лестнице», «Хочу ходить без помощи» |
| В Речевое | «Хочу произнести имя внука», «Хочу прочитать страницу», «Хочу заказать в кафе» |
| Г Когнитивное | «Хочу запомнить 5 предметов», «Хочу назвать дату без подсказки», «Хочу приготовить по рецепту» |
| Д Комплексное | «Хочу улыбаться каждый день», «Хочу пройтись 10 минут», «Хочу сказать спасибо» |

Пациент может добавить **свои** цели сверх предустановленных.

## 4.5. Таблица БД

```sql
CREATE TABLE personal_goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    goal_text VARCHAR(200) NOT NULL,
    goal_type ENUM('walking','self_care','speech','memory','social','custom') NOT NULL DEFAULT 'custom',
    target_value INT DEFAULT NULL,
    current_value INT NOT NULL DEFAULT 0,
    unit VARCHAR(30) DEFAULT NULL,
    deadline DATE DEFAULT NULL,
    achieved_at DATETIME DEFAULT NULL,
    is_preset TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_achieved (achieved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 5. «МОЯ ИСТОРИЯ»

## 5.1. Принцип

Через год пациент открывает хронику и видит весь путь.
«Сегодня впервые прошёл 300 метров.»
«Сегодня впервые поднялся по лестнице.»
«Сегодня самостоятельно вышел на улицу.»

Это не дневник (цифры). Это **хроника вех** (события).

## 5.2. Что попадает в историю

| Источник | Что записывается |
|----------|-----------------|
| Автоматически | Каждое жизненное достижение |
| Автоматически | Каждый переход на новый уровень |
| Автоматически | Каждый побеждённый босс |
| Автоматически | Каждая достигнутая личная цель |
| Вручную | Пациент записывает: «Впервые прошёл 300 м» |
| Вручную | Пациент записывает: «Самостоятельно вышел на улицу» |
| Вручную | Пациент записывает: «Первый раз приготовил ужин» |

## 5.3. Визуал

```
── Моя история ──

🌲 Сегодня — День 365
   «Год нового маршрута»
   Индекс: 82 → 89

🌳 День 180
   Переход на Уровень 5
   «Независимость достигнута»
   
🌳 День 90
   Впервые прошёл 1000 шагов
   «Я иду. Сам.»

🌿 День 30
   «Месяц под контролем»
   Давление стабильно 30 дней

🌱 День 1
   «Первый день на пути»
   Начало маршрута Б — Двигательное

── Записать веху ──
[Сегодня я впервые...          ]
[Записать]
```

## 5.4. Связь с деревом

Каждая веха в «Моей истории» = новый элемент на дереве:
- Достижение → золотой плод
- Переход уровня → ствол утолщается
- Личная цель → цветок на ветке
- Ручная веха → серебристый лист

Через год дерево = визуальная версия «Моей истории».

## 5.5. Таблица БД

```sql
CREATE TABLE my_story (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    entry_date DATE NOT NULL,
    entry_type ENUM('achievement','level_up','boss_defeated','goal_reached','personal') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    is_auto TINYINT(1) NOT NULL DEFAULT 1,
    tree_element VARCHAR(30) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_date (user_id, entry_date DESC),
    INDEX idx_type (entry_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 6. ОБНОВЛЁННЫЙ ГЛАВНЫЙ ЭКРАН

### Пациент видит (Уровень 2, Маршрут Б)

```
┌──────────────────────────────────────────────────┐
│  Здравствуйте, Константин.                        │
│  День №42 · Маршрут: Двигательное 🦵              │
│                                                   │
│  ── Индекс восстановления ──                      │
│                                                   │
│  72/100                                           │
│  ████████████████░░░░░░░░  ▲ +4 за неделю         │
│                                                   │
│  ── Риск повторного инсульта ──                   │
│  Под контролем ✅                                 │
│                                                   │
│  ☀ Сегодня давление лучше, чем неделю назад.     │
│    Вы контролируете ситуацию.                     │
│                                                   │
│  ── Что делать сегодня ──                         │
│  ✓ Измерить давление (132/84)                     │
│  ✓ Отметить самочувствие (хорошее)                │
│  □ Выполнить упражнения 15 мин                    │
│  □ Прогулка 10 мин                                │
│  Осталось 2 действия.                             │
│                                                   │
│  ── Мои цели ──                                   │
│  🚶 Хочу гулять 30 минут         18/30 дней       │
│  🍳 Хочу приготовить ужин сам    3/5 навыков      │
│                                                   │
│  ── Дерево ──                                     │
│  🌿 28 листьев · 4 ветки · 1 плод                 │
│                                                   │
│  ── До ближайшего достижения ──                   │
│  «Месяц под контролем» — осталось 3 дня           │
│                                                   │
│  ── Боссы рисков ──                               │
│  ⚠ Высокое давление  ██████░░░░ 60%              │
│  ⚠ Малоподвижность   ███████░░░ 70%              │
│                                                   │
│  Очки: 245 · Дней подряд: 12                     │
└──────────────────────────────────────────────────┘
```

### Иерархия элементов на экране (сверху вниз)

| Приоритет | Элемент | Почему |
|-----------|---------|--------|
| 1 | Индекс восстановления | Одно число — всё понятно |
| 2 | Риск повторного инсульта | Главное, что волнует пациента |
| 3 | Микропобеда | Мотивация прямо сейчас |
| 4 | «Что делать сегодня» | Конкретные действия, не думать |
| 5 | Мои цели | Эмоциональная связь |
| 6 | Дерево | Визуальный прогресс |
| 7 | До достижения | Ближайшая веха |
| 8 | Боссы рисков | Прогресс по факторам |
| 9 | XP + стрик | Доп. мотивация, мелко |

---

# ЧАСТЬ 7. ОБНОВЛЁННЫЙ ЭТАП 1 (MVP)

## Что делаем в MVP (переработанный список)

| # | Компонент | Описание |
|---|-----------|----------|
| 1 | Регистрация + профиль пациента | ФИО, дата инсульта, лекарства, рост/вес |
| 2 | Определение маршрута | 5 вопросов → маршрут А-Д |
| 3 | Уровень 1 «Первые шаги» 🌱 | Полный |
| 4 | Уровень 2 «Стабильность» 🌿 | Полный |
| 5 | Дневник давления | Систола/диастола/пульс/время/рука |
| 6 | Дневник самочувствия | Оценка 1-5 + настроение + сон + боль |
| 7 | Дневник упражнений | Тип/длительность/подходы/сложность |
| 8 | Ежедневные миссии (5 шт) | По маршруту |
| 9 | **Индекс восстановления** | 0-100, пересчёт ежедневно, 5 компонентов |
| 10 | **«Что делать сегодня?»** | Невыполненные миссии + «Осталось N действий» |
| 11 | **Микропобеды** | Автоматические сообщения после миссий и при входе |
| 12 | **Мои цели** | Предустановленные + свои, с прогрессом |
| 13 | **Моя история** | Авто-вехи + ручные записи |
| 14 | Жизненные достижения (8 шт) | Уровни 1-2 |
| 15 | Дерево восстановления | SVG, растёт с активностью |
| 16 | Очки XP | Второстепенно, внизу экрана |
| 17 | Семейный доступ | 4 индикатора + миссии помощи |
| 18 | Красные флаги (4 шт) | Давление, пропуски, активность, настроение |
| 19 | Выбор тарифа | Защита / Восстановление, YooKassa |
| 20 | Уведомления | Пропуск 2+ дней → напоминание |

### Что НЕ делаем в MVP (сознательно откладываем)

| Откладываем | Почему |
|-------------|--------|
| Шкала Barthel, MoCA, PHQ-9 | С Уровня 3 — Этап 2 |
| Уровни 3-5 | Этап 2 |
| Полная панель семьи (аналитика) | Этап 3 |
| AI-прогнозы и рекомендации | Сначала идеальная база |
| Сообщество | Этап 5 |
| Комментарии специалиста | Этап 3 |

---

# ЧАСТЬ 8. ОБНОВЛЁННЫЕ ЭТАПЫ 2-5

## Этап 2: Уровни 3-4 + Шкалы

| # | Компонент |
|---|-----------|
| 1 | Уровни 3-4 полные |
| 2 | Шкала Barthel (10 вопросов, 0-100) |
| 3 | Шкала PHQ-9 (депрессия) |
| 4 | Шкала MoCA-короткая (когнитивная) |
| 5 | Трекер восстановления (4 домена) |
| 6 | Специфика Уровня 3 по маршрутам Б/В/Г/Д |
| 7 | Графики 7/30/90 дней |
| 8 | Боссы рисков полные (6 шт) |
| 9 | Недельные и долгосрочные цели |
| 10 | Жизненные достижения 9-16 |

## Этап 3: Уровень 5 + Семья + Врач

| # | Компонент |
|---|-----------|
| 1 | Уровень 5 «Новый маршрут» полный |
| 2 | Контрольная панель семьи (полная аналитика) |
| 3 | Комментарии специалиста |
| 4 | Красные флаги полные (13 шт) |
| 5 | Корректировка маршрута по динамике |
| 6 | Семейная аналитика (тренды за месяц/квартал) |
| 7 | Реферальные рекомендации (врачи, центры) |
| 8 | Жизненные достижения 17-20 |

## Этап 4: Персонализация

| # | Компонент |
|---|-----------|
| 1 | Персональные рекомендации на основе данных |
| 2 | Автоматическая корректировка миссий |
| 3 | Чекап «Норма ≠ здоровье» (интеграция) |
| 4 | Умные напоминания (время, контекст) |
| 5 | Анализ рисков повторного инсульта |

## Этап 5: Сообщество

| # | Компонент |
|---|-----------|
| 1 | Истории восстановления (публичные «Мои истории») |
| 2 | Клуб RenovaVia |
| 3 | Наставничество (Уровень 5) |
| 4 | Групповые челленджи по маршрутам |
| 5 | Тариф «Сопровождение» |

---

# ЧАСТЬ 9. ПОЛНЫЙ SQL (ВСЕ ТАБЛИЦЫ)

```sql
-- Тариф
CREATE TABLE user_tariff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tariff ENUM('protection','recovery','accompaniment') NOT NULL DEFAULT 'protection',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME,
    yookassa_payment_id VARCHAR(100),
    active TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_user (user_id),
    INDEX idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Маршрут
CREATE TABLE user_routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    route ENUM('A_light','B_motor','C_speech','D_cognitive','E_complex') NOT NULL DEFAULT 'E_complex',
    route_set_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    route_changed_at DATETIME DEFAULT NULL,
    route_prev ENUM('A_light','B_motor','C_speech','D_cognitive','E_complex') DEFAULT NULL,
    q_stroke_date ENUM('under_2w','2_8w','over_8w') NOT NULL,
    q_hardest ENUM('walk','speak','remember','multiple') NOT NULL,
    q_mobility ENUM('easy','with_help','cannot') NOT NULL,
    q_speech ENUM('none','mild','significant') NOT NULL,
    q_helper ENUM('nobody','family','medical') NOT NULL,
    INDEX idx_route (route)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Прогресс
CREATE TABLE user_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    level TINYINT NOT NULL DEFAULT 1,
    xp_total INT NOT NULL DEFAULT 0,
    xp_today INT NOT NULL DEFAULT 0,
    streak_days INT NOT NULL DEFAULT 0,
    longest_streak INT NOT NULL DEFAULT 0,
    missions_today TINYINT NOT NULL DEFAULT 0,
    missions_total INT NOT NULL DEFAULT 0,
    diary_fill_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
    level_1_complete TINYINT(1) NOT NULL DEFAULT 0,
    level_2_complete TINYINT(1) NOT NULL DEFAULT 0,
    level_3_complete TINYINT(1) NOT NULL DEFAULT 0,
    level_4_complete TINYINT(1) NOT NULL DEFAULT 0,
    level_5_complete TINYINT(1) NOT NULL DEFAULT 0,
    risk_test_passed TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Миссии
CREATE TABLE daily_missions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    mission_type ENUM('pressure','wellbeing','activity','water','meds','exercise','walk','weight','community','help','share','annual') NOT NULL,
    completed TINYINT(1) NOT NULL DEFAULT 0,
    xp_earned INT NOT NULL DEFAULT 0,
    data JSON,
    completed_at DATETIME,
    UNIQUE KEY uk_user_date_type (user_id, date, mission_type),
    INDEX idx_user_date (user_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Достижения
CREATE TABLE achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    achievement_key VARCHAR(50) NOT NULL,
    level TINYINT NOT NULL,
    earned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    xp_bonus INT NOT NULL DEFAULT 0,
    UNIQUE KEY uk_user_key (user_id, achievement_key),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Дневник давления
CREATE TABLE diary_pressure (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    time TIME NOT NULL,
    systolic SMALLINT NOT NULL,
    diastolic SMALLINT NOT NULL,
    pulse SMALLINT NOT NULL,
    arm ENUM('left','right') DEFAULT NULL,
    note VARCHAR(200) DEFAULT NULL,
    INDEX idx_user_date (user_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Дневник самочувствия
CREATE TABLE diary_wellbeing (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    rating TINYINT NOT NULL,
    mood TINYINT DEFAULT NULL,
    pain TINYINT(1) NOT NULL DEFAULT 0,
    pain_location VARCHAR(50) DEFAULT NULL,
    sleep_hours DECIMAL(3,1) DEFAULT NULL,
    note VARCHAR(200) DEFAULT NULL,
    INDEX idx_user_date (user_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Дневник упражнений
CREATE TABLE diary_exercise (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    exercise_type ENUM('lfk','breathing','walking','stretching','strength','balance') NOT NULL,
    duration_min TINYINT NOT NULL,
    sets TINYINT DEFAULT NULL,
    reps TINYINT DEFAULT NULL,
    difficulty TINYINT DEFAULT NULL,
    note VARCHAR(200) DEFAULT NULL,
    INDEX idx_user_date (user_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Дневник веса
CREATE TABLE diary_weight (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    weight_kg DECIMAL(5,1) NOT NULL,
    note VARCHAR(200) DEFAULT NULL,
    INDEX idx_user_date (user_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Боссы рисков
CREATE TABLE bosses_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    boss_key ENUM('pressure','sedentary','smoking','weight','stress','sleep') NOT NULL,
    progress_pct TINYINT NOT NULL DEFAULT 0,
    days_in_row INT NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_user_boss (user_id, boss_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Семья
CREATE TABLE family_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_user_id INT NOT NULL,
    family_user_id INT NOT NULL,
    relationship VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_patient_family (patient_user_id, family_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Панель семьи
CREATE TABLE family_panel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_user_id INT NOT NULL,
    family_user_id INT NOT NULL,
    relationship VARCHAR(50) NOT NULL,
    can_see_pressure TINYINT(1) NOT NULL DEFAULT 0,
    can_see_location TINYINT(1) NOT NULL DEFAULT 0,
    notify_flags JSON,
    daily_summary TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_patient_family (patient_user_id, family_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Красные флаги
CREATE TABLE red_flags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    flag_type VARCHAR(50) NOT NULL,
    severity ENUM('attention','alarm','critical') NOT NULL,
    triggered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    data JSON,
    dismissed_at DATETIME DEFAULT NULL,
    dismissed_by INT DEFAULT NULL,
    action_taken VARCHAR(200) DEFAULT NULL,
    INDEX idx_user_active (user_id, dismissed_at),
    INDEX idx_severity (severity)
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
    mission_score DECIMAL(4,1) NOT NULL DEFAULT 0,
    week_delta SMALLINT NOT NULL DEFAULT 0,
    UNIQUE KEY uk_user_date (user_id, date),
    INDEX idx_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Микропобеды
CREATE TABLE micro_victories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    victory_key VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    shown_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dismissed_at DATETIME DEFAULT NULL,
    UNIQUE KEY uk_user_key_date (user_id, victory_key, DATE(shown_at)),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Личные цели
CREATE TABLE personal_goals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    goal_text VARCHAR(200) NOT NULL,
    goal_type ENUM('walking','self_care','speech','memory','social','custom') NOT NULL DEFAULT 'custom',
    target_value INT DEFAULT NULL,
    current_value INT NOT NULL DEFAULT 0,
    unit VARCHAR(30) DEFAULT NULL,
    deadline DATE DEFAULT NULL,
    achieved_at DATETIME DEFAULT NULL,
    is_preset TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_achieved (achieved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Моя история
CREATE TABLE my_story (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    entry_date DATE NOT NULL,
    entry_type ENUM('achievement','level_up','boss_defeated','goal_reached','personal') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    is_auto TINYINT(1) NOT NULL DEFAULT 1,
    tree_element VARCHAR(30) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_date (user_id, entry_date DESC),
    INDEX idx_type (entry_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Barthel (Этап 2)
CREATE TABLE diary_barthel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date DATE NOT NULL,
    feeding TINYINT NOT NULL DEFAULT 0,
    transfer_ TINYINT NOT NULL DEFAULT 0,
    grooming TINYINT NOT NULL DEFAULT 0,
    toilet TINYINT NOT NULL DEFAULT 0,
    bathing TINYINT NOT NULL DEFAULT 0,
    walking TINYINT NOT NULL DEFAULT 0,
    stairs TINYINT NOT NULL DEFAULT 0,
    dressing TINYINT NOT NULL DEFAULT 0,
    bowels TINYINT NOT NULL DEFAULT 0,
    bladder TINYINT NOT NULL DEFAULT 0,
    total TINYINT NOT NULL DEFAULT 0,
    INDEX idx_user_date (user_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Журнал семьи
CREATE TABLE family_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_user_id INT NOT NULL,
    family_user_id INT NOT NULL,
    action_type VARCHAR(50) NOT NULL,
    action_data JSON,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patient (patient_user_id),
    INDEX idx_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ход флага
CREATE TABLE flag_actions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    flag_id INT NOT NULL,
    actor_id INT NOT NULL,
    actor_type ENUM('patient','family','system','doctor') NOT NULL,
    action VARCHAR(200) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_flag (flag_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

# ЧАСТЬ 10. ПРИОРИТЕТ РАЗРАБОТКИ (ФИНАЛЬНЫЙ)

```
1.  Регистрация
2.  Определение маршрута (5 вопросов)
3.  Уровни 1-2
4.  Дневник давления
5.  Дневник самочувствия
6.  Миссии + «Что делать сегодня»
7.  Дерево восстановления
8.  Индекс восстановления
9.  Микропобеды
10. Мои цели
11. Моя история
12. Семейный доступ (4 индикатора)
13. Красные флаги (4 шт)
14. Выбор тарифа + оплата
15. Уведомления
---
16. Уровни 3-4
17. Barthel / PHQ-9 / MoCA
18. Боссы рисков (6 шт)
19. Графики
20. Контрольная панель семьи (полная)
21. Комментарии специалиста
22. Уровень 5
23. Персональные рекомендации
24. Сообщество
```

---

# ЧАСТЬ 11. ЧТО ДЕЛАТЬ ПРЯМО СЕЙЧАС

## Шаг 1: Обновить LANDING-V2-PREVIEW.html → V3
- Добавить Индекс восстановления на главный экран
- Добавить «Что делать сегодня» как отдельный блок
- Добавить микропобеды
- Добавить «Мои цели»
- Добавить «Моя история»
- Убрать AI из дорожной карты

## Шаг 2: Создать все таблицы БД (21 таблица)
- Выполнить SQL из Части 9

## Шаг 3: Написать route-detect.php
- 5 вопросов → маршрут → сохранение

## Шаг 4: Написать recovery.php API
- Эндпоинты для всех функций MVP

## Шаг 5: Написать index-calc.php
- Расчёт Индекса восстановления (cron + при записи)

## Шаг 6: Написать micro-victories.php
- Генерация и выдача микропобед

## Шаг 7: Обновить me.php
- Новый дизайн главного экрана (иерархия из Части 6)

## Шаг 8: Деплой + тест по сценариям
