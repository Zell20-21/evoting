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

# glyph regions and fg colors, per width, in hero coordinate space
regions = {
  'h1': ((16,168,900,300), (25,28,30), 3.0),
  'body': ((16,296,900,368), (88,65,65), 4.5),
  'quick': ((16,448,900,482), (88,65,65), 4.5),
}
for w in [1440,1280,1024,900,834,768]:
    a = Image.open(f'audit-hero-{w}-withtext.png').convert('RGB')
    b = Image.open(f'audit-hero-{w}-bgonly2.png').convert('RGB')
    W,H = a.size
    print(f'--- {w}px ---')
    # restrict to content column based on viewport
    left = 112 if w==1440 else 32 if w>=1024 else 16
    right = W - left
    for name,((x0,y0,x1,y1),fg,thr) in regions.items():
        xs, xe = max(left,x0), min(right,x1)
        worst=99; cnt=0; tot=0
        for yy in range(y0,min(y1,H)):
            for xx in range(xs,xe):
                pa = a.getpixel((xx,yy)); pb = b.getpixel((xx,yy))
                diff = sum(abs(u-v) for u,v in zip(pa,pb))
                if diff > 90:  # strong glyph pixel
                    c = contrast(fg, pb); tot += 1
                    if c < thr: cnt += 1
                    if c < worst: worst=c
        if tot == 0:
            print(f'  {name}: no glyph pixels found')
        else:
            print(f'  {name}: glyph px={tot}, worst={worst:.2f}, below {thr}: {cnt} ({cnt/tot*100:.1f}%)')
