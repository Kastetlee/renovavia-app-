# Настройка Cloudflare Turnstile — пошагово

## Зачем
Невидимая CAPTCHA на регистрации. Боты отсеиваются до отправки SMS. Бесплатно, без лимитов.

## Шаги

### 1. Регистрация на Cloudflare
1. Открой https://dash.cloudflare.com
2. Нажми **Sign up** (или **Create account**)
3. Введи email и пароль
4. Подтверди email (придёт письмо)
5. Войди в dashboard

### 2. Добавление сайта (необязательно для Turnstile, но рекомендуется)
1. В dashboard нажми **Add a site**
2. Введи `renovavia.ru`
3. Выбери план **Free** (бесплатный)
4. Cloudflare даст два NS-записи — их нужно будет поменять у регистратора домена (позже, не сейчас)
5. Если не хочешь менять NS сейчас — пропусти этот шаг, Turnstile работает и без него

### 3. Создание Turnstile виджета
1. В левом меню dashboard нажми **Turnstile** (иконка щита)
2. Если не видишь — нажми **Security** → **Turnstile**
3. Нажми **Add site**
4. Заполни:
   - **Site name:** RenovaVia Registration
   - **Domain:** renovavia.ru (если домен уже добавлен) ИЛИ localhost (для тестирования)
   - Можно добавить несколько доменов: renovavia.ru, localhost, 127.0.0.1
5. Выбери **Widget Mode:**
   - **Managed** (рекомендуется) — Cloudflare сам решает, показать виджет или нет. Большинство пользователей его не увидят
6. Нажми **Create**

### 4. Получение ключей
После создания виджета Cloudflare покажет два ключа:

- **Site Key** (публичный, для фронтенда) — выглядит как `0x4AAAAAAABcDEF...`
- **Secret Key** (секретный, для backend) — выглядит как `0x4AAAAAAABcGHI...`

**Скопируй оба ключа и сохрани в безопасном месте.**

### 5. Вставка Site Key на сайт
В файле `register.html` замени:

```
data-sitekey="0x4AAAAAAA_your_site_key_here"
```

на твой настоящий Site Key:

```
data-sitekey="0x4AAAAAAABcDEF..."   ← твой ключ
```

То же самое в `main.js` — замени:

```
sitekey: '0x4AAAAAAA_your_site_key_here',
```

на:

```
sitekey: '0x4AAAAAAABcDEF...',   ← твой ключ
```

### 6. Проверка на localhost
1. Открой register.html в браузере (http://localhost или файл)
2. Перейди на шаг 2 (введи телефон)
3. Под полем телефона должен появиться маленький виджет Cloudflare (или невидимый чек)
4. Если видишь «Verify you are human» с галочкой — работает
5. Если ошибка — проверь что localhost добавлен в домены виджета

### 7. Проверка Secret Key на backend (когда будет backend)
Когда будет backend (Python/Node.js), при каждой отправке SMS:

```
POST https://challenges.cloudflare.com/turnstile/v0/siteverify
  secret: 0x4AAAAAAABcGHI...   ← твой Secret Key
  response: <turnstileToken>    ← токен с фронтенда

Ответ: { "success": true } — человек, отправляем SMS
Ответ: { "success": false } — бот, отклоняем
```

**Secret Key НИКОГДА не попадает в HTML/JS. Только на backend.**

### 8. Для продакшена (renovavia.ru)
1. Убедись что renovavia.ru добавлен в домены виджета
2. Удали localhost из доменов (или оставь для тестов)
3. Загрузи обновлённый register.html на хостинг
4. Протестируй на https://renovavia.ru/register.html

## Стоимость
**0₽.** Cloudflare Turnstile — полностью бесплатный. Без лимитов по запросам.

## Что видит пользователь
- **Человек:** Ничего. Или маленькую галочку «Verified» на 1 секунду. Потом исчезает.
- **Бот:** Виджет не проходит → SMS не отправляется → регистрация невозможна.

## Если что-то не работает
| Проблема | Причина | Решение |
|---|---|---|
| Виджет не появляется | Домен не добавлен | Добавить localhost / renovavia.ru в настройках виджета |
| Ошибка «Invalid site key» | Неправильный ключ | Проверь что Site Key скопирован без пробелов |
| Всегда показывает CAPTCHA | Режим не Managed | Переключи на Managed в настройках виджета |
| Работает на localhost, не работает на renovavia.ru | Домен не добавлен | Добавь renovavia.ru в настройках виджета |
