"""Generate original, lightweight decorative resource backgrounds (not lesson images)."""
from pathlib import Path
import math
import random
import re
import sys
from PIL import Image, ImageDraw, ImageColor

ROOT = Path(__file__).resolve().parent.parent
OUT = ROOT / "assets/resource-themes"
OUT.mkdir(exist_ok=True)
palette_text = (ROOT / "app/design.php").read_text().split("const SECTION_COLORS")[0]
palettes = {key: tuple(ImageColor.getrgb("#" + c) for c in colors.split("','"))
            for key, colors in re.findall(r"'([a-z]+)'=>\['([0-9A-F',]+)'\]", palette_text)}
W, H = 960, 540

def blend(a, b, alpha):
    return tuple(round(x + (y - x) * alpha) for x, y in zip(a, b))

def background(key, colors, dark):
    tone, accent, sheet, pop = colors
    base = tone if dark else sheet
    color = lambda strength: blend(base, pop if dark else accent, strength)
    soft = lambda strength: blend(base, pop, strength)
    im = Image.new("RGB", (W, H), base)
    d = ImageDraw.Draw(im)
    rng = random.Random(key)
    def line(coords, strength=.16, width=2):
        d.line(coords, fill=color(strength), width=width)
    if key == "grove":
        # Fronds grow from the outer corners, leaving the teaching area clear.
        for sx, sy, dx, dy in [(0, H, 1, -1), (W, 0, -1, 1)]:
            for angle in (.16, .45, .78, 1.07):
                end = (sx + dx * math.cos(angle) * 190, sy + dy * math.sin(angle) * 190)
                line([(sx, sy), end], .34, 3)
                for i in range(2, 7):
                    t = i / 7
                    x, y = sx + (end[0]-sx)*t, sy + (end[1]-sy)*t
                    for side in (-1, 1):
                        ax, ay = x + dx*math.cos(angle+side*.85)*32, y + dy*math.sin(angle+side*.85)*32
                        d.ellipse((min(x,ax)-7,min(y,ay)-6,max(x,ax)+7,max(y,ay)+6),fill=color(.11+i*.022))
        d.rectangle((16,16,W-16,H-16),outline=color(.23),width=2)
    elif key == "tide":
        for band in range(4):
            points=[(x,H-16-band*15+math.sin(x/110+band*.45)*10) for x in range(0,W+1,8)]
            d.polygon(points+[(W,H),(0,H)],fill=color(.12+band*.08))
        for i in range(4):
            line([(x,32+i*9+math.sin(x/100+i*.5)*5) for x in range(0,W+1,10)],.11+i*.014)
    elif key == "clay":
        for x in range(-40,W+65,58):
            for y in (0,H):
                d.polygon([(x,y),(x+29,y+(-1 if y else 1)*36),(x+58,y),(x+29,y+(-1 if y else 1)*10)],fill=color(.19))
                d.ellipse((x+21,y-8,x+37,y+8),fill=soft(.46))
        d.rectangle((14,14,W-14,H-14),outline=color(.30),width=2)
    elif key == "iris":
        for r in range(44,240,28):
            d.ellipse((W-r,H-r,W+r,H+r),outline=color(.14+(r%3)*.016),width=15)
        for r in (56,96,136):
            d.ellipse((-r,-r,r,r),outline=color(.09),width=12)
    elif key == "lagoon":
        for y in range(H):
            for x in range(0,W,8):
                strength=.15*((x/W)**1.6)*((y/H)**.9)
                d.rectangle((x,y,min(W,x+7),y),fill=soft(strength) if not dark else color(strength))
        d.polygon([(W,0),(W-135,0),(W,119)],fill=color(.16))
        d.polygon([(0,H),(102,H),(0,H-76)],fill=color(.15))
    elif key == "berry":
        for x,y,r in [(12,10,85),(W-9,0,98),(W-18,H,96),(0,H-12,78)]:
            pts=[(x+math.cos(a/10*math.tau)*r*(.82+rng.random()*.35),y+math.sin(a/10*math.tau)*r*(.82+rng.random()*.35)) for a in range(10)]
            d.polygon(pts,fill=color(.19))
            d.ellipse((x-r*.45,y-r*.45,x+r*.45,y+r*.45),fill=soft(.42))
        for x in range(45,W-40,19):
            d.ellipse((x,26,x+3,29),fill=color(.25))
    elif key == "meadow":
        # Subtle hexagonal cells concentrated at the lower right.
        for row in range(6):
            for col in range(7):
                x=W-24-col*31; y=H-18-row*30+(col%2)*15
                if col+row<7:
                    points=[(x+math.cos(a*math.tau/6)*18,y+math.sin(a*math.tau/6)*18) for a in range(6)]
                    d.line(points+[points[0]],fill=color(.20),width=2)
        for i in range(5):
            x=18+i*20
            d.ellipse((x,15,x+8,23),fill=color(.34))
        line([(20,40),(W-20,40)],.17)
    elif key == "cosmos":
        for i in range(125):
            x,y=rng.randrange(W),rng.randrange(H)
            if 72<x<W-72 and 70<y<H-70 and i%3: continue
            r=rng.choice([1,1,2]);d.ellipse((x-r,y-r,x+r,y+r),fill=color(.18 if dark else .20))
        for x,y in [(45,80),(W-64,58),(W-62,H-55),(72,H-38)]:
            line([(x-10,y),(x+10,y)],.46)
            line([(x,y-10),(x,y+10)],.46)
        d.ellipse((W-112,-72,W+55,96),outline=color(.36),width=4)
        d.arc((W-164,-90,W+80,130),20,168,fill=color(.22),width=2)
    elif key == "sunrise":
        for i,pts in enumerate([[(0,H),(0,H-36),(171,H-69),(310,H-48),(510,H-93),(670,H-51),(W,H-81),(W,H)],[(0,H),(0,H-22),(250,H-38),(432,H-24),(698,H-54),(W,H-12),(W,H)]]):
            d.polygon(pts,fill=color(.14+i*.12))
        d.ellipse((W-94,13,W-27,80),fill=soft(.75 if not dark else .24))
        for j in range(2):
            line([(W-100,85+j*7),(W-24,85+j*7)],.16)
    elif key == "ink":
        d.rectangle((18,18,W-18,H-18),outline=color(.36),width=2)
        d.rectangle((28,28,W-28,H-28),outline=color(.10),width=1)
        d.rectangle((18,18,106,24),fill=color(.72))
        d.rectangle((W-106,H-24,W-18,H-18),fill=color(.72))
    elif key == "blueprint":
        for x in range(0,W,24):line([(x,0),(x,H)],.10 if x%96 else .19,1)
        for y in range(0,H,24):line([(0,y),(W,y)],.10 if y%96 else .19,1)
        for r in (20,39,58):
            d.ellipse((W-73-r,65-r,W-73+r,65+r),outline=color(.30),width=1)
        line([(W-146,65),(W,65)],.32)
        line([(W-73,0),(W-73,130)],.32)
    elif key == "notebook":
        for y in range(30,H,29):line([(0,y),(W,y)],.09,1)
        line([(33,0),(33,H)],.26)
        line([(39,0),(39,H)],.12)
        for y in range(54,H-15,74):
            d.ellipse((8,y,19,y+11),outline=color(.33),width=2)
        d.rectangle((W-92,0,W-28,14),fill=color(.32))
    elif key == "deepsea":
        # Depth contours run along the edges of a quiet, dark water column.
        for y in range(H):
            d.line((0,y,W,y),fill=color(.035+.065*(1-y/H)**3))
        for row in range(13):
            points=[(x,H-9-row*13+18*math.sin(x/100+row*.19)+20*math.cos(x/260))
                    for x in range(0,W+1,6)]
            line(points,.11+(row%4)*.027,2 if row%4==0 else 1)
        for row in range(4):
            line([(x,11+row*11+7*math.cos(x/67+row*.34)) for x in range(0,W+1,6)],.16)
        for x,y in [(48,84),(71,98),(36,112),(890,149),(908,137),(923,169),(860,97)]:
            d.ellipse((x-3,y-3,x+3,y+3),outline=color(.30),width=1)
    elif key == "laboratory":
        # Fine calibration marks and optical diagrams, placed outside the content area.
        for x in range(24,W-24,12):
            line([(x,20),(x,33 if x%60==0 else 26)],.30 if x%60==0 else .16)
        for y in range(72,466,18):
            line([(19,y),(27 if y%54 else 36,y)],.23)
        cx,cy=W-102,91
        for r in (21,37,55,70):
            d.ellipse((cx-r,cy-r,cx+r,cy+r),outline=color(.20),width=2)
        for angle in range(0,360,60):
            end=(cx+round(70*math.cos(math.radians(angle))),cy+round(70*math.sin(math.radians(angle))))
            line([(cx,cy),end],.26)
            x,y=end
            d.ellipse((x-5,y-5,x+5,y+5),fill=color(.39))
        for x,y in [(40,H-45),(67,H-72),(94,H-45),(121,H-67),(148,H-40)]:
            d.ellipse((x-6,y-6,x+6,y+6),fill=soft(.44),outline=color(.32),width=2)
        line([(40,H-45),(67,H-72),(94,H-45),(121,H-67),(148,H-40)],.35,2)
        line([(W-108,H-28),(W-24,H-28),(W-24,H-75)],.37,2)
    elif key == "evergreens":
        # Mountain silhouettes recede behind individual conifer shapes.
        d.polygon([(0,H),(0,456),(92,433),(164,461),(284,421),(433,465),(610,415),
                   (736,451),(853,422),(W,454),(W,H)],fill=color(.14))
        for layer in range(3):
            ground=H-57+layer*18
            ink=blend(base,(8,20,14),.26+layer*.16) if dark else color(.15+layer*.12)
            d.rectangle((0,ground+18,W,H),fill=ink)
            for x in range(-10,W+20,30-layer*4):
                h=rng.randrange(22,62)+(14 if x<145 or x>W-150 else 0)
                for level in (.0,.25,.48):
                    yy=ground-h+h*level
                    spread=h*(.19+level*.3)
                    d.polygon([(x,yy),(x-spread,yy+h*.52),(x+spread,yy+h*.52)],fill=ink)
        d.arc((W-119,24,W-56,87),180,470,fill=color(.37),width=2)
        for x,y in [(42,30),(63,54),(106,42),(833,69)]:
            d.ellipse((x,y,x+2,y+2),fill=color(.37))
    elif key == "canyon":
        for row in range(6):
            points=[(x,H-18-row*16-26*(x/W)**2+9*math.sin(x/96+row*.28))
                    for x in range(0,W+1,8)]
            d.polygon(points+[(W,H),(0,H)],fill=color(.30-row*.032))
            line(points,.35-row*.031)
        d.ellipse((54,28,116,90),fill=soft(.53),outline=color(.26),width=2)
        line([(29,42),(29,20),(143,20)],.40)
    elif key == "museum":
        d.rectangle((20,20,W-20,H-20),outline=color(.29),width=2)
        d.rectangle((31,31,W-31,H-31),outline=color(.13),width=1)
        for x,y,dx,dy in [(23,23,1,1),(W-23,23,-1,1),(23,H-23,1,-1),(W-23,H-23,-1,-1)]:
            d.polygon([(x,y),(x+dx*55,y),(x+dx*26,y+dy*26),(x,y+dy*55)],fill=soft(.42))
            line([(x+dx*3,y+dy*47),(x+dx*47,y+dy*3)],.46)
        d.rectangle((W//2-35,20,W//2+35,24),fill=color(.52))
    elif key == "aurora":
        for row in range(14):
            points=[(x,33+row*4+25*math.sin(x/148+row*.045)+10*math.cos(x/74))
                    for x in range(0,W+1,6)]
            line(points,.12+.09*math.sin(row/14*math.pi),4)
        for row in range(8):
            line([(x,H-39+row*3+16*math.cos(x/122+row*.11)) for x in range(0,W+1,6)],.12+row*.009,3)
        for x,y in [(48,119),(106,133),(910,109),(854,160),(48,426),(897,410)]:
            line([(x-5,y),(x+5,y)],.35)
            line([(x,y-5),(x,y+5)],.35)
    elif key == "orchard":
        for bx,by,dx,dy in [(24,H-24,1,-1),(W-24,27,-1,1)]:
            for i in range(4):
                x,y=bx+dx*i*26,by+dy*i*12
                line([(bx,by),(x,y),(x+dx*38,y+dy*46)],.34)
                for sign in (1,-1):
                    left,top=x+sign*16-15,y-28
                    d.ellipse((left,top,left+30,top+29),fill=color(.14+i*.031))
            x,y=bx+dx*109,by+dy*28
            d.ellipse((x-15,y-15,x+15,y+15),fill=soft(.62),outline=color(.32),width=2)
        for i in range(85):
            x,y=rng.randrange(W),rng.randrange(H)
            d.point((x,y),fill=color(.14))
    elif key == "metro":
        routes=[
            [(0,62),(71,62),(100,35),(264,35),(280,20),(W,20)],
            [(0,94),(95,94),(132,58),(201,58),(216,44),(W,44)],
            [(W,H-23),(801,H-23),(779,H-48),(670,H-48),(643,H-76),(562,H-76)],
        ]
        for index,route in enumerate(routes):
            pigment=color(.31) if index!=1 else soft(.65)
            d.line(route,fill=pigment,width=4)
            for x,y in route[1:-1]:
                d.ellipse((x-5,y-5,x+5,y+5),fill=base,outline=pigment,width=2)
    return im

for key in sys.argv[1:] or palettes:
    colors=palettes[key]
    for variant in ("light", "dark"):
        background(key, colors, variant == "dark").save(OUT / f"{key}-{variant}.jpg", quality=85, optimize=True, progressive=True)
    im = background(key, colors, False)
    # Decorative document band reuses the two edges of the classroom canvas.
    band=Image.new("RGB",(W,104),colors[2])
    band.paste(im.crop((0,0,W,52)),(0,0))
    band.paste(im.crop((0,H-52,W,H)),(0,52))
    band.save(OUT / f"{key}-band.jpg", quality=85, optimize=True)
print(f"Generated {len(list(OUT.glob('*.jpg')))} theme assets")
