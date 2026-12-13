import re, sys, pathlib
def norm(html):
    head = re.search(r'<head>(.*?)</head>', html, re.S)
    body = re.search(r'<body[^>]*>.*</body>', html, re.S)
    styles = re.findall(r'<style[^>]*>.*?</style>', head.group(1) if head else '', re.S)
    b = body.group(0) if body else html
    b = re.sub(r'<script\b.*?</script>', '', b, flags=re.S)
    b = re.sub(r'<link\b[^>]*>', '', b)
    b = re.sub(r'\?ver=[^"\'& ]+', '', b)
    b = re.sub(r'>\s+<', '>\n<', b)
    b = re.sub(r'[ \t]+', ' ', b)
    css = '\n'.join(styles)
    css = re.sub(r'\s+', ' ', css)
    css = css.replace('}', '}\n')
    links = sorted(set(re.sub(r'\?ver=[^"\']+', '', l) for l in re.findall(r'<link rel=.stylesheet.[^>]*>', html)))
    return b.strip() + '\n', css, '\n'.join(links) + '\n'
src, dst = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
dst.mkdir(parents=True, exist_ok=True)
for f in sorted(src.glob('*.html')):
    b, c, l = norm(f.read_text())
    (dst / (f.stem + '.body')).write_text(b)
    (dst / (f.stem + '.css')).write_text(c)
    (dst / (f.stem + '.links')).write_text(l)
