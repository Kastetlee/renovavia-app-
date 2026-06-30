# RenovaVia — Синхронизация предзаписей с Google Sheets

## Схема работы

```
Сайт (register.html)
  → PHP (send-prereg.php)
    → n8n webhook /prereg
      → 1. Telegram уведомление (работает)
      → 2. Google Apps Script → Google Sheet (по роли)
      → 3. Welcome email (нужен SMTP credential)
         → Wait 24h → Reminder email
```

## Шаг 1: Создать Google Sheet

1. Открыть https://sheets.google.com
2. Создать новую таблицу → назвать **«RenovaVia Предзаписи»**
3. Создать листы (внизу «+»):

| Лист | Назначение |
|---|---|
| Все предзаписи | Все записи подряд |
| Пациенты | Только role=patient |
| Родственники | Только role=relative |
| Врачи | Только role=doctor |
| Клиники | Только role=clinic |
| Здоровые | Только role=healthy |

4. На каждом листе добавить заголовки в строку 1:

| A | B | C | D | E | F | G | H |
|---|---|---|---|---|---|---|---|
| Name | Email | Phone | Role | Date | RefCode | Ref | IP |

5. Скопировать **ID таблицы** из URL:
   `https://docs.google.com/spreadsheets/d/ЭТО_ID_ЗДЕСЬ/edit`
   
   Пример: `1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789`

## Шаг 2: Разместить Google Apps Script

1. В открытой таблице → **Расширения** → **Apps Script**
2. Удалить всё в Code.gs
3. Вставить код из файла `n8n/google-apps-script.js`
4. Заменить `SPREADSHEET_ID` на свой ID из шага 1:
   ```
   const SPREADSHEET_ID = '1aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789';
   ```
5. Сохранить (Ctrl+S)

## Шаг 3: Развернуть как Web App

1. В Apps Script → **Deploy** → **New deployment**
2. Тип: **Web app**
3. Description: `RenovaVia prereg receiver`
4. Execute as: **Me** (мой Google аккаунт)
5. Who has access: **Anyone**
6. Нажать **Deploy**
7. **Авторизовать** — разрешить доступ к таблицам
8. **Скопировать Web app URL** — выглядит так:
   `https://script.google.com/macros/s/1AbCdEf.../exec`

## Шаг 4: Вставить URL в n8n

1. Открыть https://n8n.renovavia.ru
2. Открыть workflow **«Lead Router»**
3. Найти ноду **«Google Sheet Sync»**
4. В поле URL заменить `__SCRIPT_ID__` на свой ID:
   `https://script.google.com/macros/s/СВОЙ_ID/exec`
5. Нажать **Save**

## Шаг 5: Настроить SMTP (для email)

1. В n8n → **Settings** → **Credentials** → **Add Credential**
2. Тип: **SMTP**
3. Заполнить:
   - Host: `mx1.timeweb.ru`
   - Port: `465`
   - SSL/TLS: `SSL`
   - User: `noreply@renovavia.ru`
   - Password: *(пароль от ящика на Timeweb)*
4. Сохранить как «SMTP RenovaVia»
5. В workflow: ноды **Welcome Email** и **Reminder Email** → выбрать credential «SMTP RenovaVia»

## Шаг 6: Активировать workflow

1. В workflow **«Lead Router»** → нажать переключатель **Active** (правый верхний угол)
2. Workflow станет активным — webhook `/prereg` зарегистрируется

## Шаг 7: Протестировать

1. Открыть https://renovavia.ru/register.html
2. Заполнить предзапись
3. Проверить:
   - Telegram — сообщение пришло
   - Google Sheet — строка появилась в «Все предзаписи» и в листе по роли
   - Email — welcome письмо пришло
   - Через 24ч — reminder письмо

## Проверка Google Sheet отдельно

В Apps Script → выбрать функцию `testPost` → нажать ▶ Run
Проверить таблицу — должна появиться тестовая строка.

## Структура данных в Google Sheet

Каждая предзапись → 2 строки:
1. Лист «Все предзаписи» — для общего просмотра и аналитики
2. Лист по роли (Пациенты/Родственники/Врачи/Клиники/Здоровые) — для targeted работы

## Что приходит из формы

```json
{
  "name": "Иван Петров",
  "email": "ivan@mail.ru", 
  "phone": "+79001234567",
  "role": "patient",
  "date": "2026-05-23T18:00:00+03:00",
  "refCode": "A1B2C3D4",
  "ref": "yandex",
  "ip": "a1b2c3d4e5f6"
}
```

- `name` — имя
- `email` — email
- `phone` — телефон
- `role` — категория (patient/relative/doctor/clinic/healthy)
- `date` — дата/время
- `refCode` — уникальный код предзаписи
- `ref` — откуда пришёл (yandex, direct, etc)
- `ip` — хэш IP (не полный IP, 152-ФЗ)

## Версия 2: Полная регистрация (после ООО)

Когда появится ЮKassa и SMS-верификация:
- Добавить лист «Регистрации» с доп. колонками: Тариф, Платёж, SMS Verified
- Добавить ноду «ЮKassa» перед Google Sheet
- Фильтр: предзапись → регистрация → оплата → подтверждение
