from PIL import Image, ImageChops
for a,b,name in [('audit-hero-backdrop-on.png','audit-hero-backdrop-off.png','hero'),('audit-sebaran-backdrop-on.png','audit-sebaran-backdrop-off.png','sebaran')]:
    ia = Image.open(a).convert('RGB'); ib = Image.open(b).convert('RGB')
    diff = ImageChops.difference(ia, ib)
    diff = diff.point(lambda v: min(255, v*6))
    diff.save(f'audit-diff-{name}.png')
print('saved')
