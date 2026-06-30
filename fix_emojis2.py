import os, re

site = r'C:\site\renovavia'

fixes = {
    'reports.html': [
        ('?? Отчёты', '\U0001F4CA Отчёты'),
        ('?? Отч\u0451ты', '\U0001F4CA Отч\u0451ты'),
        ('?? Блок 9', '\U0001F6A9 Блок 9'),
        ('?? Внезапная слабость', '\u26A0\uFE0F Внезапная слабость'),
        ('?? Нарушение речи', '\u26A0\uFE0F Нарушение речи'),
        ('?? Перекос лица', '\u26A0\uFE0F Перекос лица'),
        ('?? Онемение руки', '\u26A0\uFE0F Онемение руки'),
        ('?? Сильная головная боль', '\u26A0\uFE0F Сильная головная боль'),
        ('?? Потеря сознания', '\u26A0\uFE0F Потеря сознания'),
        ('?? При любом из этих признаков', '\U0001F6A8 При любом из этих признаков'),
        ('?? Блок 10', '\U0001F468\u200D\u0001F469\u200D\u0001F467 Блок 10'),
        ('?? Заполняйте суточный', '\U0001F4DD Заполняйте суточный'),
        ('?? Инструкции по уходу', '\U0001F4CB Инструкции по уходу'),
        ('?? Скачать отчёт', '\U0001F4E5 Скачать отчёт'),
        ('?? Скачать отч\u0451т', '\U0001F4E5 Скачать отч\u0451т'),
        ('?? Записи суточного контроля', '\U0001F4CB Записи суточного контроля'),
        ("'?? '+esc(msg)", "'\U0001F512 '+esc(msg)"),
        ("'?? '+msg", "'\U0001F512 '+msg"),
        ("r.exercises===true?'?'", "r.exercises===true?'\u2705'"),
        ("r.exercises===false?'?'", "r.exercises===false?'\u274C'"),
        ("r.meds===true?'?'", "r.meds===true?'\u2705'"),
        ("r.meds===false?'?'", "r.meds===false?'\u274C'"),
    ],
    'diary.html': [
        ('?? Пройдено', '\U0001F3C3 Пройдено'),
        ('?? Вес', '\u2696\uFE0F Вес'),
        ('?? Давление', '\U0001FA78 Давление'),
        ('?? Сон', '\U0001F634 Сон'),
        ("'?? '+msg", "'\U0001F512 '+msg"),
    ],
    'channel.html': [
        ('?? RenovaVia', '\U0001F3A5 RenovaVia'),
        ('?? Как мы начали', '\U0001F4A1 Как мы начали'),
        ('?? О чём мы будем', '\U0001F4AC О чём мы будем'),
        ('?? О чём мы \u0431\u0443\u0434\u0435\u043c', '\U0001F4AC О чём мы \u0431\u0443\u0434\u0435\u043c'),
        ('?? Снимаем короткие', '\U0001F4F9 Снимаем короткие'),
        ('?? Готовим короткие', '\U0001F4F9 Готовим короткие'),
        ('?? Первые выпуски', '\U0001F3AF Первые выпуски'),
        ('?? Запустили Telegram', '\U0001F4E2 Запустили Telegram'),
        ('?? Начали выкладывать', '\U0001F4E2 Начали выкладывать'),
        ('?? Подготовили расписание', '\U0001F4C5 Подготовили расписание'),
        ('?? блок', '\U0001F4E2 блок'),
    ],
    'account_body.html': [
        ('>???>?</span>', '>\u0001F3AF\u200D\u2192</span>'),
        ('>??</span><span class="tci-text"><strong>\u0423\u043f\u0440\u0430\u0436\u043d\u0435\u043d\u0438\u044f', '>\U0001F3CB\uFE0F</span>'),
        ('>??</span><span class="tci-text"><strong>\u0421\u043e\u0441\u0443\u0434\u044b', '>\U0001F9EC</span>'),
        ('>??</span><span class="tci-text"><strong>\u0422\u0440\u0435\u043a\u0435\u0440', '>\U0001F4CA</span>'),
        ('>??</span><span class="tci-text"><strong>\u0427\u0430\u0442', '>\U0001F4AC</span>'),
        ('>??</span><span class="tci-text"><strong>\u0414\u043d\u0435\u0432\u043d\u0438\u043a', '>\U0001F4D3</span>'),
        ('>???</span><span class="tci-text"><strong>\u0414\u043e\u0440\u043e\u0436\u043d\u0430\u044f', '>\U0001F5FA\uFE0F</span>'),
        ('>???</span><span class="tci-text"><strong>\u041a\u0430\u0440\u0442\u0430', '>\U0001F5FA\uFE0F</span>'),
        ('>??</span><span class="tci-text"><strong>\u041b\u0438\u0447\u043d\u044b\u0435', '>\u2699\uFE0F</span>'),
        ('?? <span style="color:#1b998b;font-weight:700">RenovaVia</span>', '\U0001F6E4\uFE0F <span style="color:#1b998b;font-weight:700">RenovaVia</span>'),
    ],
    'business-plan.html': [
        ('?? ФСИ Старт-1', '\U0001F680 ФСИ Старт-1'),
        ('?? \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1', '\U0001F680 \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1'),
        ('?? продолжаем', '\u2705 продолжаем'),
        ('?? \u043f\u0440\u043e\u0434\u043e\u043b\u0436\u0430\u0435\u043c', '\u2705 \u043f\u0440\u043e\u0434\u043e\u043b\u0436\u0430\u0435\u043c'),
        ('?? Pivot', '\U0001F504 Pivot'),
    ],
    'content-guide.html': [
        ('?? ФСИ Старт-1', '\U0001F680 ФСИ Старт-1'),
        ('?? \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1', '\U0001F680 \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1'),
    ],
    'action-plan-current.html': [
        ('?? ФСИ Старт-1', '\U0001F680 ФСИ Старт-1'),
        ('?? \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1', '\U0001F680 \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1'),
    ],
    'blog-vessels-habits.html': [
        (':?? Важно', ':\U0001F4A1 Важно'),
        (':?? \u0412\u0430\u0436\u043d\u043e', ':\U0001F4A1 \u0412\u0430\u0436\u043d\u043e'),
    ],
}

# Also fix remaining ?? patterns that are clearly lost emojis
# Pattern: <h1>?? Text -> <h1>emoji Text
# Pattern: <h2>?? Text -> <h2>emoji Text
# Pattern: <h3>?? Text -> <h3>emoji Text
# Pattern: <h4>?? Text -> <h4>emoji Text
heading_emoji_defaults = {
    'Отчёты': '\U0001F4CA',
    'Отч\u0451ты': '\U0001F4CA',
    'Блок': '\U0001F4CB',
    'Неделя': '\U0001F4C5',
    'Записи': '\U0001F4CB',
    'Давление': '\U0001FA78',
    'Дневник': '\U0001F4D3',
    'Шкалы': '\U0001F4CA',
    'Питание': '\U0001F37D\uFE0F',
    'Вода': '\U0001F4A7',
    'Курение': '\U0001F6AC',
    'Алкоголь': '\U0001F377',
    'Приём лекарств': '\U0001F48A',
    'Прием лекарств': '\U0001F48A',
    'Анализы': '\U0001F9EA',
    'Цели': '\U0001F3AF',
    'План': '\U0001F4DD',
    'Заметки': '\U0001F4DD',
    'Прогресс': '\U0001F4C8',
    'Спортивные': '\U0001F3C6',
    'Восстановление': '\U0001F4C5',
}

total_fixed = 0
for fn, replacements in fixes.items():
    fp = os.path.join(site, fn)
    if not os.path.exists(fp):
        print(f'MISSING: {fn}')
        continue
    with open(fp, 'r', encoding='utf-8') as f:
        text = f.read()
    original = text
    for old, new in replacements:
        text = text.replace(old, new)
    
    # Also fix generic heading emojis
    for keyword, emoji in heading_emoji_defaults.items():
        # <hN>?? keyword -> <hN>emoji keyword
        text = re.sub(r'(>[^<]*?)\?\?\s*' + re.escape(keyword), r'\1' + emoji + ' ' + keyword, text)
    
    # Fix content:'??' -> content:'checkmark'
    text = re.sub(r"content:'\?\?'", "content:'\u2713'", text)
    
    if text != original:
        with open(fp, 'w', encoding='utf-8') as f:
            f.write(text)
        # Count remaining ??
        remaining = len(re.findall(r'\?\?', text))
        print(f'FIXED: {fn} (remaining ??: {remaining})')
        total_fixed += 1
    else:
        print(f'NO CHANGES: {fn}')

print(f'\nTotal files fixed: {total_fixed}')
