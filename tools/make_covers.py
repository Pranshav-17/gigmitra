"""Generates category-themed SVG cover art (static/img/covers/<slug>-<1..4>.svg). No external images needed."""
import os, random, re
OUT = os.path.join(os.path.dirname(__file__), '..', 'static', 'img', 'covers')
os.makedirs(OUT, exist_ok=True)
PAL = {  # warm palette: slug: (colour A, colour B, accent)
 'design': ('#B5446E', '#E9783B', '#FFE8A8'), 'writing': ('#A8552B', '#E9A23B', '#FFF4D6'),
 'web-development': ('#3B2A20', '#B5532F', '#F6C77D'), 'video-editing': ('#9F2D2D', '#E9783B', '#FFE8A8'),
 'tutoring': ('#5B7F5E', '#C9A24A', '#FFF4D6'), 'home-cleaning': ('#4F8A82', '#8FB08C', '#FFFFFF'),
 'ac-appliance-repair': ('#7A5A3C', '#D08B4E', '#FDEBD2'), 'salon-at-home': ('#C2577A', '#E9A23B', '#FFE4E6'),
 'plumbing-electrical': ('#C97B2A', '#A8442A', '#FFF4D6'), 'event-help': ('#8E3B6E', '#E9683B', '#FFE8A8')}
W, H = 800, 500
def icon(slug, ac):
    w = 'fill="none" stroke="#fff" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"'
    f = 'fill="#fff" fill-opacity=".92"'
    g = {
     'design': f'<circle cx="400" cy="250" r="85" {w}/><circle cx="365" cy="225" r="14" {f}/><circle cx="410" cy="205" r="14" fill="{ac}"/><circle cx="445" cy="245" r="14" {f}/><path d="M400 335 q-40-20 -15-55" {w}/>',
     'writing': f'<rect x="320" y="150" width="160" height="200" rx="14" {w}/><path d="M350 195h100M350 235h100M350 275h60" {w}/><path d="M440 330l60-60 24 24-60 60-34 10z" fill="{ac}" stroke="#fff" stroke-width="6"/>',
     'web-development': f'<rect x="290" y="165" width="220" height="170" rx="14" {w}/><path d="M290 205h220" {w}/><circle cx="318" cy="185" r="6" {f}/><path d="M360 255l-28 25 28 25M440 255l28 25-28 25M415 250l-30 60" {w}/>',
     'video-editing': f'<rect x="290" y="170" width="220" height="160" rx="18" {w}/><path d="M375 215l70 35-70 35z" fill="{ac}" stroke="#fff" stroke-width="6"/><path d="M290 205h-24M290 295h-24M510 205h24M510 295h24" {w}/>',
     'tutoring': f'<path d="M400 160l130 55-130 55-130-55z" {w}/><path d="M330 245v60c40 35 100 35 140 0v-60" {w}/><path d="M530 215v70" {w}/><circle cx="530" cy="295" r="9" fill="{ac}"/>',
     'home-cleaning': f'<path d="M335 230h130l-15 120h-100z" {w}/><path d="M360 230v-35h80v35" {w}/><path d="M470 160l8 20 20 8-20 8-8 20-8-20-20-8 20-8z" fill="{ac}"/><path d="M320 180l5 12 12 5-12 5-5 12-5-12-12-5 12-5z" {f}/>',
     'ac-appliance-repair': f'<rect x="270" y="175" width="260" height="95" rx="16" {w}/><path d="M300 245h200" {w}/><path d="M330 300v40M400 300v50M470 300v40" stroke="{ac}" stroke-width="10" stroke-linecap="round"/>',
     'salon-at-home': f'<circle cx="355" cy="320" r="30" {w}/><circle cx="445" cy="320" r="30" {w}/><path d="M375 295l75-135M425 295l-75-135" {w}/><circle cx="400" cy="230" r="8" fill="{ac}"/>',
     'plumbing-electrical': f'<path d="M455 160a55 55 0 0 0-70 70l-90 90 28 28 90-90a55 55 0 0 0 70-70l-35 35-30-10-10-30z" {w}/><path d="M480 300l-30 45h40l-25 45" fill="none" stroke="{ac}" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"/>',
     'event-help': f'<ellipse cx="350" cy="230" rx="45" ry="58" {f}/><ellipse cx="445" cy="215" rx="45" ry="58" fill="{ac}"/><path d="M350 288q10 40 40 70M445 273q-10 50-45 85" {w}/><path d="M290 160l10 10M520 300l10 10M310 330l12-8M500 170l-6 14" stroke="#fff" stroke-width="8" stroke-linecap="round"/>'}
    return g[slug]
for slug, (a, b, ac) in PAL.items():
    for v in range(1, 5):
        r = random.Random(slug + str(v))
        ang = [(0, 0, 1, 1), (1, 0, 0, 1), (0, 1, 1, 0), (0, 0, 1, 0)][v - 1]
        shapes = ''
        for _ in range(5):
            shapes += f'<circle cx="{r.randint(0,W)}" cy="{r.randint(0,H)}" r="{r.randint(40,170)}" fill="#fff" fill-opacity="{r.choice([.06,.08,.1,.12])}"/>'
        for _ in range(3):
            x, y = r.randint(40, 740), r.randint(40, 440)
            shapes += f'<rect x="{x}" y="{y}" width="{r.randint(30,70)}" height="{r.randint(30,70)}" rx="12" fill="{ac}" fill-opacity=".18" transform="rotate({r.randint(-30,30)} {x} {y})"/>'
        dots = ''.join(f'<circle cx="{40+i*28}" cy="{H-44}" r="3" fill="#fff" fill-opacity=".5"/>' for i in range(8)) if v % 2 else ''
        svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" preserveAspectRatio="xMidYMid slice">'
               f'<defs><linearGradient id="g" x1="{ang[0]}" y1="{ang[1]}" x2="{ang[2]}" y2="{ang[3]}"><stop offset="0" stop-color="{a}"/><stop offset="1" stop-color="{b}"/></linearGradient></defs>'
               f'<rect width="{W}" height="{H}" fill="url(#g)"/>{shapes}{dots}<g transform="translate({(v-2.5)*18} 0)">{icon(slug, ac)}</g></svg>')
        open(os.path.join(OUT, f'{slug}-{v}.svg'), 'w').write(svg)
print(len(os.listdir(OUT)), 'covers')
