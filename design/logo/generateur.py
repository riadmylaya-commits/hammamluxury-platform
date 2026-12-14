import os, cairosvg
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen

GREEN, GOLD, CREAM, WHITE = '#1f4d3f', '#c4753b', '#f7f2ea', '#ffffff'
GOLD_LIGHT = '#e9b07e'  # cuivre éclairci, réservé aux versions sur fond foncé (lisibilité de « Luxury » sur le vert)
HERE = os.path.dirname(os.path.abspath(__file__))
font = instantiateVariableFont(TTFont(f'{HERE}/polices/CormorantGaramond-VF.ttf'), {'wght': 600})
gs, cmap, upm = font.getGlyphSet(), font.getBestCmap(), font['head'].unitsPerEm

def text(s, size, x=0, y=0, tracking=0):
    """Texte converti en tracés (aucune police embarquée). Retourne (path d, largeur)."""
    sc = size / upm; pen = SVGPathPen(gs); cx = x
    for ch in s:
        g = cmap[ord(ch)]
        gs[g].draw(TransformPen(pen, (sc, 0, 0, -sc, cx, y)))
        cx += gs[g].width * sc + tracking
    return pen.getCommands(), cx - x - tracking

def S(w): return f'fill="none" stroke-width="{w}" stroke-linecap="round" stroke-linejoin="round"'

# ---- Symboles, dans un carré 200 x 200 ----
def m1(fg, ac):  # typographique : H à empattements, filet doré
    d, w = text('H', 190, 0, 0)
    return f'<path transform="translate({100 - w/2:.1f},163)" d="{d}" fill="{fg}"/><path d="M58 182H142" stroke="{ac}" {S(5)}/>'

def m2(fg, ac):  # H + silhouette : tête, ligne d'épaules en guise de barre, drapé
    return (f'<path d="M52 30V170M148 30V170" stroke="{fg}" {S(15)}/>'
            f'<circle cx="100" cy="64" r="12" fill="{ac}"/><circle cx="111" cy="51" r="6.5" fill="{ac}"/>'
            f'<path d="M52 120C72 118 86 108 89 94C92 86 108 86 111 94C114 108 128 118 148 120" stroke="{ac}" {S(7)}/>'
            f'<path d="M82 128C92 142 92 154 84 170M118 128C108 142 108 154 116 170" stroke="{ac}" {S(5)}/>')

def m3(fg, ac):  # H + vapeur : la barre ondule, trois volutes s'élèvent
    steam = ''.join(f'<path d="M{x} {y0}c-9 -9 9 -17 0 -26s9 -17 0 -26" stroke="{ac}" {S(5)}/>' for x, y0 in ((78, 84), (100, 76), (122, 84)))
    return (f'<path d="M50 30V170M150 30V170" stroke="{fg}" {S(15)}/>'
            f'<path d="M50 112C68 98 82 98 100 112S132 126 150 112" stroke="{fg}" {S(11)}/>' + steam)

def m4(fg, ac):  # monogramme HL : le second montant du H se prolonge en L
    return (f'<path d="M48 30V150M48 92H116M116 30V150" stroke="{fg}" {S(15)}/>'
            f'<path d="M116 150V170H160" stroke="{ac}" {S(15)}/>')

def m5(fg, ac):  # arche marocaine en fer à cheval, H à l'intérieur, étoile à huit branches
    star = 'M100 18l3.4 6.3 6.8-2.1-2.1 6.8 6.3 3.4-6.3 3.4 2.1 6.8-6.8-2.1-3.4 6.3-3.4-6.3-6.8 2.1 2.1-6.8-6.3-3.4 6.3-3.4-2.1-6.8 6.8 2.1z'
    return (f'<path d="M50 178V112C36 88 46 52 100 46C154 52 164 88 150 112V178" stroke="{fg}" {S(9)}/>'
            f'<path d="M78 96V164M122 96V164M78 130H122" stroke="{fg}" {S(12)}/>'
            f'<path d="{star}" fill="{ac}"/>')

MARKS = {1: ('typographique', m1), 2: ('h-silhouette', m2), 3: ('h-vapeur', m3), 4: ('monogramme-hl', m4), 5: ('arche', m5)}

def wordmark(fg, ac, size=96):
    d1, w1 = text('Hammam', size, 0, 0, 1)
    d2, w2 = text('Luxury', size, w1 + 1, 0, 1)
    return f'<path d="{d1}" fill="{fg}"/><path d="{d2}" fill="{ac}"/>', w1 + 1 + w2

def svg(w, h, body, bg=None):
    r = f'<rect width="{w}" height="{h}" fill="{bg}"/>' if bg else ''
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.0f} {h:.0f}" width="{w:.0f}" height="{h:.0f}">{r}{body}</svg>'

def lockup(n, fg, ac, bg=None):
    wm, ww = wordmark(fg, ac)
    if n == 1:  # logo purement typographique : nom seul + filet
        body = f'<g transform="translate(24,112)">{wm}</g><path d="M26 140H{24 + ww - 2:.0f}" stroke="{ac}" {S(3)}/>'
        return svg(ww + 48, 170, body, bg)
    body = f'<g transform="translate(10,0)">{MARKS[n][1](fg, ac)}</g><g transform="translate(232,132)">{wm}</g>'
    return svg(232 + ww + 30, 200, body, bg)

def symbol(n, fg, ac, bg=None): return svg(200, 200, MARKS[n][1](fg, ac), bg)

def icon(n, radius=44):  # icône carrée / favicon : symbole clair sur vert
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 240" width="240" height="240"><rect width="240" height="240" rx="{radius}" fill="{GREEN}"/>'
            f'<g transform="translate(20,20)">{MARKS[n][1](CREAM, GOLD)}</g></svg>')

def write(path, s):
    open(path, 'w').write(s)
    return path

if __name__ == '__main__':
    for n, (slug, _) in MARKS.items():
        d = f'{HERE}/proposition-{n}-{slug}'; os.makedirs(d, exist_ok=True)
        files = {
            'logo-fond-clair.svg': lockup(n, GREEN, GOLD), 'logo-fond-fonce.svg': lockup(n, CREAM, GOLD_LIGHT),
            'logo-monochrome-vert.svg': lockup(n, GREEN, GREEN), 'logo-monochrome-noir.svg': lockup(n, '#000000', '#000000'),
            'logo-monochrome-blanc.svg': lockup(n, WHITE, WHITE),
            'symbole-fond-clair.svg': symbol(n, GREEN, GOLD), 'symbole-fond-fonce.svg': symbol(n, CREAM, GOLD_LIGHT), 'symbole-monochrome.svg': symbol(n, GREEN, GREEN),
            'icone-carree.svg': icon(n), 'favicon.svg': icon(n, 52),
        }
        for name, s in files.items():
            p = write(f'{d}/{name}', s); base = p[:-4]
            if name.startswith('logo') or name.startswith('symbole'):
                cairosvg.svg2png(bytestring=s.encode(), write_to=base + '.png', output_width=1600 if name.startswith('logo') else 1024)
                cairosvg.svg2pdf(bytestring=s.encode(), write_to=base + '.pdf')
        cairosvg.svg2png(bytestring=files['icone-carree.svg'].encode(), write_to=f'{d}/icone-carree-1024.png', output_width=1024)
        cairosvg.svg2png(bytestring=files['icone-carree.svg'].encode(), write_to=f'{d}/icone-carree-512.png', output_width=512)
        cairosvg.svg2png(bytestring=files['icone-carree.svg'].encode(), write_to=f'{d}/apple-touch-icon-180.png', output_width=180)
        for px in (16, 32, 48):
            cairosvg.svg2png(bytestring=files['favicon.svg'].encode(), write_to=f'{d}/favicon-{px}.png', output_width=px)
        os.system(f'convert {d}/favicon-16.png {d}/favicon-32.png {d}/favicon-48.png {d}/favicon.ico')
    # planche de contrôle
    rows = ''
    for i, n in enumerate(MARKS):
        y = i * 230
        rows += f'<g transform="translate(20,{y+15})">{MARKS[n][1](GREEN, GOLD)}</g>'
        rows += f'<rect x="240" y="{y}" width="230" height="230" fill="{GREEN}"/><g transform="translate(255,{y+15})">{MARKS[n][1](CREAM, GOLD)}</g>'
        rows += f'<g transform="translate(500,{y+15})">{MARKS[n][1](GREEN, GREEN)}</g>'
        rows += f'<g transform="translate(740,{y+45}) scale(.62)">{lockup(n, GREEN, GOLD)[lockup(n, GREEN, GOLD).index(">")+1:-6]}</g>'
        rows += f'<g transform="translate(1400,{y+90}) scale(.2)">{icon(n)[icon(n).index(">")+1:-6]}</g><g transform="translate(1470,{y+105}) scale(.08)">{icon(n)[icon(n).index(">")+1:-6]}</g>'
    cairosvg.svg2png(bytestring=svg(1520, 1150, rows, CREAM).encode(), write_to=f'{HERE}/planche.png')
