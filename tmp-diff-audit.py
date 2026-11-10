from PIL import Image, ImageChops

def stats(a, b, label):
    ia = Image.open(a).convert('RGB')
    ib = Image.open(b).convert('RGB')
    diff = ImageChops.difference(ia, ib)
    h = diff.histogram()
    gray = diff.convert('L')
    px = list(gray.getdata())
    n = len(px)
    mean = sum(px)/n
    mx = max(px)
    over2 = sum(1 for v in px if v > 2)/n*100
    over6 = sum(1 for v in px if v > 6)/n*100
    over12 = sum(1 for v in px if v > 12)/n*100
    print(f'{label}: mean={mean:.2f} max={mx} >2={over2:.1f}% >6={over6:.1f}% >12={over12:.1f}%')

stats('audit-hero-backdrop-on.png','audit-hero-backdrop-off.png','hero')
stats('audit-sebaran-backdrop-on.png','audit-sebaran-backdrop-off.png','sebaran')
