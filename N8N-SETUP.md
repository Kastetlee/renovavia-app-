# RenovaVia — Настройка n8n Lead Router

## Что делает агент
Предзапись из формы → валидация → маршрутизация по роли → 4 действия:
1. **Google Sheet** — строка в таблицу по категории роли
2. **Telegram** — уведомление основателю
3. **Welcome Email** — письмо подтверждения
4. **Reminder Email** — напоминание через 24ч

## Доступы
- n8n UI: https://n8n.renovavia.ru
- API ключ: RvApi2026n8n
- Webhook URL: https://n8n.renovavia.ru/webhook/prereg

## Шаг 1: Импорт workflow

1. Открыть https://n8n.renovavia.ru
2. Меню → Import from File → выбрать `n8n-lead-router.json`
3. Workflow загрузится с placeholder-ами для credentials

## Шаг 2: Настроить Google Sheets credential

1. Создать Google Sheet «RenovaVia Предзаписи»
   - Лист «Пациенты»: Name, Email, Phone, Role, Date, RefCode, Ref, IP
   - Лист «Родственники»: те же колонки
   - Лист «Врачи»: те же + Specialty, License
   - Лист «Клиники»: те же + ClinicName
   - Лист «Здоровые»: те же колонки
2. В n8n: Settings → Credentials → Add → Google Sheets OAuth2 API
3. Авторизовать Google аккаунт
4. В workflow: выбрать credential для node «Add to Google Sheet»
5. Указать Sheet ID из URL таблицы

## Шаг 3: Настроить SMTP credential

1. В n8n: Settings → Credentials → Add → SMTP
   - Host: mx1.timeweb.ru (порт 465, SSL)
   - User: noreply@renovavia.ru
   - Password: [пароль от ящика]
2. В workflow: выбрать SMTP credential для Welcome Email и Reminder Email

## Шаг 4: Заменить placeholder-ы

В node «Add to Google Sheet»:
- documentId → ID из URL Google Sheet
- sheetName → имя листа (по роли)

## Шаг 5: Активировать workflow

1. Нажать «Active» toggle в workflow
2. Протестировать: отправить предзапись через сайт

## Шаг 6: Проверить

1. Google Sheet — новая строка появилась
2. Telegram — сообщение пришло @EmelyanovKA
3. Email — welcome письмо пришло
4. Через 24ч — reminder письмо

## Google Sheet структура

### Лист «Все предзаписи» (общий)
| A | B | C | D | E | F | G | H |
|---|---|---|---|---|---|---|---|
| Name | Email | Phone | Role | Date | RefCode | Ref | IP |

### Лист «Пациенты» (фильтр role=patient)
### Лист «Родственники» (фильтр role=relative)
### Лист «Врачи» (фильтр role=doctor)
### Лист «Клиники» (фильтр role=clinic)
### Лист «Здоровые» (фильтр role=healthy)

## send-prereg.php → n8n webhook

PHP уже отправляет POST на https://n8n.renovavia.ru/webhook/prereg с JSON:
```json
{
  "name": "Иван",
  "email": "ivan@mail.ru",
  "phone": "+79001234567",
  "role": "patient",
  "date": "2026-05-23T15:00:00+03:00",
  "ref": "yandex",
  "refCode": "A1B2C3D4"
}
```

## Версия 2: Регистрация (после ООО)

Когда появится полная регистрация с ЮKassa:
- Добавить node «ЮKassa Payment»
- Добавить node «SMS Verification»
- Добавить node «CRM Contact» (Bitrix24/amoCRM)
- Маршрутизация по тарифу: Бесплатно → Поддержка → +Родственник
