from PIL import Image
im = Image.open('audit-01-hero-1440.png').convert('RGB')
y = 300
prev = None
for x in range(1440):
    p = im.getpixel((x, y))
    if prev is not None:
        d = sum(abs(a-b) for a, b in zip(p, prev))
        if d > 12:
            print(f'x={x} jump={d} {prev} -> {p}')
    prev = p
print('samples:', [(x, im.getpixel((x,y))) for x in (600,700,719,720,760,789,790,800,850,900,914,915,950,1000,1100,1150,1151,1200,1300)])
