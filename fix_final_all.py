import os, re

site = r'C:\site\renovavia'

# Fix roadmap.html remaining emoji fields and JS strings
fp = os.path.join(site, 'roadmap.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
o = text

# emoji: '??' patterns
text = re.sub(r"emoji: '\?\?'", "emoji: '\U0001F4C5'", text)
text = re.sub(r"emoji: '\?\?\?'", "emoji: '\U0001F4C8'", text)
text = re.sub(r"emoji: '\?\?\?\?\?\?\?\?'", "emoji: '\U0001F9E0'", text)

# lock messages in JS
text = text.replace("lock.innerHTML = '<h2>?? ", "lock.innerHTML = '<h2>\U0001F512 ")
text = text.replace("syncEl.textContent = '?? ", "syncEl.textContent = '\U0001F4E1 ")

# Fix remaining heading emojis in JS html strings
text = re.sub(r"html: '<p>\?\? ", r"html: '<p>\U0001F4A1 ", text)

with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('roadmap.html: {} remaining'.format(remaining))

# Fix reports.html
fp = os.path.join(site, 'reports.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace("'?? '+esc(msg)", "'\U0001F512 '+esc(msg)")
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('reports.html: {} remaining'.format(remaining))

# Fix prevention.html - icon cards
fp = os.path.join(site, 'prevention.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace('icon-exercise">??</div>', 'icon-exercise">\U0001F3CB\uFE0F</div>')
text = text.replace('icon-vessels">??</div>', 'icon-vessels">\U0001FA78</div>')
text = text.replace('icon-tracker">??</div>', 'icon-tracker">\U0001F4CA</div>')
text = text.replace('icon-chat">??</div>', 'icon-chat">\U0001F4AC</div>')
# Also fix content:'??'
text = re.sub(r"content:'\?\?'", "content:'\u2713'", text)
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('prevention.html: {} remaining'.format(remaining))

# Fix customer-discovery.html - table headers
fp = os.path.join(site, 'customer-discovery.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace('??</th>', '\U0001F4DD</th>')  # Ƹ���� ?? -> clipboard
text = text.replace('??</th>', '\U0001F4CB</th>')  # ������� ?? -> clipboard
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('customer-discovery.html: {} remaining'.format(remaining))

# Fix blog-vessels-habits.html
fp = os.path.join(site, 'blog-vessels-habits.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace(':?? ', ':\U0001F4A1 ')
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('blog-vessels-habits.html: {} remaining'.format(remaining))

# Final total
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
