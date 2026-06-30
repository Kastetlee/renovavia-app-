import os, re

site = r'C:\site\renovavia'
files = ['roadmap.html','business-plan.html','reports.html','prevention.html','customer-discovery.html','blog-vessels-habits.html']

for fn in files:
    fp = os.path.join(site, fn)
    with open(fp, 'r', encoding='utf-8') as f:
        lines = f.readlines()
    remaining = []
    for i, line in enumerate(lines):
        if '??' in line:
            s = line.strip()[:130]
            remaining.append((i+1, s))
    if remaining:
        print('=== {} ({}) ==='.format(fn, len(remaining)))
        for ln, s in remaining[:8]:
            print('  L{}: {}'.format(ln, s))
        if len(remaining) > 8:
            print('  ... +{} more'.format(len(remaining)-8))
        print()
