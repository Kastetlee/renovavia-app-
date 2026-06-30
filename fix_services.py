import os

f = '/var/www/renovavia/services.html'
RV = '<span style="color:#1b998b;font-weight:700">RenovaVia</span>'

with open(f, 'r', encoding='utf-8') as fh:
    c = fh.read()

old = '\u0432 \u0442\u0430\u0440\u0438\u0444\u0435 \u00ab\u041f\u043e\u0434\u0434\u0435\u0440\u0436\u043a\u0430+\u00bb'
new = '\u0432 \u0442\u0430\u0440\u0438\u0444\u0435 \u00ab' + RV + ' \u0412\u043e\u0441\u0441\u0442\u0430\u043d\u043e\u0432\u043b\u0435\u043d\u0438\u0435\u00bb'

c = c.replace(old, new)

with open(f, 'w', encoding='utf-8') as fh:
    fh.write(c)

print('Fixed services.html')
