#!/usr/bin/env python3
"""Build assets/css/phosphor-home.min.css: only the Phosphor icon rules the
theme references (views/, woocommerce/, app/, assets/js/). Every page inlines this file
instead of loading the 212 KB phosphor-icons.min.css as a render-blocking request.
Re-run after adding new icons to the theme:  python3 tools/build_phosphor_home.py
"""
import glob, os, re

root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
os.chdir(root)
files = glob.glob('views/**/*.php', recursive=True) + glob.glob('woocommerce/**/*.php', recursive=True) + glob.glob('app/**/*.php', recursive=True) + glob.glob('assets/js/*.js')
tokens = set()
for f in files:
    with open(f, encoding='utf-8', errors='ignore') as fh:
        tokens |= set(re.findall(r'\bph-[a-z0-9-]+', fh.read()))

css = open('assets/css/phosphor-icons.min.css', encoding='utf-8').read()
keep = []
for rule in re.findall(r'(@font-face\{[^}]*\}|[^{}]+\{[^}]*\})', css):
    sel, body = rule.split('{', 1)
    if rule.startswith('@font-face') or not re.search(r'\.ph-[a-z0-9-]+', sel):
        keep.append(rule)
        continue
    parts = [p for p in sel.split(',') if all(n in tokens for n in re.findall(r'\.(ph-[a-z0-9-]+)', p))]
    if parts:
        keep.append(','.join(parts) + '{' + body)

# Fonts: the icons above are cut into small *-subset.woff2 files (~13 KB instead of
# ~145 KB each). The full fonts stay declared first, so the browser fetches them
# only when a page shows an icon outside the subset. Needs: pip install fonttools brotli
from hashlib import md5
from fontTools import subset
FAMILIES = {'Phosphor': 'ph', 'Phosphor-Fill': 'ph-fill', 'Phosphor-Bold': 'ph-bold'}
rules = ''.join(r for r in keep if not r.startswith('@font-face'))
faces = [r for r in keep if r.startswith('@font-face')]
for family, cls in FAMILIES.items():
    points = sorted({int(c, 16) for c in re.findall(r'\.' + cls + r'\.ph-[a-z0-9-]+:before\{content:"\\([0-9a-f]+)"', rules)})
    assert points, family
    target = f'assets/fonts/{family}-subset.woff2'
    subset.main([f'assets/fonts/{family}.woff2', '--unicodes=' + ','.join(f'{p:x}' for p in points),
                 '--flavor=woff2', '--layout-features=', '--no-recalc-timestamp', f'--output-file={target}'])
    version = md5(open(target, 'rb').read()).hexdigest()[:8]
    ranges = ','.join(f'U+{p:X}' for p in points)
    faces.append(f'@font-face{{font-family:"{family}";src:url("../fonts/{family}-subset.woff2?v={version}") format("woff2");'
                 f'font-weight:normal;font-style:normal;font-display:swap;unicode-range:{ranges}}}')
    print(family, len(points), 'icons', os.path.getsize(target), 'bytes')

out = ''.join(faces) + rules
open('assets/css/phosphor-home.min.css', 'w', encoding='utf-8').write(out)
# The async full sheet must not redeclare the families without unicode-range.
open('assets/css/phosphor-icons-rules.min.css', 'w', encoding='utf-8').write(re.sub(r'@font-face\{[^}]*\}', '', css))
print(f'{len(tokens)} icon tokens, {len(keep)} rules, {len(out)} bytes')
