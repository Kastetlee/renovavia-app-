import os, re

site = '/var/www/renovavia'

meta_fixes = {
    'account.html': ('Личный кабинет', 'Профиль пользователя, подписка, платежи, реферальная программа RenovaVia'),
    'login.html': ('Вход', 'Вход в личный кабинет RenovaVia'),
    'prevention.html': ('Профилактика', 'Тариф Профилактика: упражнения, трекер давления, гимнастика для сосудов'),
    'diary.html': ('Дневник восстановления', 'Дневник восстановления после инсульта. Отслеживайте прогресс ежедневно.'),
    'vessels-checklist.html': ('Обследования сосудов', 'Чек-лист обследований сосудов после инсульта'),
    'video-consult.html': ('Видеосвязь', 'Видеосвязь с врачом для консультации'),
    'diagnostics-mrt.html': ('Диагностика МРТ', 'Диагностика МРТ головного мозга после инсульта'),
    'diagnostics-kt.html': ('Диагностика КТ', 'Диагностика КТ головного мозга после инсульта'),
    'reset.html': ('Сброс пароля', 'Сброс пароля RenovaVia'),
    'fail.html': ('Ошибка оплаты', 'Ошибка оплаты RenovaVia'),
    'success.html': ('Оплата прошла', 'Оплата прошла успешно RenovaVia'),
    'cancel-subscription.html': ('Отмена подписки', 'Отмена подписки RenovaVia'),
    'blog-vessels-food.html': ('Питание для сосудов', 'Питание для здоровых сосудов'),
    'blog-vessels-habits.html': ('Привычки для сосудов', 'Привычки для здоровых сосудов'),
    'blog-checkup-vessels.html': ('Чекап сосудов', 'Чекап сосудов: когда и какие обследования проходить'),
    'subscription-agreement.html': ('Соглашение о подписке', 'Соглашение о подписке RenovaVia'),
}

for fname, (title, desc) in meta_fixes.items():
    path = os.path.join(site, fname)
    if not os.path.exists(path):
        print(f'SKIP {fname}: not found')
        continue
    with open(path, 'rb') as f:
        data = f.read()
    text = data.decode('utf-8', errors='replace')

    title_tag = f'<title>{title} — RenovaVia</title>'
    og_title = f'<meta property="og:title" content="{title} — RenovaVia">'
    og_desc = f'<meta property="og:description" content="{desc}">'
    tw_title = f'<meta name="twitter:title" content="{title} — RenovaVia">'
    tw_desc = f'<meta name="twitter:description" content="{desc}">'

    text = re.sub(r'<title>[^<]*</title>', title_tag, text, count=1)
    text = re.sub(r'<meta property="og:title" content="[^"]*"', f'<meta property="og:title" content="{title} — RenovaVia"', text, count=1)
    text = re.sub(r'<meta property="og:description" content="[^"]*"', f'<meta property="og:description" content="{desc}"', text, count=1)
    text = re.sub(r'<meta name="twitter:title" content="[^"]*"', f'<meta name="twitter:title" content="{title} — RenovaVia"', text, count=1)
    text = re.sub(r'<meta name="twitter:description" content="[^"]*"', f'<meta name="twitter:description" content="{desc}"', text, count=1)

    text = re.sub(r'<meta name="description" content="[^"]*"', f'<meta name="description" content="{desc}"', text, count=1)

    with open(path, 'w', encoding='utf-8') as f:
        f.write(text)

    rc = text.count('\ufffd')
    print(f'{fname}: {rc} remaining replacement chars')

print('Done')
