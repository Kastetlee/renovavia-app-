import os, sys

bad = []
site = r'C:\site\renovavia'
skip_dirs = {'.claude', '.opencode', 'encoding-backups', 'video-raw', 'icons', 'leaflet', '__pycache__', '.git', '.well-known', 'skolkovo', 'n8n', 'bot', 'progress', 'content', 'tmp-plausible'}
skip_ext = {'.bak', '.png', '.jpg', '.ico', '.svg', '.webp', '.mp4', '.zip', '.exe', '.dll', '.db', '.pdf', '.pyc', '.pyo'}

for root, dirs, files in os.walk(site):
    dirs[:] = [d for d in dirs if d.lower() not in skip_dirs]
    for fn in files:
        ext = os.path.splitext(fn)[1].lower()
        if ext in skip_ext:
            continue
        fp = os.path.join(root, fn)
        try:
            with open(fp, 'rb') as f:
                data = f.read()
            data.decode('utf-8')
        except UnicodeDecodeError as e:
            rel = os.path.relpath(fp, site)
            bad.append((rel, str(e)[:100]))

print('Non-UTF8 files: {}'.format(len(bad)))
for name, err in sorted(bad):
    print('  {}: {}'.format(name, err))
