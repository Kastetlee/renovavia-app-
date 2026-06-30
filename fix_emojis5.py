import os, re

site = r'C:\site\renovavia'

fp = os.path.join(site, 'roadmap.html')
with open(fp, 'r', encoding='utf-8') as f:
    text = f.read()
o = text

text = text.replace('?? \u0424\u0438\u0437\u0438\u0447\u0435\u0441\u043a\u0430\u044f \u0430\u043a\u0442\u0438\u0432\u043d\u043e\u0441\u0442\u044c', '\U0001F3C3 \u0424\u0438\u0437\u0438\u0447\u0435\u0441\u043a\u0430\u044f \u0430\u043a\u0442\u0438\u0432\u043d\u043e\u0441\u0442\u044c')
text = text.replace('?? \u0421\u043e\u043d', '\U0001F634 \u0421\u043e\u043d')
text = text.replace('?? \u0414\u0438\u043d\u0430\u043c\u0438\u043a\u0430 \u0437\u0430 30 \u0434\u043d\u0435\u0439', '\U0001F4C8 \u0414\u0438\u043d\u0430\u043c\u0438\u043a\u0430 \u0437\u0430 30 \u0434\u043d\u0435\u0439')
text = text.replace('?? \u041f\u043e\u043b\u043d\u044b\u0439 \u0434\u043d\u0435\u0432\u043d\u0438\u043a', '\U0001F4D3 \u041f\u043e\u043b\u043d\u044b\u0439 \u0434\u043d\u0435\u0432\u043d\u0438\u043a')

text = text.replace('milestone-icon">??</span>', 'milestone-icon">\U0001F331</span>')

scale_icons = {'mobility':'\U0001F9B6','speech':'\U0001F5E3\uFE0F','mood':'\U0001F614','pain':'\U0001F616','sleep':'\U0001F634','cognition':'\U0001F9E0','selfcare':'\U0001F9FD'}
for sid, emoji in scale_icons.items():
    text = re.sub(r"(id:'" + re.escape(sid) + r"',[^}]*icon:)'(\?\?)'", lambda m, e=emoji: m.group(1)+"'"+e+"'", text)

text = re.sub(r"emoji:'(\?\?)'", lambda m: "emoji:'\U0001F4C5'", text)
text = re.sub(r"emoji:'(\?\?\?)'", lambda m: "emoji:'\U0001F4C8'", text)
text = re.sub(r"emoji:'(\?\?\?\?\?\?\?\?)'", lambda m: "emoji:'\U0001F9E0'", text)

text = text.replace('?? \u0421\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u0438\u0435...', '\u23F3 \u0421\u043e\u0445\u0440\u0430\u043d\u0435\u043d\u0438\u0435...')
text = text.replace('?? \u041e\u0448\u0438\u0431\u043a\u0430 \u0441\u0438\u043d\u0445\u0440\u043e\u043d\u0438\u0437\u0430\u0446\u0438\u0438', '\u26A0\uFE0F \u041e\u0448\u0438\u0431\u043a\u0430 \u0441\u0438\u043d\u0445\u0440\u043e\u043d\u0438\u0437\u0430\u0446\u0438\u0438')
text = text.replace('?? \u041d\u0435\u0442 \u0441\u0432\u044f\u0437\u0438', '\U0001F4E1 \u041d\u0435\u0442 \u0441\u0432\u044f\u0437\u0438')
text = text.replace('?? \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u0442\u0440\u0435\u0431\u0443\u0435\u0442', '\U0001F512 \u0414\u043d\u0435\u0432\u043d\u0438\u043a \u0442\u0440\u0435\u0431\u0443\u0435\u0442')
text = text.replace('10??/\u043B', '10\u00B9\u00B2/\u043B')

if text != o:
    with open(fp, 'w', encoding='utf-8') as f:
        f.write(text)
    remaining = len(re.findall(r'\?\?', text))
    print('FIXED: roadmap.html (remaining ??: {})'.format(remaining))
else:
    print('NO CHANGES: roadmap.html')

all_remaining = 0
for fn in ['roadmap.html','business-plan.html','reports.html','channel.html','account_body.html','diary.html','prevention.html','content-guide.html','action-plan-current.html','customer-discovery.html','blog-vessels-habits.html']:
    fp = os.path.join(site, fn)
    if not os.path.exists(fp): continue
    with open(fp, 'r', encoding='utf-8') as f:
        t = f.read()
    r = len(re.findall(r'\?\?', t))
    if r > 0:
        print('  {}: {} remaining'.format(fn, r))
        all_remaining += r
print('Total remaining ??: {}'.format(all_remaining))
