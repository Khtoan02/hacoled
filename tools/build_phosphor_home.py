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

out = ''.join(keep)
open('assets/css/phosphor-home.min.css', 'w', encoding='utf-8').write(out)
print(f'{len(tokens)} icon tokens, {len(keep)} rules, {len(out)} bytes')
