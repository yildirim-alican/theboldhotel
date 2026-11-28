# Medya kalite skoru (kadraj sıralaması için): keskinlik, pozlama, kontrast, merkez/denge. Kullanım: python scripts/score-media.py  (numpy + Pillow)
# Çıktı media-source/scores.json; skorlar media.json'daki "score" alanına işlenir, oda listeleri iyiden kötüye sıralanır (banyolar sonda).
import json, os, sys
import numpy as np
from PIL import Image, ImageOps
import pathlib
F = str(pathlib.Path(__file__).resolve().parents[1]).replace(chr(92), '/') + '/'
m = json.load(open(F + 'src/data/seed/media.json', encoding='utf-8'))
items = [x for x in m if x.get('source')]

def load(path):
    im = Image.open(path); im.draft('RGB', (1400, 1400))
    im = ImageOps.exif_transpose(im).convert('RGB'); im.thumbnail((1200, 1200)); return im

def metrics(im):
    a = np.asarray(im.convert('L'), dtype=np.float32)
    lap = a[1:-1, 1:-1] * 4 - a[:-2, 1:-1] - a[2:, 1:-1] - a[1:-1, :-2] - a[1:-1, 2:]
    sharp = float(lap.var())
    mean = float(a.mean()) / 255
    hi = float((a > 250).mean()); lo = float((a < 8).mean())
    exposure = 1 - min(1, abs(mean - 0.46) / 0.46) - min(0.5, (hi + lo) * 4) * 0.5
    contrast = float(a.std()) / 255
    gx = np.abs(np.diff(a, axis=1))[:-1]; gy = np.abs(np.diff(a, axis=0))[:, :-1]
    e = gx + gy; h, w = e.shape; tot = e.sum() + 1e-6
    center = e[int(h * .2):int(h * .8), int(w * .2):int(w * .8)].sum() / tot
    left = e[:, :w // 2].sum(); right = e[:, w // 2:].sum()
    balance = 1 - abs(left - right) / (left + right + 1e-6)
    tiny = np.asarray(im.convert('L').resize((16, 16)), dtype=np.float32)
    tiny = (tiny - tiny.mean()) / (tiny.std() + 1e-6)
    return dict(sharp=sharp, exposure=exposure, contrast=contrast, center=float(center), balance=float(balance), tiny=tiny, w=im.width, h=im.height)

res = {}
for it in items:
    p = F + 'media-source/' + it['source']
    res[it['id']] = metrics(load(p))

def pct(vals, v): return float((np.array(vals) <= v).mean())
sh = [r['sharp'] for r in res.values()]
for i, r in res.items():
    r['score'] = round(100 * (0.34 * pct(sh, r['sharp']) + 0.22 * max(0, min(1, r['exposure'])) + 0.16 * min(1, r['contrast'] / 0.28) + 0.16 * r['center'] + 0.12 * r['balance']), 1)

ids = list(res)
# benzerlik: 16x16 normalize gri korelasyon (yatay kareler arasında)
sim = {}
for a in ids:
    for b in ids:
        if a < b and (res[a]['w'] > res[a]['h']) == (res[b]['w'] > res[b]['h']):
            sim[(a, b)] = float((res[a]['tiny'] * res[b]['tiny']).mean())
out = {i: {'score': r['score'], 'sharp': round(r['sharp']), 'exp': round(r['exposure'], 2), 'portrait': r['h'] > r['w']} for i, r in res.items()}
json.dump({'scores': out, 'sim': {f'{a}|{b}': round(v, 2) for (a, b), v in sim.items() if v > 0.55}}, open(F + 'media-source/scores.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
for i, r in sorted(out.items(), key=lambda kv: (kv[0].split('-')[0], -kv[1]['score'])):
    print(f"{i:42s} {r['score']:5.1f} sharp={r['sharp']:6d} exp={r['exp']:5.2f} {'P' if r['portrait'] else ''}")
print('\nbenzer çiftler (r>0.55):')
for (a, b), v in sorted(sim.items(), key=lambda kv: -kv[1]):
    if v > 0.6: print(f'  {v:.2f}  {a}  ~  {b}')
