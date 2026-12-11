"""Draws one friendly flat-illustration cover per listing title: static/img/covers/job-<title-slug>.svg
Each cover = soft category-coloured scene + a smiling person + the job's own props (AC unit, scissors, laptop...).
Everything is vector shapes drawn here: no photos, no downloads, no copyright. Run:  python tools/make_job_covers.py"""
import os, random, re
OUT = os.path.join(os.path.dirname(__file__), '..', 'static', 'img', 'covers')
os.makedirs(OUT, exist_ok=True)

INK = '#2B2118'; CREAM = '#FFFDF8'; GREY = '#E4DCD0'; YEL = '#F6C453'; BLUE = '#6EC1E4'; GRN = '#7FBF7F'; RED = '#E2574C'; PINK = '#F59CB5'
ST = f'stroke="{INK}" stroke-width="5" stroke-linejoin="round" stroke-linecap="round"'
PAL = {  # category slug: (background light, background deep, shirt/accent)
 'design': ('#FBE3EA', '#F2B8CB', '#B5446E'), 'writing': ('#FCE8D2', '#F3C99A', '#A8552B'),
 'web-development': ('#F7E6D6', '#E8C3A0', '#B5532F'), 'video-editing': ('#FADDD5', '#F0AE9F', '#9F2D2D'),
 'tutoring': ('#E4F0E1', '#BFDCB9', '#5B7F5E'), 'home-cleaning': ('#DDF0EE', '#B3DAD5', '#4F8A82'),
 'ac-appliance-repair': ('#F5E6D5', '#E5C4A0', '#7A5A3C'), 'salon-at-home': ('#FBE0E8', '#F2B3C6', '#C2577A'),
 'plumbing-electrical': ('#FBE9CF', '#F2CB8E', '#C97B2A'), 'event-help': ('#F3DDEB', '#E3B0D2', '#8E3B6E')}

def slug(s): return re.sub(r'[^a-z0-9]+', '-', s.lower()).strip('-')
def R(x, y, w, h, f, rx=10, s=True): return f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{rx}" fill="{f}" {ST if s else ""}/>'
def C(x, y, r, f, s=True): return f'<circle cx="{x}" cy="{y}" r="{r}" fill="{f}" {ST if s else ""}/>'
def P(d, f='none', s=True): return f'<path d="{d}" fill="{f}" {ST if s else ""}/>'
def L(d, col=INK, w=5): return f'<path d="{d}" fill="none" stroke="{col}" stroke-width="{w}" stroke-linecap="round" stroke-linejoin="round"/>'
def T(x, y, t, size=40, col=INK): return f'<text x="{x}" y="{y}" font-size="{size}" font-weight="700" text-anchor="middle" font-family="Georgia,serif" fill="{col}">{t}</text>'
def sparkle(x, y, r=12, f=YEL): return f'<path d="M{x} {y-r}L{x+r*.3} {y-r*.3}L{x+r} {y}L{x+r*.3} {y+r*.3}L{x} {y+r}L{x-r*.3} {y+r*.3}L{x-r} {y}L{x-r*.3} {y-r*.3}Z" fill="{f}" stroke="{INK}" stroke-width="3" stroke-linejoin="round"/>'
def drop(x, y, s=1, f=BLUE): return f'<path d="M{x} {y-22*s}C{x+18*s} {y} {x+16*s} {y+18*s} {x} {y+18*s}C{x-16*s} {y+18*s} {x-18*s} {y} {x} {y-22*s}Z" fill="{f}" stroke="{INK}" stroke-width="4" stroke-linejoin="round"/>'
def heart(x, y, s=1, f=RED): return f'<path d="M{x} {y+16*s}C{x-30*s} {y-4*s} {x-14*s} {y-26*s} {x} {y-10*s}C{x+14*s} {y-26*s} {x+30*s} {y-4*s} {x} {y+16*s}Z" fill="{f}" stroke="{INK}" stroke-width="4" stroke-linejoin="round"/>'

# ---------- props: drawn around (0,0), roughly 200 x 200 ----------
def p_ac(a): return R(-105,-70,210,90,CREAM,22)+L('M-80 0H80')+R(-80,8,160,8,GREY,4,False)+C(70,-40,6,GRN)+L('M-60 50q10 14 0 28M0 50q10 14 0 28M60 50q10 14 0 28',BLUE,6)
def p_geyser(a): return R(-55,-100,110,160,CREAM,38)+C(0,-45,20,YEL)+L('M0-45l10-10')+R(-14,60,28,34,GREY,6)+L('M-30 60v30M30 60v30')+sparkle(75,-70,12,RED)
def p_chimney(a): return P('M-90 -10L-45 -80H45L90 -10Z',CREAM)+R(-26,-130,52,52,GREY,6)+R(-80,-10,160,24,a,10)+C(-40,2,5,CREAM,False)+C(0,2,5,CREAM,False)+C(40,2,5,CREAM,False)+sparkle(95,-60,12)+sparkle(-100,40,9)
def p_microwave(a): return R(-105,-65,210,130,CREAM,18)+R(-85,-45,115,90,BLUE,10)+C(-27,0,24,CREAM)+C(62,-25,8,a)+C(62,5,8,YEL)+R(46,30,32,12,GREY,4)
def p_fridge(a): return R(-58,-105,116,210,CREAM,20)+L('M-58 -20H58')+L('M-40 -70v30M-40 10v40')+sparkle(80,-70,11,BLUE)+L('M72 -20l-6 12M85 -10l-10 6',BLUE,5)
def p_purifier(a): return R(-50,-105,100,190,CREAM,22)+R(-34,-86,68,70,BLUE,14)+drop(0,-48,.9,CREAM)+R(-16,20,32,18,GREY,5)+drop(0,62,.6)
def p_washer(a): return R(-85,-95,170,190,CREAM,20)+C(0,10,58,BLUE)+C(0,10,40,'#CFEFFA',False)+C(-20,-5,8,CREAM,False)+C(18,22,6,CREAM,False)+C(-55,-68,7,a)+C(-30,-68,7,YEL)+R(15,-76,56,16,GREY,6)
def p_laptop(a, lines=(RED,YEL,GRN,BLUE)): return R(-105,-80,210,135,'#3B2F28',14)+''.join(L(f'M{-80+i*8} {-55+i*22}h{40+(i*31)%70}',c,7) for i,c in enumerate(lines))+P('M-125 62H125L105 55H-105Z',GREY)
def p_laptop_design(a): return R(-105,-80,210,135,CREAM,14)+C(-45,-25,26,a)+P('M5 5L45-50 85 5Z',YEL)+R(10,-45,0,0,'none',0,False)+R(-70,20,60,18,PINK,8)+P('M-125 62H125L105 55H-105Z',GREY)
def p_phone(a): return R(-52,-100,104,200,'#3B2F28',22)+R(-42,-82,84,164,CREAM,12)+heart(0,-30,1.1)+L('M-28 20h56M-28 40h40',GREY,7)+C(0,70,0,'none',False)
def p_camera(a): return R(-100,-55,200,120,'#3B2F28',20)+C(0,10,44,GREY)+C(0,10,26,BLUE)+C(0,10,10,CREAM,False)+R(-70,-75,50,24,'#3B2F28',6)+C(72,-25,8,YEL)
def p_clapper(a): return R(-95,-25,190,105,'#3B2F28',10)+P('M-95 -30L95 -30 95 -70-95 -70Z',CREAM)+L('M-60 -70l-20 40M-10 -70l-20 40M40 -70l-20 40M90 -70l-20 40',INK,10)+P('M-25 5l50 25-50 25Z',YEL)
def p_timeline(a): return R(-110,-80,220,125,'#3B2F28',14)+P('M-20 -55l55 28-55 28Z',CREAM)+R(-100,62,200,16,GREY,8)+R(-100,62,90,16,RED,8)+C(-10,70,12,CREAM)
def p_document(a): return R(-70,-100,140,190,CREAM,12)+L('M-45 -60h90M-45 -30h90M-45 0h90M-45 30h50',GREY,8)+P('M50 90l56-56 22 22-56 56-30 8z',YEL)
def p_resume(a): return R(-70,-100,140,190,CREAM,12)+C(-30,-60,18,a)+L('M0 -70h50M0 -50h40',GREY,8)+L('M-50 -10h100M-50 20h100M-50 50h70',GREY,8)
def p_broom(a): return P('M-60 -20h70l-10 100h-50Z',BLUE)+L('M-70 -20h90')+L('M80 -110L30 30',INK,8)+P('M10 30L50 30 80 90H-10Z',YEL)+C(-90,-60,16,CREAM)+C(-60,-95,10,CREAM)+C(-100,-100,8,CREAM)+sparkle(100,-30,12)
def p_tub(a): return P('M-110 -10H110V30Q110 80 60 80H-60Q-110 80-110 30Z',CREAM)+L('M-80 80l-8 20M80 80l8 20')+C(-40,-40,22,'#CFEFFA')+C(10,-60,16,'#CFEFFA')+C(50,-35,24,'#CFEFFA')+L('M-110 -10H110')
def p_sofa(a): return R(-110,-30,220,90,a,26)+R(-85,-70,170,60,a,22)+R(-125,-15,38,82,a,16)+R(87,-15,38,82,a,16)+C(-35,-40,12,CREAM,False)+L('M-105 66v16M105 66v16')+sparkle(90,-90,12)
def p_window(a): return R(-90,-100,180,200,CREAM,10)+R(-76,-86,152,172,'#CFEFFA',4)+L('M0 -86V86M-76 0H76')+sparkle(-35,-45,14)+sparkle(40,35,10)+P('M95 80l30-30',INK)
def p_faucet(a): return P('M-90 -60h80q35 0 35 35v20',GREY)+R(-100,-80,60,40,CREAM,10)+R(-20,-10,36,20,GREY,6)+drop(15,50)+drop(15,92,.7)
def p_bulb(a): return C(0,-30,55,YEL)+R(-24,22,48,38,GREY,8)+L('M-14 72h28')+L('M-12 -20l12 24 12-24',INK,5)+L('M-95 -30h-24M95 -30h24M-70 -85l-16-16M70 -85l16-16M0 -105v-22',YEL,7)
def p_switch(a): return R(-95,-75,190,150,CREAM,18)+R(-65,-45,40,60,GREY,8)+R(-5,-45,40,60,GREY,8)+R(55,-45,25,60,GREY,8)+C(-45,-20,6,GRN)+C(15,-20,6,RED)+L('M-95 95q-30 20-5 30',RED,7)+sparkle(100,-70,12)
def p_fan(a): return L('M0-110V-70')+C(0,-50,24,CREAM)+P('M0 -50Q-80 -90 -100 -50Q-60 -20 0 -50Z',a)+P('M0 -50Q60 -110 100 -70Q80 -20 0 -50Z',BLUE)+P('M0 -50Q-20 30 40 50Q60 0 0 -50Z',YEL)
def p_scissors(a): return L('M-60 80L40 -60')+L('M60 80L-40 -60')+C(-70,95,22,'none')+C(70,95,22,'none')+C(0,10,7,YEL)+R(-30,-110,60,16,CREAM,5)+L('M-22 -95v-12M-8 -95v-12M6 -95v-12M20 -95v-12',INK,4)
def p_nails(a): return R(-30,-20,60,100,PINK,18)+R(-18,-60,36,42,INK,6)+L('M-18 15h36',CREAM,6)+C(75,-30,18,YEL)+C(100,-50,12,PINK)+C(55,-60,12,PINK)+sparkle(-70,-40,14)
def p_spa(a): return P('M0 -40Q-50 -50 -70 -100Q-10 -100 0 -40Z',GRN)+P('M0 -40Q50 -50 70 -100Q10 -100 0 -40Z',GRN)+P('M0 -40Q-25 0 0 40Q25 0 0 -40Z',PINK)+R(-80,50,160,40,CREAM,16)+drop(-95,-20,.8)+drop(100,10,.7)
def p_balloons(a): return L('M-60 -10Q-50 60 -10 110')+L('M10 -40Q0 40 -10 110')+L('M70 -10Q50 60 -10 110')+C(-60,-50,38,RED)+C(10,-80,42,YEL)+C(70,-45,38,BLUE)+heart(10,-80,.6,CREAM)
def p_cake(a): return R(-90,10,180,70,PINK,14)+R(-65,-30,130,46,CREAM,14)+L('M-90 30q22 20 45 0t45 0 45 0',CREAM,8)+R(-5,-65,10,34,BLUE,3)+P('M0 -95q-12 18 0 26 12-8 0-26Z',YEL)+C(-35,-12,6,RED,False)+C(35,-12,6,RED,False)
def p_speaker(a): return R(-65,-100,130,200,'#3B2F28',20)+C(0,-45,26,GREY)+C(0,-45,10,'#3B2F28',False)+C(0,35,40,GREY)+C(0,35,16,'#3B2F28',False)+L('M85 -60v50',INK,6)+C(75,-8,12,YEL)+L('M105 -10v40',INK,6)+C(95,32,12,PINK)
def p_mandap(a): return L('M-90 100V-20Q-90 -100 0 -100T90 -20V100',YEL,12)+C(-90,-10,18,PINK)+C(-70,-60,16,RED)+C(-30,-90,18,PINK)+C(30,-90,18,RED)+C(70,-60,16,PINK)+C(90,-10,18,RED)+C(0,-100,16,YEL)+R(-50,60,100,40,a,8)+L('M-26 60v-24h52v24',CREAM)
def p_mehendi(a): return P('M-50 90Q-70 20-55-20L-55-70Q-55-85-40-85T-25-70L-25-30 -20-95Q-18-110-5-108T10-95L10-30 20-100Q24-112 36-108T45-95L40-20 55-60Q65-72 76-64T80-48L60 20Q55 80 30 90Z',PINK)+L('M-25 40q15-20 30 0M-25 62q15-20 30 0',a,5)+sparkle(95,-80,12)
def p_board(a): return R(-110,-85,220,150,'#2F5D50',12)+L('M-110 65h220',GREY,8)+T(-45,-15,'2 + 3',46,CREAM)+T(45,35,'= 5',46,YEL)+L('M-80 55l40-20',CREAM,6)
def p_math(a): return R(-110,-85,220,150,'#2F5D50',12)+T(-50,-10,'x²',58,CREAM)+T(40,-10,'÷',58,YEL)+T(0,45,'π ∑ 9',36,CREAM)
def p_cart(a): return L('M-110 -80h40l30 110h110l20-80H-60')+C(-30,70,16,YEL)+C(60,70,16,YEL)+R(-40,-50,40,40,PINK,6)+R(10,-50,40,40,BLUE,6)
def p_invite(a): return R(-100,-65,200,140,CREAM,12)+P('M-100 -60L0 25 100 -60',GREY)+heart(0,-5,1.3)+C(70,70,0,'none',False)+sparkle(105,-80,13)+sparkle(-110,60,9,PINK)
def p_db(a): return ''.join(f'<ellipse cx="0" cy="{y}" rx="80" ry="24" fill="{c}" {ST}/><path d="M-80 {y}v40a80 24 0 0 0 160 0v-40" fill="{c}" {ST}/>' if False else f'<path d="M-80 {y}v36a80 26 0 0 0 160 0v-36" fill="{c}" {ST}/><ellipse cx="0" cy="{y}" rx="80" ry="26" fill="{c}" {ST}/>' for y,c in [(35,GRN),(-15,BLUE),(-65,YEL)])+C(40,-5,0,'none',False)
def p_mic(a): return R(-32,-100,64,110,GREY,32)+L('M-55 -20v30q0 50 55 50t55-50v-30')+L('M0 60v40M-30 100h60')+L('M-18 -70h36M-18 -45h36',INK,4)
def p_plates(a): return P('M-105 30Q-105 -70 0 -70T105 30Z',CREAM)+C(0,-82,12,GREY)+R(-120,30,240,18,GREY,9)+sparkle(-85,-60,12)+sparkle(95,-55,10)
def p_battery(a): return R(-95,-55,170,110,CREAM,16)+R(75,-25,22,50,GREY,6)+R(-80,-40,90,80,GRN,8)+P('M-5-25l-25 35h28l-12 32 38-45h-28z',YEL)
def p_pump(a): return R(-90,-30,110,90,a,18)+R(20,-10,60,50,GREY,8)+R(-70,60,70,20,INK,6)+L('M80 15h30V-60',GREY,16)+drop(110,-90,.8)+C(-60,10,12,CREAM)
def p_plunger(a): return L('M20 -110L-5 40',INK,10)+P('M-45 40Q-5 -10 40 40Z',RED)+drop(-60,85,.8)+R(-95,92,120,18,GREY,8)
def p_house(a): return P('M-100 0L0 -90 100 0Z',a)+R(-80,0,160,95,CREAM,6)+R(-18,30,36,65,YEL,6)+R(40,15,30,30,'#CFEFFA',4)+R(-70,15,30,30,'#CFEFFA',4)+sparkle(100,-70,13)+sparkle(-95,-60,9,BLUE)
def p_boxes(a): return R(-100,10,100,85,'#D9A66B',6)+R(5,40,95,55,'#E6B97F',6)+R(-70,-60,90,70,'#E6B97F',6)+L('M-50 10v-30M-100 45h100M-50 -60v-0',INK,5)+heart(60,-30,.9)
def p_speech(a): return P('M-105 -70H20V10H-50L-85 40V10H-105Z',CREAM)+P('M30 10H110V80H85V105L55 80H30Z',a)+T(-45,-18,'A',46)+T(70,56,'अ',40,CREAM)
def p_beard(a): return P('M-90 0Q-45 -50 0 -15Q45 -50 90 0Q60 40 0 30Q-60 40-90 0Z',INK)+L('M-30 60h60',INK,0)+R(60,35,70,24,GREY,8)+L('M70 47h50')+sparkle(-100,-60,12)
def p_graph(a): return R(-105,-90,210,170,CREAM,12)+R(-80,0,34,60,a,4)+R(-30,-40,34,100,YEL,4)+R(20,-70,34,130,GRN,4)+L('M-95 65H95M-95 65V-80',INK,4)
def p_cap(a): return P('M0 -70L110 -20 0 30-110-20Z','#3B2F28')+P('M-60 5v50Q0 90 60 55V5L0 30Z',a)+L('M100 -15v55',YEL,6)+C(100,45,9,YEL)
def p_book(a): return P('M0 -50Q-50 -80-105 -60V70Q-50 50 0 80Z',CREAM)+P('M0 -50Q50 -80 105 -60V70Q50 50 0 80Z',a)+L('M-80 -30q40-10 65 10M-80 5q40-10 65 10',GREY,5)+sparkle(95,-95,12)
def p_tag(a): return R(-90,-10,130,100,'#D9A66B',8)+P('M20 -70h70l50 50-70 70-50-50Z',CREAM)+C(90,-35,8,'none')+L('M60 -50l50 50',GREY,5)
def p_palette(a): return P('M-5 -85C-85 -85-115 -20-95 30-80 80-20 95 30 85 60 80 40 40 70 30 110 20 115-85-5-85Z',CREAM)+C(-45,-35,17,RED)+C(0,-52,17,YEL)+C(45,-30,17,GRN)+C(-60,22,17,BLUE)+L('M60 85l60-170',INK,8)
def p_logo(a): return P('M0 -95L82 -48V48L0 95-82 48V-48Z',a)+P('M0 -42l14 29 32 4-23 23 6 32-29-16-29 16 6-32-23-23 32-4Z',YEL)
def p_ytplay(a): return R(-105,-65,210,130,RED,34)+P('M-22 -35L45 0-22 35Z',CREAM)+sparkle(100,-75,12)
def p_calendar(a): return R(-95,-85,190,170,CREAM,14)+R(-95,-85,190,45,a,14)+L('M-50 -100v25M50 -100v25')+''.join(C(-55+i*37,-5+j*38,8,GREY if (i+j)%3 else a,False) for i in range(4) for j in range(2))
def p_globe(a): return C(0,0,90,BLUE)+L('M-90 0H90M0 -90V90')+f'<ellipse cx="0" cy="0" rx="40" ry="90" fill="none" {ST}/>'+P('M-70 -35q25-15 35 10t-20 35q-20-20-15-45Z',GRN,False)
def p_pen(a): return P('M-80 90L-90 120 -55 108Z',CREAM)+P('M-80 90L60 -50 90 -20-50 120Z',YEL)+P('M60 -50L90-80Q100-90 110-80L120-70Q130-60 120-50L90-20Z',PINK)
def p_bug(a): return f'<ellipse cx="0" cy="10" rx="60" ry="70" fill="{RED}" {ST}/>'+L('M0 -60V80')+C(-25,0,10,INK,False)+C(28,25,10,INK,False)+C(-20,45,8,INK,False)+C(0,-70,24,INK)+L('M-60 -10l-35-15M-60 25l-38 10M60 -10l35-15M60 25l38 10M-14-92l-14-20M14-92l14-20',INK,5)
def p_cleanup(a): return P('M-55 -50H55L45 90H-45Z',GREY)+L('M-65 -50H65')+L('M-20 -20v80M20 -20v80',INK,4)+C(-90,60,0,'none',False)+P('M70 40l35 -20 8 18-35 22Z',YEL)+sparkle(-85,-30,13)
def p_moving(a): return p_boxes(a)
def p_wave(a): return L('M-100 0q25-50 50 0t50 0 50 0 50 0',a,10)+L('M-100 40q25-50 50 0t50 0 50 0 50 0',BLUE,10)

PROPS = {k[2:]: v for k, v in list(globals().items()) if k.startswith('p_')}

# title -> (main prop, small accessory prop)
J = {
 'AC & Appliance Repair': {
  'AC gas refill and leak check': ('ac','plunger'), 'AC installation (split)': ('ac','boxes'), 'AC service & gas check': ('ac','battery'),
  'Geyser repair and service': ('geyser','faucet'), 'Kitchen chimney deep clean': ('chimney','broom'), 'Microwave oven repair': ('microwave','bulb'),
  'Refrigerator repair and gas check': ('fridge','plunger'), 'RO water purifier service': ('purifier','faucet'),
  'Split AC service (foam jet wash)': ('ac','broom'), 'Washing machine repair': ('washer','faucet'), 'Window AC service': ('ac','window')},
 'Design': {
  'Brochure and flyer design for your business': ('document','palette'), 'Event poster and banner design': ('document','balloons'),
  'I will design a modern minimal logo': ('logo','pen'), 'I will design a professional business logo': ('logo','palette'),
  'Instagram post and story templates (set of 12)': ('phone','palette'), 'Product packaging label design': ('tag','palette'),
  'Resume and LinkedIn banner design': ('resume','palette'), 'Social media branding kit with colours and fonts': ('palette','phone'),
  'Social media post pack (10 designs)': ('phone','heart'), 'Visiting card and letterhead design': ('invite','pen'),
  'Wedding invitation card (digital and print ready)': ('invite','mandap'), 'YouTube thumbnail design (pack of 5)': ('ytplay','palette')},
 'Event Help': {
  'Balloon decor for baby shower': ('balloons','heart'), 'Birthday party decoration': ('cake','balloons'), 'Birthday party setup & decoration': ('balloons','cake'),
  'Catering assistants and servers (team of 5)': ('plates','cake'), 'DJ and sound system setup': ('speaker','mic'), 'Event cleanup crew': ('cleanup','broom'),
  'Haldi and mehendi function decoration': ('mandap','mehendi'), 'Mehendi artist for events': ('mehendi','mandap'), 'Photographer for small events': ('camera','balloons'),
  'Stage and mandap decoration': ('mandap','balloons'), 'Wedding hall helpers (team of 4)': ('mandap','boxes')},
 'Home Cleaning': {
  'Balcony and window cleaning': ('window','broom'), 'Bathroom cleaning (per bathroom)': ('tub','broom'), 'Deep home cleaning (1BHK)': ('house','broom'),
  'Deep home cleaning (2BHK)': ('house','sofa'), 'Deep home cleaning (3BHK)': ('house','tub'), 'Kitchen & bathroom deep clean': ('tub','chimney'),
  'Kitchen deep clean': ('chimney','broom'), 'Move-in and move-out cleaning': ('boxes','broom'), 'Post-party cleanup': ('cleanup','balloons'),
  'Sofa and carpet shampooing': ('sofa','broom'), 'Water tank cleaning': ('purifier','broom')},
 'Plumbing & Electrical': {
  'Basic electrical fixes (per visit)': ('bulb','switch'), 'Bathroom fittings installation': ('faucet','tub'), 'Ceiling fan installation': ('fan','switch'),
  'Drain blockage cleaning': ('plunger','faucet'), 'Full home electrical safety check': ('switch','house'), 'Inverter and battery check': ('battery','bulb'),
  'Light and chandelier fitting': ('bulb','fan'), 'MCB and fuse box repair': ('switch','battery'), 'Switchboard and wiring repair': ('switch','bulb'),
  'Tap and leak repair': ('faucet','plunger'), 'Water pump repair': ('pump','faucet')},
 'Salon at Home': {
  'Beard trim and grooming': ('beard','scissors'), 'Facial and cleanup at home': ('spa','nails'), 'Full-body waxing': ('spa','heart'),
  'Hair spa treatment': ('spa','scissors'), 'Haircut for men at home': ('scissors','beard'), 'Manicure and pedicure': ('nails','spa'),
  'Threading and face waxing': ('spa','scissors'), "Women's haircut and styling": ('scissors','heart')},
 'Tutoring': {
  '1-hour Python & SQL tutoring session': ('laptop','db'), '1-hour Python tutoring for beginners': ('laptop','book'),
  'BCA project guidance and viva preparation': ('cap','laptop'), 'C and C++ programming doubt-clearing session': ('laptop','bug'),
  'Communication skills and interview preparation': ('speech','resume'), 'Excel and data analysis for beginners': ('graph','laptop'),
  'Java programming crash course (5 sessions)': ('laptop','book'), 'Maths tuition for class 9 to 10 (per hour)': ('math','pen'),
  'Spoken English practice (4 sessions)': ('speech','book'), 'SQL and database basics class': ('db','laptop'),
  'Web development basics for students (HTML, CSS, JS)': ('laptop','globe')},
 'Video Editing': {
  'Add captions and subtitles to your video': ('timeline','speech'), 'Colour grading and video cleanup': ('timeline','palette'),
  'Corporate promo video editing': ('timeline','graph'), 'Edit your YouTube video (up to 5 minutes)': ('ytplay','clapper'),
  'Instagram reels editing (pack of 5)': ('phone','clapper'), 'Intro and outro animation for your channel': ('ytplay','wave'),
  'Podcast video clip creation': ('mic','clapper'), 'Product demo video editing': ('timeline','boxes'),
  'Short film trailer editing': ('clapper','camera'), 'Wedding highlight video editing': ('timeline','heart'),
  'YouTube video editing (up to 10 minutes)': ('ytplay','timeline')},
 'Web Development': {
  'Convert your Figma design to HTML and CSS': ('laptop_design','laptop'), 'Database design and SQL queries help': ('db','laptop'),
  'Fix bugs in your PHP / MySQL project': ('laptop','bug'), 'Fix bugs in your PHP or JavaScript project': ('laptop','bug'),
  'I will build a responsive business website': ('laptop_design','phone'), 'Landing page design and development': ('laptop_design','palette'),
  'Make your website mobile friendly': ('phone','laptop'), 'Online store with cart and checkout (PHP and MySQL)': ('cart','laptop'),
  'PHP and MySQL web application development': ('laptop','db'), 'Portfolio website for students and freelancers': ('laptop_design','cap'),
  'Responsive business website using HTML, CSS and JavaScript': ('laptop_design','phone'), 'WordPress website setup and customisation': ('laptop_design','globe')},
 'Writing': {
  'Blog article writing (1000 words, SEO friendly)': ('document','globe'), 'English to Gujarati translation (per 1000 words)': ('speech','book'),
  'Hindi to English translation (per 1000 words)': ('speech','book'), 'Product description writing (10 products)': ('tag','document'),
  'Proofreading and editing of your document': ('document','pen'), 'Resume and cover letter writing': ('resume','pen'),
  'Script writing for a short video': ('document','clapper'), 'Social media captions for one month': ('calendar','phone'),
  'Technical documentation and user manual writing': ('book','laptop'), 'Website content for up to 5 pages': ('laptop_design','document')},
}
PROPS['heart'] = lambda a: heart(0, 0, 3.2)
PROPS['laptop_design'] = p_laptop_design

SKIN = ['#F2C9A5', '#E3A982', '#C98A62', '#9C6644']
HAIR = ['#2B2118', '#4A3326', '#7A4B2A', '#1E1A2E']

def person(rnd, shirt):
    skin = rnd.choice(SKIN); hair = rnd.choice(HAIR); style = rnd.choice(['short', 'long', 'bun'])
    s = ''
    if style == 'long': s += f'<path d="M-62 -10Q-70 -95 0 -100T62 -10V70H-62Z" fill="{hair}" {ST}/>'
    s += f'<path d="M-70 150Q-70 70 0 66T70 150V175H-70Z" fill="{shirt}" {ST}/>'                   # body
    s += f'<rect x="-14" y="46" width="28" height="30" rx="10" fill="{skin}" {ST}/>'                 # neck
    s += f'<ellipse cx="0" cy="0" rx="52" ry="58" fill="{skin}" {ST}/>'                              # head
    if style == 'bun': s += f'<circle cx="0" cy="-70" r="20" fill="{hair}" {ST}/>'
    s += f'<path d="M-54 -8Q-56 -62 0 -60T54 -8Q30 -34 0 -34T-54 -8Z" fill="{hair}" {ST}/>'         # fringe
    s += '<circle cx="-18" cy="6" r="5" fill="#2B2118"/><circle cx="18" cy="6" r="5" fill="#2B2118"/>'
    s += f'<path d="M-18 26Q0 44 18 26" fill="none" stroke="{INK}" stroke-width="5" stroke-linecap="round"/>'
    s += '<circle cx="-34" cy="22" r="8" fill="#F28B82" fill-opacity=".45"/><circle cx="34" cy="22" r="8" fill="#F28B82" fill-opacity=".45"/>'
    return s

W, H = 800, 500
n = 0
for cat, titles in J.items():
    light, deep, accent = PAL[slug(cat)]
    for title, (main, acc) in titles.items():
        rnd = random.Random(title)
        blobs = ''.join(f'<circle cx="{rnd.randint(0, W)}" cy="{rnd.randint(0, 330)}" r="{rnd.randint(50, 140)}" fill="#fff" fill-opacity="{rnd.choice([.25, .35, .45])}"/>' for _ in range(4))
        big = PROPS[main](accent)
        small = PROPS[acc](accent)
        svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" preserveAspectRatio="xMidYMid slice">'
               f'<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{light}"/><stop offset="1" stop-color="{deep}"/></linearGradient></defs>'
               f'<rect width="{W}" height="{H}" fill="url(#g)"/>{blobs}'
               f'<rect y="395" width="{W}" height="105" fill="{accent}" fill-opacity=".28"/>'
               f'<ellipse cx="545" cy="400" rx="150" ry="14" fill="{INK}" fill-opacity=".12"/><ellipse cx="215" cy="410" rx="95" ry="12" fill="{INK}" fill-opacity=".12"/>'
               f'<g transform="translate(215 205) scale(1.35)">{person(rnd, accent)}</g>'
               f'<g transform="translate(545 262) scale(1.25)">{big}</g>'
               f'<g transform="translate(700 100) scale(.5)">{small}</g></svg>')
        open(os.path.join(OUT, 'job-' + slug(title) + '.svg'), 'w', encoding='utf8').write(svg)
        n += 1
print(n, 'illustrated covers written')
