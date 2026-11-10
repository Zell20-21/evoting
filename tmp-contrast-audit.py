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

im = Image.open('audit-hero-834-bgonly.png').convert('RGB')

def probe(name, rect, fg, threshold):
    x,y,w,h = rect
    worst = 99; count = 0; total = 0
    for yy in range(int(y), int(y+h), 2):
        for xx in range(int(x), int(x+w), 2):
            px = im.getpixel((xx,yy))
            c = contrast(fg, px)
            total += 1
            if c < threshold: count += 1
            if c < worst:
                worst = c; worstpx = px
    print(f'{name}: worst={worst:.2f} (bg={worstpx}) below {threshold}: {count}/{total} ({count/total*100:.1f}%)')

probe('h1 (large text, needs 3:1)', (16,176,768,106), (25,28,30), 3.0)
probe('body (needs 4.5:1)', (16,302,672,59), (88,65,65), 4.5)
probe('quick links (needs 4.5:1)', (16,454,768,21), (88,65,65), 4.5)
