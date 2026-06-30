import os, re

site = r'C:\site\renovavia'

# Fix roadmap.html remaining
fp = os.path.join(site, 'roadmap.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
o = text

# emoji fields
text = re.sub(r"emoji: '\?\?'", "emoji: '" + chr(0x1F4C5) + "'", text)
text = re.sub(r"emoji: '\?\?\?'", "emoji: '" + chr(0x1F4C8) + "'", text)
text = re.sub(r"emoji: '\?\?\?\?\?\?\?\?'", "emoji: '" + chr(0x1F9E0) + "'", text)

# lock/offline messages
text = text.replace("lock.innerHTML = '<h2>?? ", "lock.innerHTML = '<h2>" + chr(0x1F512) + " ")
text = text.replace("syncEl.textContent = '?? ", "syncEl.textContent = '" + chr(0x1F4E1) + " ")

# JS html strings starting with ?? -> lightbulb
text = re.sub(r"html: '<p>\?\? ", "html: '<p>" + chr(0x1F4A1) + " ", text)

# heading emojis in JS strings
text = text.replace("html: '<p>?? ", "html: '<p>" + chr(0x1F4A1) + " ")
text = text.replace("html: '<p>???", "html: '<p>" + chr(0x1F4A1) + " ")

# milestone icons (already fixed earlier but double-check)
text = text.replace('milestone-icon">??</span>', 'milestone-icon">' + chr(0x1F331) + '</span>')

# sync status
text = text.replace('?? \u0421\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u0438\u0435...', chr(0x23F3) + ' \u0421\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u0438\u0435...')
text = text.replace('?? \u041e\u0448\u0438\u0431\u043a\u0430 \u0441\u0438\u043d\u0445\u0440\u043e\u043d\u0438\u0437\u0430\u0446\u0438\u0438', chr(0x26A0) + '\uFE0F ' + '\u041e\u0448\u0438\u0431\u043a\u0430 \u0441\u0438\u043d\u0445\u0440\u043e\u043d\u0438\u0437\u0430\u0446\u0438\u0438')
text = text.replace('?? \u041d\u0435\u0442 \u0441\u0432\u044f\u0437\u0438', chr(0x1F4E1) + ' \u041d\u0435\u0442 \u0441\u0432\u044f\u0437\u0438')
text = text.replace('?? \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u0442\u0440\u0435\u0431\u0443\u0435\u0442', chr(0x1F512) + ' \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u0442\u0440\u0435\u0431\u0443\u0435\u0442')

# scientific notation
text = text.replace('10??/\u043B', '10' + chr(0x00B9) + chr(0x00B2) + '/\u043B')

if text != o:
    with open(fp, 'w', encoding='utf-8') as f:
        f.write(text)
    remaining = len(re.findall(r'\?\?', text))
    print('roadmap.html: {} remaining'.format(remaining))
else:
    print('roadmap.html: NO CHANGES')

# Fix reports.html
fp = os.path.join(site, 'reports.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace("'?? '+esc(msg)", "'" + chr(0x1F512) + " '+esc(msg)")
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('reports.html: {} remaining'.format(remaining))

# Fix prevention.html
fp = os.path.join(site, 'prevention.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace('icon-exercise">??</div>', 'icon-exercise">' + chr(0x1F3CB) + '\uFE0F</div>')
text = text.replace('icon-vessels">??</div>', 'icon-vessels">' + chr(0x1FA78) + '</div>')
text = text.replace('icon-tracker">??</div>', 'icon-tracker">' + chr(0x1F4CA) + '</div>')
text = text.replace('icon-chat">??</div>', 'icon-chat">' + chr(0x1F4AC) + '</div>')
text = re.sub(r"content:'\?\?'", "content:'" + chr(0x2713) + "'", text)
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('prevention.html: {} remaining'.format(remaining))

# Fix customer-discovery.html
fp = os.path.join(site, 'customer-discovery.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace('??</th>', chr(0x1F4DD) + '</th>')
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('customer-discovery.html: {} remaining'.format(remaining))

# Fix blog-vessels-habits.html
fp = os.path.join(site, 'blog-vessels-habits.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace(':?? ', ':' + chr(0x1F4A1) + ' ')
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('blog-vessels-habits.html: {} remaining'.format(remaining))

# Final count
all_r = 0
for fn in ['roadmap.html','business-plan.html','reports.html','prevention.html','customer-discovery.html','blog-vessels-habits.html','channel.html','account_body.html','diary.html','action-plan-current.html','content-guide.html']:
    fp = os.path.join(site, fn)
    if not os.path.exists(fp): continue
    with open(fp, 'r', encoding='utf-8') as f:
        t = f.read()
    r = len(re.findall(r'\?\?', t))
    if r > 0:
        print('  {}: {} remaining'.format(fn, r))
        all_r += r
print('Total remaining ??: {}'.format(all_r))
