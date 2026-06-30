import os, re

site = r'C:\site\renovavia'
skip_dirs = {'.claude', '.opencode', 'encoding-backups', 'video-raw', 'icons', 'leaflet', '__pycache__', '.git', '.well-known'}
skip_ext = {'.bak', '.png', '.jpg', '.ico', '.svg', '.webp', '.mp4', '.zip', '.exe', '.dll', '.db', '.pdf', '.pyc', '.pyo'}

total_broken = 0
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

        is_php = ext == '.php'
        lines = text.split('\n')
        broken = []
        for i, line in enumerate(lines):
            # Find ?? patterns
            for m in re.finditer(r'\?{2,}', line):
                start = m.start()
                # For PHP: skip null coalescing operator (?? and ??=)
                if is_php:
                    before = line[max(0,start-5):start]
                    after = line[m.end():m.end()+5]
                    # PHP ?? is between variables/operators like $x ?? 'default'
                    # If preceded by ] or ) or $var or ' or " — it's likely null coalescing
                    if re.search(r"[\$\]\)'\"a-zA-Z0-9_]\s*$", before) and re.search(r"^[\s'\"]*(\[|\$|'|\"|true|false|null|self|static|[a-zA-Z])", after):
                        continue
                    # Also skip ternary ?: patterns
                # Get context
                ctx_start = max(0, start - 15)
                ctx_end = min(len(line), m.end() + 15)
                context = line[ctx_start:ctx_end].strip()
                broken.append((i+1, m.group(), context))

        if broken:
            rel = os.path.relpath(fp, site)
            total_broken += sum(len(b[1]) for b in broken)
            results.append((rel, broken))

print('Total REAL broken chars: {}'.format(total_broken))
print('Files with issues: {}'.format(len(results)))
for name, items in sorted(results, key=lambda x: -sum(len(b[1]) for b in x[1]))[:20]:
    count = sum(len(b[1]) for b in items)
    print('\n{}: {} broken chars'.format(name, count))
    for lineno, qstr, ctx in items[:5]:
        print('  L{}: [{}] => "{}"'.format(lineno, qstr, ctx))
