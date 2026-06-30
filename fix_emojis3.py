import os, re

site = r'C:\site\renovavia'

fixes = {
    'reports.html': [
        ("'?? '+esc(msg)", "'\U0001F512 '+esc(msg)"),
    ],
    'channel.html': [
        ('победа. ??', 'победа. \U0001F9E0'),
        ('?? Как мы начали', '\U0001F4A1 Как мы начали'),
        ('?? О чём мы будем', '\U0001F4AC О чём мы будем'),
        ('?? О ч\u0451м мы будем', '\U0001F4AC О ч\u0451м мы будем'),
        ('?? Снимаем короткие', '\U0001F3AC Снимаем короткие'),
        ('?? Готовим короткие', '\U0001F4CB Готовим короткие'),
        ('?? Первые выпуски', '\U0001F3AF Первые выпуски'),
        ('?? Запустили Telegram', '\U0001F4E2 Запустили Telegram'),
        ('>?? Почему', '>\U0001F4CA Почему'),
    ],
    'account_body.html': [
        ('>F3AF\u200D\u2192</span>', '>\U0001F3AF\u200D\u2192</span>'),
        ('>??</span><span class="tci-text"><strong>Мониторинг для сосудов', '>\U0001FA7A</span><span class="tci-text"><strong>Мониторинг для сосудов'),
        ('>??</span><span class="tci-text"><strong>\u041c\u043e\u043d\u0438\u0442\u043e\u0440\u0438\u043d\u0433', '>\U0001FA7A</span>'),
        ('>???</span><span class="tci-text"><strong>Восстановительный путь', '>\U0001F5FA\uFE0F</span><span class="tci-text"><strong>Восстановительный путь'),
        ('>???</span><span class="tci-text"><strong>\u0412\u043e\u0441\u0441\u0442\u0430\u043d\u043e\u0432\u0438\u0442\u0435\u043b\u044c\u043d\u044b\u0439', '>\U0001F5FA\uFE0F</span>'),
        ('>???</span><span class="tci-text"><strong>Размещение на карте', '>\U0001F4CD</span><span class="tci-text"><strong>Размещение на карте'),
        ('>???</span><span class="tci-text"><strong>\u0420\u0430\u0437\u043c\u0435\u0449\u0435\u043d\u0438\u0435', '>\U0001F4CD</span>'),
        ('>??</span><span class="tci-text"><strong>Управление профилем', '>\u2699\uFE0F</span><span class="tci-text"><strong>Управление профилем'),
        ('>??</span><span class="tci-text"><strong>\u0423\u043f\u0440\u0430\u0432\u043b\u0435\u043d\u0438\u0435', '>\u2699\uFE0F</span>'),
    ],
    'action-plan-current.html': [
        ('?? ФСИ Старт-1', '\U0001F680 ФСИ Старт-1'),
        ('?? \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1', '\U0001F680 \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1'),
        ('?? Я пережил инсульт', '\U0001F4AA Я пережил инсульт'),
        ('?? \u042f \u043f\u0435\u0440\u0435\u0436\u0438\u043b', '\U0001F4AA \u042f \u043f\u0435\u0440\u0435\u0436\u0438\u043b'),
        ('?? renovavia.ru', '\U0001F517 renovavia.ru'),
        ('??? RenovaVia', '\U0001F310 RenovaVia'),
        ('???? Москва', '\U0001F1F7\U0001F1FA Москва'),
        ('???? Молдова', '\U0001F1F2\U0001F1FD Молдова'),
        ('???? Беларусь', '\U0001F1E7\U0001F1FE Беларусь'),
        ('???? Казахстан', '\U0001F1F0\U0001F1FF Казахстан'),
        ('0? и', '0\u20BD и'),
        ('90?/мес', '90\u20BD/мес'),
        ('90?/\u043c\u0435\u0441', '90\u20BD/\u043c\u0435\u0441'),
    ],
    'content-guide.html': [
        ('?? ФСИ Старт-1', '\U0001F680 ФСИ Старт-1'),
        ('?? \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1', '\U0001F680 \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1'),
    ],
    'blog-vessels-habits.html': [
        (':?? Важно', ':\U0001F4A1 Важно'),
        (':?? \u0412\u0430\u0436\u043d\u043e', ':\U0001F4A1 \u0412\u0430\u0436\u043d\u043e'),
    ],
    'business-plan.html': [
        ('?? поиск CTO', '\U0001F50D поиск CTO'),
        ('?? \u043f\u043e\u0438\u0441\u043a CTO', '\U0001F50D \u043f\u043e\u0438\u0441\u043a CTO'),
        ('?? продолжаем работу', '\u2705 продолжаем работу'),
        ('?? \u043f\u0440\u043e\u0434\u043e\u043b\u0436\u0430\u0435\u043c \u0440\u0430\u0431\u043e\u0442\u0443', '\u2705 \u043f\u0440\u043e\u0434\u043e\u043b\u0436\u0430\u0435\u043c \u0440\u0430\u0431\u043e\u0442\u0443'),
        ('?? продолжаем с', '\u2705 продолжаем с'),
        ('?? \u043f\u0440\u043e\u0434\u043e\u043b\u0436\u0430\u0435\u043c \u0441', '\u2705 \u043f\u0440\u043e\u0434\u043e\u043b\u0436\u0430\u0435\u043c \u0441'),
        ('?? Pivot', '\U0001F504 Pivot'),
        ('?? ФСИ Старт-1', '\U0001F680 ФСИ Старт-1'),
        ('?? \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1', '\U0001F680 \u0424\u0421\u0418 \u0421\u0442\u0430\u0440\u0442-1'),
    ],
    'roadmap.html': [
        ('?? Спортивные достижения', '\U0001F3C6 Спортивные достижения'),
        ('?? \u0421\u043f\u043e\u0440\u0442\u0438\u0432\u043d\u044b\u0435', '\U0001F3C6 \u0421\u043f\u043e\u0440\u0442\u0438\u0432\u043d\u044b\u0435'),
        ('?? Восстановление через 30 дней', '\U0001F4C5 Восстановление через 30 дней'),
        ('?? \u0412\u043e\u0441\u0441\u0442\u0430\u043d\u043e\u0432\u043b\u0435\u043d\u0438\u0435 \u0447\u0435\u0440\u0435\u0437 30 \u0434\u043d\u0435\u0439', '\U0001F4C5 \u0412\u043e\u0441\u0441\u0442\u0430\u043d\u043e\u0432\u043b\u0435\u043d\u0438\u0435 \u0447\u0435\u0440\u0435\u0437 30 \u0434\u043d\u0435\u0439'),
        ('?? Цели', '\U0001F3AF Цели'),
        ('?? \u0426\u0435\u043b\u0438', '\U0001F3AF \u0426\u0435\u043b\u0438'),
        ('?? План на завтра', '\U0001F4DD План на завтра'),
        ('?? \u041f\u043b\u0430\u043d \u043d\u0430 \u0437\u0430\u0432\u0442\u0440\u0430', '\U0001F4DD \u041f\u043b\u0430\u043d \u043d\u0430 \u0437\u0430\u0432\u0442\u0440\u0430'),
        ('?? Заметки', '\U0001F4DD Заметки'),
        ('?? \u0417\u0430\u043c\u0435\u0442\u043a\u0438', '\U0001F4DD \u0417\u0430\u043c\u0435\u0442\u043a\u0438'),
        ('?? Прогресс за 30 дней', '\U0001F4C8 Прогресс за 30 дней'),
        ('?? \u041f\u0440\u043e\u0433\u0440\u0435\u0441\u0441 \u0437\u0430 30 \u0434\u043d\u0435\u0439', '\U0001F4C8 \u041f\u0440\u043e\u0433\u0440\u0435\u0441\u0441 \u0437\u0430 30 \u0434\u043d\u0435\u0439'),
        ('?? Анализы', '\U0001F9EA Анализы'),
        ('?? \u0410\u043d\u0430\u043b\u0438\u0437\u044b', '\U0001F9EA \u0410\u043d\u0430\u043b\u0438\u0437\u044b'),
        ('?? Дневник кровяного давления', '\U0001FA78 Дневник кровяного давления'),
        ('?? \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u043a\u0440\u043e\u0432\u044f\u043d\u043e\u0433\u043e \u0434\u0430\u0432\u043b\u0435\u043d\u0438\u044f', '\U0001FA78 \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u043a\u0440\u043e\u0432\u044f\u043d\u043e\u0433\u043e \u0434\u0430\u0432\u043b\u0435\u043d\u0438\u044f'),
    ],
}

# Generic: number followed by ? -> number + ₽ (ruble sign)
# Only in HTML files, not PHP (to avoid PHP null coalescing)
def fix_rubles(text):
    ruble = '\u20BD'
    text = re.sub(r'(\d),(\d{3})\?(?!\?)', lambda m: m.group(1)+','+m.group(2)+ruble, text)
    text = re.sub(r'(\d)\?(?!\?)(?![a-zA-Z])', lambda m: m.group(1)+ruble, text)
    text = re.sub(r'(\d+K)\?(?!\?)/', lambda m: m.group(1)+ruble+'/', text)
    return text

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
    
    # Fix ruble signs in HTML files (not PHP)
    if not fn.endswith('.php'):
        text = fix_rubles(text)
    
    # Fix remaining heading emojis: <hN>?? Text
    for keyword, emoji in [
        ('Дневник', '\U0001F4D3'), ('Шкалы', '\U0001F4CA'), ('Питание', '\U0001F37D\uFE0F'),
        ('Вода', '\U0001F4A7'), ('Курение', '\U0001F6AC'), ('Алкоголь', '\U0001F377'),
        ('Приём лекарств', '\U0001F48A'), ('Прием лекарств', '\U0001F48A'),
        ('Анализы', '\U0001F9EA'), ('Давление', '\U0001FA78'), ('Цели', '\U0001F3AF'),
        ('План', '\U0001F4DD'), ('Заметки', '\U0001F4DD'), ('Прогресс', '\U0001F4C8'),
    ]:
        text = re.sub(r'(>[^<]*?)\?\?\s*' + re.escape(keyword), r'\1' + emoji + ' ' + keyword, text)
    
    # Fix emoji: '??' in JS (roadmap.html)
    if fn == 'roadmap.html':
        text = re.sub(r"emoji:'\?\?'", "emoji:'\U0001F4C5'", text)
        text = re.sub(r"emoji:'\?\?\?'", "emoji:'\U0001F4C8'", text)
        text = re.sub(r"emoji:'\?\?\?\?\?\?\?\?'", "emoji:'\U0001F9E0'", text)
        # Fix sync status
        text = text.replace("?? Сохранение...", "\u23F3 Сохранение...")
        text = text.replace("?? \u0421\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u0438\u0435...", "\u23F3 \u0421\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u0438\u0435...")
        text = text.replace("?? Ошибка синхронизации", "\u26A0\uFE0F Ошибка синхронизации")
        text = text.replace("?? \u041e\u0448\u0438\u0431\u043a\u0430 \u0441\u0438\u043d\u0445\u0440\u043e\u043d\u0438\u0437\u0430\u0446\u0438\u0438", "\u26A0\uFE0F \u041e\u0448\u0438\u0431\u043a\u0430 \u0441\u0438\u043d\u0445\u0440\u043e\u043d\u0438\u0437\u0430\u0446\u0438\u0438")
        text = text.replace("?? Нет связи", "\U0001F4E1 Нет связи")
        text = text.replace("?? \u041d\u0435\u0442 \u0441\u0432\u044f\u0437\u0438", "\U0001F4E1 \u041d\u0435\u0442 \u0441\u0432\u044f\u0437\u0438")
        text = text.replace("?? Дневник требует", "\U0001F512 Дневник требует")
        text = text.replace("?? \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u0442\u0440\u0435\u0431\u0443\u0435\u0442", "\U0001F512 \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u0442\u0440\u0435\u0431\u0443\u0435\u0442")
        # Fix 10??/л
        text = text.replace('10??/\u043B', '10\u00B9\u00B2/\u043B')
        text = text.replace('10??/l', '10\u00B9\u00B2/l')
    
    if text != original:
        with open(fp, 'w', encoding='utf-8') as f:
            f.write(text)
        remaining = len(re.findall(r'\?\?', text))
        print(f'FIXED: {fn} (remaining ??: {remaining})')
        total_fixed += 1
    else:
        print(f'NO CHANGES: {fn}')

print(f'\nTotal files fixed: {total_fixed}')
