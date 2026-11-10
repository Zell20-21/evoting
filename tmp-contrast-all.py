from PIL import Image

def lum(c):
    def f(v):
        v = v/255
        return v/12.92 if v <= 0.03928 else ((v+0.055)/1.055)**2.4
    r,g,b = c[:3]
    return 0.2126*f(r) + 0.7152*f(g) + 0.0722*f(b)

def contrast(fg, bg):
    l1, l2 = lum(fg), lum(bg)
    if l1 < l2: l1, l2 = l2, l1
    return (l1+0.05)/(l2+0.05)

cases = {
 768: {'h1': (16,177,736,106), 'body': (16,303,672,59), 'quick': (16,455,736,21)},
 900: {'h1': (16,177,768,106), 'body': (16,303,672,59), 'quick': (16,455,768,21)},
 1024: {'h1': (32,177,768,106), 'body': (32,303,672,59), 'quick': (32,455,768,21)},
 1280: {'h1': (32,177,768,106), 'body': (32,303,672,59), 'quick': (32,455,768,21)},
 1440: {'h1': (112,177,768,106), 'body': (112,303,672,59), 'quick': (112,455,768,21)},
}
fg = {'h1': (25,28,30), 'body': (88,65,65), 'quick': (88,65,65)}
thr = {'h1': 3.0, 'body': 4.5, 'quick': 4.5}
for w, rects in cases.items():
    im = Image.open(f'audit-hero-{w}-bgonly.png').convert('RGB')
    print(f'--- {w}px ---')
    for name, rect in rects.items():
        x,y,ww,hh = rect
        worst=99; cnt=0; tot=0
        for yy in range(y, y+hh, 2):
            for xx in range(x, x+ww, 2):
                px = im.getpixel((xx,yy)); c = contrast(fg[name], px); tot+=1
                if c < thr[name]: cnt+=1
                if c < worst: worst=c
        print(f'  {name}: worst={worst:.2f}, below {thr[name]}: {cnt}/{tot} ({cnt/tot*100:.1f}%)')
