import os, re

site = r'C:\site\renovavia'
skip_dirs = {'.claude', '.opencode', 'encoding-backups', 'video-raw', 'icons', 'leaflet', '__pycache__', '.git', '.well-known'}
skip_ext = {'.bak', '.png', '.jpg', '.ico', '.svg', '.webp', '.mp4', '.zip', '.exe', '.dll', '.db', '.pdf', '.pyc', '.pyo'}

total_double_q = 0
results = []

for root, dirs, files in os.walk(site):
    dirs[:] = [d for d in dirs if d.lower() not in skip_dirs]
    for fn in files:
        ext = os.path.splitext(fn)[1].lower()
        if ext in skip_ext:
            continue
        fp = os.path.join(root, fn)
        try:
            with open(fp, 'rb') as f:
                raw = f.read()
            text = raw.decode('utf-8')
        except:
            continue

        # Find ?? or ??? patterns (broken characters/emojis)
        doubles = re.findall(r'\?{2,}', text)
        if doubles:
            rel = os.path.relpath(fp, site)
            count = sum(len(d) for d in doubles)
            total_double_q += count
            results.append((rel, count, len(doubles)))

        # Also check for U+FFFD
        fffd_count = text.count('\ufffd')
        if fffd_count > 0:
            rel = os.path.relpath(fp, site)
            results.append((rel + ' (FFFD)', fffd_count, fffd_count))

print('Total broken chars (?? and FFFD): {}'.format(total_double_q))
print('Files with issues: {}'.format(len(results)))
for name, chars, groups in sorted(results, key=lambda x: -x[1])[:30]:
    print('  {}: {} chars in {} groups'.format(name, chars, groups))
