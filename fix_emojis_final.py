import os, re

site = r'C:\site\renovavia'

# Fix business-plan.html
fp = os.path.join(site, 'business-plan.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
o = text

text = text.replace('?? Топ-1', '\U0001F947 Топ-1')
text = text.replace('?? \u0422\u043e\u043f-1', '\U0001F947 \u0422\u043e\u043f-1')
text = text.replace('>? Высокий', '>\U0001F534 Высокий')
text = text.replace('>?\u0412\u044b\u0441\u043e\u043a\u0438\u0439', '>\U0001F534\u0412\u044b\u0441\u043e\u043a\u0438\u0439')

text = text.replace('?? <1/5', '\u26A0\uFE0F <1/5')
text = text.replace('?? <5K', '\u26A0\uFE0F <5K')
text = text.replace('?? <50K', '\u26A0\uFE0F <50K')
text = text.replace('?? 50-70%', '\U0001F7E1 50-70%')
text = text.replace('?? <50%', '\U0001F534 <50%')

text = text.replace('? 3/5', '\u2705 3/5')
text = text.replace('? Выручка', '\u2705 Выручка')
text = text.replace('? >100K', '\u2705 >100K')
text = text.replace('? >70%', '\u2705 >70%')

with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('business-plan.html: {} remaining'.format(remaining))

# Fix reports.html last one
fp = os.path.join(site, 'reports.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace("'?? '+esc(msg)", "'\U0001F512 '+esc(msg)")
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('reports.html: {} remaining'.format(remaining))

# Fix prevention.html
fp = os.path.join(site, 'prevention.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
o = text
text = re.sub(r"content:'\?\?'", "content:'\u2713'", text)
text = text.replace('>??</div>', '>\u2705</div>')
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('prevention.html: {} remaining'.format(remaining))

# Fix customer-discovery.html
fp = os.path.join(site, 'customer-discovery.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
text = text.replace('??</th>', '\u2753</th>')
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

# Fix roadmap.html emoji fields
fp = os.path.join(site, 'roadmap.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
o = text
text = re.sub(r"emoji: '\?\?'", "emoji: '\U0001F4C5'", text)
text = re.sub(r"emoji: '\?\?\?'", "emoji: '\U0001F4C8'", text)
with open(fp, 'w', encoding='utf-8') as f:
    f.write(text)
remaining = len(re.findall(r'\?\?', text))
print('roadmap.html: {} remaining'.format(remaining))

# Total
all_r = 0
for fn in ['roadmap.html','business-plan.html','reports.html','prevention.html','customer-discovery.html','blog-vessels-habits.html']:
    fp = os.path.join(site, fn)
    with open(fp, 'r', encoding='utf-8') as f:
        t = f.read()
    r = len(re.findall(r'\?\?', t))
    all_r += r
print('\nTotal remaining ??: {}'.format(all_r))
