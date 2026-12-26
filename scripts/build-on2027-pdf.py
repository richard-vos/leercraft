"""Bouwt on2027/smaakmakers-zonder-grenzen-2027.pdf uit on2027/landen.json.

Gebruik: py -3 scripts/build-on2027-pdf.py   (vereist reportlab)
"""
import json
from pathlib import Path

from reportlab.lib.colors import HexColor
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import HRFlowable, KeepTogether, PageBreak, Paragraph, SimpleDocTemplate, Spacer

ROOT = Path(__file__).resolve().parents[1]
FONT_CANDIDATES = [
    ('C:/Windows/Fonts/arial.ttf', 'C:/Windows/Fonts/arialbd.ttf'),
    ('/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'),
]


def register_fonts():
    # Een TrueType-lettertype is nodig voor tekens als ỏ, ı en ç (Vietnamees en Turks).
    for regular, bold in FONT_CANDIDATES:
        if Path(regular).exists() and Path(bold).exists():
            pdfmetrics.registerFont(TTFont('Body', regular))
            pdfmetrics.registerFont(TTFont('Body-Bold', bold))
            return
    raise SystemExit('Geen geschikt TrueType-lettertype gevonden.')


def esc(text):
    return text.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')


def main():
    register_fonts()
    countries = json.loads((ROOT / 'on2027' / 'landen.json').read_text(encoding='utf-8'))
    green, dark, grey = HexColor('#8a2fc2'), HexColor('#1f2a1f'), HexColor('#555555')
    s = {
        'title': ParagraphStyle('t', fontName='Body-Bold', fontSize=24, leading=28, textColor=green, spaceAfter=6),
        'lead': ParagraphStyle('l', fontName='Body', fontSize=11, leading=15, textColor=dark, spaceAfter=8),
        'country': ParagraphStyle('c', fontName='Body-Bold', fontSize=16, leading=20, textColor=green, spaceBefore=10, spaceAfter=4),
        'dish': ParagraphStyle('d', fontName='Body-Bold', fontSize=11.5, leading=14, textColor=dark, spaceBefore=6),
        'body': ParagraphStyle('b', fontName='Body', fontSize=9.5, leading=12.5, textColor=dark),
        'small': ParagraphStyle('s', fontName='Body', fontSize=8.5, leading=11, textColor=grey),
    }
    story = [
        Paragraph('Smaakmakers zonder grenzen 2027', s['title']),
        Paragraph('Samen eten met 30 landen. Elke deelnemer krijgt één land en maakt 2 of 3 gerechtjes, '
                  'elk in hapjesformaat (proefporties) voor 5 personen, uit de drie voorstellen van dat land of een eigen gerecht uit dat land. Bij elk gerecht staat hoe je het glutenvrij en '
                  'lactosevrij maakt.', s['lead']),
        Paragraph('Let op: dit zijn praktische tips, geen medisch advies. Lees altijd de etiketten van bouillon, '
                  'sojasaus, kruidenmixen, worst en saus, want gluten en lactose zitten vaak in verwerkte producten. '
                  'Bij coeliakie of een ernstige allergie: gebruik schoon keukengerei en bak niet in olie waarin '
                  'gluten is gebakken. Alle hoeveelheden zijn hapjesformaat (proefporties) voor 5 personen; zout, peper en olie of boter om in te bakken zijn niet meegeteld.', s['small']),
        Spacer(1, 4 * mm),
    ]
    rainbow = ['#d6246e', '#e8731a', '#b8920a', '#0f9b83', '#1f7fc4', '#6a3de8']
    for number, country in enumerate(countries):
        color = rainbow[number % len(rainbow)]
        block = [Paragraph(f"<font color='{color}'>{esc(country['land'])}</font>", s['country']),
                 HRFlowable(width='100%', thickness=2.5, color=HexColor(color), spaceAfter=2)]
        for d in country['gerechten']:
            block.append(Paragraph(f"{esc(d['naam'])} <font size=9 color='#555555'>({esc(d['soort'])})</font>", s['dish']))
            block.append(Paragraph(esc(d['beschrijving']), s['body']))
            block.append(Paragraph('<b>Hoeveelheid:</b> ' + esc(d['hoeveelheid']), s['body']))
            block.append(Paragraph('<b>Ingrediënten (hapjesformaat, 5 personen):</b> ' + esc(', '.join(d['ingredienten'])), s['body']))
            block.append(Paragraph('<b>Glutenvrij:</b> ' + esc(d['glutenvrij']), s['body']))
            block.append(Paragraph('<b>Lactosevrij:</b> ' + esc(d['lactosevrij']), s['body']))
        story.append(KeepTogether(block))

    def footer(canvas, doc):
        canvas.setFont('Body', 8)
        canvas.setFillColor(grey)
        canvas.drawString(18 * mm, 10 * mm, 'Smaakmakers zonder grenzen 2027')
        canvas.drawRightString(A4[0] - 18 * mm, 10 * mm, f'Pagina {doc.page}')

    out = ROOT / 'on2027' / 'smaakmakers-zonder-grenzen-2027.pdf'
    doc = SimpleDocTemplate(str(out), pagesize=A4, leftMargin=18 * mm, rightMargin=18 * mm,
                            topMargin=16 * mm, bottomMargin=18 * mm, title='Smaakmakers zonder grenzen 2027',
                            author='LeerCraft', invariant=True)
    doc.build(story, onFirstPage=footer, onLaterPages=footer)
    print('Geschreven:', out)


if __name__ == '__main__':
    main()
