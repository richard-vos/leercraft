"""Controleert de gegevens van Smaakmakers zonder grenzen: 30 landen, 3 gerechten, volledige tips."""
import json
from pathlib import Path

root = Path(__file__).resolve().parents[1]
data = json.loads((root / 'on2027' / 'landen.json').read_text(encoding='utf-8'))
assert len(data) == 30, len(data)
assert len({c['id'] for c in data}) == 30
for c in data:
    assert len(c['gerechten']) == 3, c['land']
    for d in c['gerechten']:
        for key in ('naam', 'soort', 'beschrijving', 'hoeveelheid', 'glutenvrij', 'lactosevrij'):
            assert d[key].strip(), (c['land'], key)
        assert d['ingredienten'], (c['land'], d['naam'])
        assert d['hoeveelheid'].startswith('Voor 5 personen, in hapjesformaat: '), d['naam']
        # Elk ingrediënt heeft een hoeveelheid (getal) of is expliciet een kruid/blik/bosje.
        for ing in d['ingredienten']:
            assert any(ch.isdigit() for ch in ing), (d['naam'], ing)
# De geheime pagina mag niet vindbaar zijn via de hoofdsite.
for name in ('sitemap.xml', 'robots.txt', 'index.html'):
    assert 'on2027' not in (root / name).read_text(encoding='utf-8'), name
assert 'on2027' not in (root / 'scripts' / 'seo-pages.json').read_text(encoding='utf-8')
print('on2027: ok')
