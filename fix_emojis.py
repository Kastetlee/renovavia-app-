import os, re

site = r'C:\site\renovavia'

# Context-based emoji replacements: (preceding_context, following_text) -> emoji
# Match on the text that follows ??
emoji_map = {
    # Headings in roadmap/diary pages
    'Дневник восстановления': '\U0001F4D3',
    'Загрузка...': '\u23F3',
    'Загрузка': '\u23F3',
    'Скачать CSV': '\U0001F4E5',
    'Шкалы самочувствия': '\U0001F4CA',
    'Питание': '\U0001F37D\uFE0F',
    'Вода': '\U0001F4A7',
    'Курение': '\U0001F6AC',
    'Алкоголь': '\U0001F377',
    'Приём лекарств': '\U0001F48A',
    'Прием лекарств': '\U0001F48A',
    'Анализы': '\U0001F9EA',
    'Дневник кровяного давления': '\U0001FA78',
    'Спортивные достижения': '\U0001F3C6',
    'Восстановление через 30 дней': '\U0001F4C5',
    'Цели': '\U0001F3AF',
    'План на завтра': '\U0001F4DD',
    'Заметки': '\U0001F4DD',
    'Прогресс за 30 дней': '\U0001F4C8',
    'Сохранение...': '\u23F3',
    'Сохранение': '\u23F3',
    'Ошибка синхронизации': '\u26A0\uFE0F',
    'Ошибка': '\u26A0\uFE0F',
    'Нет связи': '\U0001F4E1',
    'Дневник требует авторизации': '\U0001F512',
    'требует авторизации': '\U0001F512',
}

# Icon replacements for JS scale objects (roadmap.html)
scale_icon_map = {
    'mobility': '\U0001F9B6',  # 🦶
    'speech': '\U0001F5E3\uFE0F',  # 🗣️
    'mood': '\U0001F614',  # 😔
    'pain': '\U0001F616',  # 😖
    'sleep': '\U0001F634',  # 😴
    'cognition': '\U0001F9E0',  # 🧠
    'selfcare': '\U0001F9FD',  # 🧽
}

# Scientific notation: 10??/л -> 10¹²/л
sci_notation = '\u00B9\u00B2'  # ¹²

def fix_file(filepath):
    with open(filepath, 'rb') as f:
        raw = f.read()
    text = raw.decode('utf-8')
    original = text
    is_php = filepath.endswith('.php')
    
    # Fix scientific notation 10??/л -> 10¹²/л
    text = text.replace('10??/\u043B', '10\u00B9\u00B2/\u043B')
    text = text.replace('10??/l', '10\u00B9\u00B2/l')
    
    # Fix heading emojis: ?? Text -> emoji Text
    for following_text, emoji in emoji_map.items():
        # Replace ?? followed by the text
        pattern = r'\?\?\s*' + re.escape(following_text)
        text = re.sub(pattern, emoji + ' ' + following_text, text)
    
    # Fix JS emoji fields: emoji: '??'
    # Need context from the surrounding JS object
    if 'roadmap.html' in filepath:
        for scale_id, emoji in scale_icon_map.items():
            # Pattern: {id:'mobility', ... icon:'??', ...
            pattern = r"(id:'" + re.escape(scale_id) + r"',[^}]*icon:)'(\?\?)'"
            text = re.sub(pattern, r"\1'" + emoji + r"'", text)
    
    # Fix emoji: '????????' (8 question marks = lost emoji sequence)
    # In roadmap.html L407, this is likely a complex emoji
    text = re.sub(r"emoji:'\?\?\?\?\?\?\?\?'", "emoji:'\U0001F9E0'", text)  # fallback to brain
    
    # Fix emoji: '???' (3 question marks)
    text = re.sub(r"emoji:'\?\?\?'", "emoji:'\U0001F4C8'", text)  # chart emoji fallback
    
    # Fix standalone emoji: '??' in JS
    text = re.sub(r"emoji:'\?\?'", "emoji:'\U0001F4C5'", text)  # calendar fallback
    
    # Fix ?? in CSS content: content:'??'
    text = re.sub(r"content:'\?\?'", "content:'\u2713'", text)  # checkmark
    
    # Fix remaining ?? in HTML headings (generic: emoji + space + text)
    # Pattern: >?? Word</
    def replace_heading_emoji(m):
        return '>' + m.group(1) + ' ' + m.group(2) + '</'
    
    # For any remaining ?? in HTML that look like lost emojis at start of headings
    # We'll use a generic approach: ?? before Cyrillic text in headings
    
    if text != original:
        with open(filepath, 'w', encoding='utf-8') as f:
            f.write(text)
        return True
    return False

# Files to fix (only HTML, not PHP)
files_to_fix = [
    'roadmap.html',
    'business-plan.html', 
    'content-guide.html',
    'reports.html',
    'action-plan-current.html',
    'account_body.html',
    'channel.html',
    'diary.html',
    'prevention.html',
    'customer-discovery.html',
    'blog-vessels-habits.html',
]

fixed = []
for fn in files_to_fix:
    fp = os.path.join(site, fn)
    if os.path.exists(fp):
        if fix_file(fp):
            fixed.append(fn)
            print(f'FIXED: {fn}')
        else:
            print(f'NO CHANGES: {fn}')
    else:
        print(f'MISSING: {fn}')

print(f'\nTotal files fixed: {len(fixed)}')
