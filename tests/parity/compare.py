#!/usr/bin/env python3
"""Compare two render folders (premium add-on vs OpenBuilder).

Usage: compare.py <pro dir> <ob dir> [name ...]
Checks per page: body HTML, inline <style>, stylesheet handles, the CSS rules
inside linked plugin stylesheets (compared as rules, so file paths and
minification do not matter), and script handles. Exit code 1 on differences.
"""
import re, sys, pathlib, difflib
import tinycss2

import os
WP = pathlib.Path(os.environ.get('OB_WP_ROOT', '/srv/wp'))  # WordPress folder, for reading linked stylesheets
PLUGIN_CSS = re.compile(r'/wp-content/(plugins/(elementor-pro|openbuilder[\w-]*)/|uploads/elementor/css/custom-(pro|ob)-)')
# Each plugin's own loader scripts; compared separately from widget scripts.
INFRA_SCRIPTS = {'elementor-pro-frontend', 'elementor-pro-frontend-js-before', 'pro-elements-handlers', 'wp-hooks', 'wp-i18n', 'wp-i18n-js-after', 'openbuilder-frontend', 'openbuilder-frontend-js-before'}

def body(html):
    m = re.search(r'<body[^>]*>.*</body>', html, re.S)
    b = m.group(0) if m else html
    b = re.sub(r'<script\b.*?</script>', '', b, flags=re.S)
    b = re.sub(r'<link\b[^>]*>', '', b)
    b = re.sub(r'\?ver=[^"\'& ]+', '', b)
    b = re.sub(r'>\s+<', '>\n<', b)
    b = re.sub(r'[ \t]+', ' ', b)
    return b.strip().splitlines()

def inline_css(html):
    css = '\n'.join(re.findall(r'<style[^>]*>(.*?)</style>', html, re.S))
    return rules(css)

def links(html):
    out = {}
    for tag in re.findall(r"<link rel=.stylesheet.[^>]*>", html):
        i = re.search(r"id=['\"]([^'\"]+)", tag)
        h = re.search(r"href=['\"]([^'\"]+)", tag)
        if i and h:
            out[i.group(1)] = h.group(1)
    return out

def scripts(html):
    found = set(re.findall(r"<script[^>]*id=['\"]([^'\"]+?)(?:-js)?['\"]", html)) - INFRA_SCRIPTS
    # Each plugin's own handler scripts (ob-*, elementor-pro-*) differ by design; libraries must match.
    return sorted(h for h in found if not h.startswith(('ob-', 'elementor-pro-')))

def rules(css):
    out = []
    def walk(nodes, media=''):
        for n in nodes:
            if n.type == 'qualified-rule':
                sel = re.sub(r'\s+', ' ', tinycss2.serialize(n.prelude)).strip()
                sel = ','.join(s.strip() for s in sel.split(','))
                decls = tinycss2.parse_declaration_list(n.content, skip_comments=True, skip_whitespace=True)
                d = []
                for x in decls:
                    if x.type == 'declaration':
                        v = re.sub(r'\s+', ' ', tinycss2.serialize(x.value)).strip()
                        d.append(f"{x.lower_name}:{v}{'!important' if x.important else ''}")
                out.append(f"{media}{sel}{{{';'.join(d)}}}")
            elif n.type == 'at-rule':
                pre = re.sub(r'\s+', ' ', tinycss2.serialize(n.prelude)).strip()
                if n.content is None:
                    out.append(f"@{n.lower_at_keyword} {pre};")
                elif n.lower_at_keyword in ('media', 'supports', 'container', 'layer'):
                    walk(tinycss2.parse_rule_list(n.content, skip_comments=True, skip_whitespace=True), f"{media}@{n.lower_at_keyword} {pre}|")
                else:
                    body = re.sub(r'\n|\s+', ' ', tinycss2.serialize(n.content)).strip()  # no backslash inside the f-string: Python < 3.12
                    out.append(f"{media}@{n.lower_at_keyword} {pre}{{{body}}}")
    walk(tinycss2.parse_stylesheet(css, skip_comments=True, skip_whitespace=True))
    return out

def linked_rules(lk):
    out = []
    for handle, href in sorted(lk.items()):
        if not PLUGIN_CSS.search(href):
            continue
        path = WP / re.sub(r'^https?://[^/]+/', '', href.split('?')[0])
        if not path.is_file() and os.environ.get('OB_WP_URL_PATH'):  # WordPress in a sub folder of the site URL
            path = WP / re.sub(r'^https?://[^/]+/' + re.escape(os.environ['OB_WP_URL_PATH'].strip('/')) + '/', '', href.split('?')[0])
        if path.is_file():
            out += [handle + ' ' + r for r in rules(path.read_text())]
        else:
            out.append(handle + ' MISSING ' + href)
    return out

def diff(a, b, label):
    d = list(difflib.unified_diff(a, b, 'pro', 'ob', n=1, lineterm=''))
    if d:
        print(f'  -- {label}')
        for line in d[2:60]:
            print('   ' + line[:300])
        if len(d) > 62:
            print(f'   ... {len(d) - 62} more lines')
    return bool(d)

def main():
    pro, ob = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
    names = sys.argv[3:] or sorted(f.stem for f in pro.glob('*.html'))
    bad = 0
    for name in names:
        a, b = (pro / f'{name}.html').read_text(), (ob / f'{name}.html').read_text()
        la, lb = links(a), links(b)
        problems = [
            diff(body(a), body(b), 'body'),
            diff(inline_css(a), inline_css(b), 'inline css'),
            diff(sorted(la), sorted(lb), 'stylesheet handles'),
            diff(sorted(set(linked_rules(la))), sorted(set(linked_rules(lb))), 'linked plugin css rules'),
            diff(scripts(a), scripts(b), 'script handles'),
        ]
        status = 'DIFF' if any(problems) else 'same'
        bad += status == 'DIFF'
        print(f'{status} {name}')
    print(f'{len(names) - bad}/{len(names)} identical')
    sys.exit(1 if bad else 0)

main()
