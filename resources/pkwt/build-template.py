"""Build the canonical PKWT .docx template from the newer (Fuad) revision.

Position-based, reverse-order edits on word/document.xml so untouched markup
(notably the signature table) is preserved byte-for-byte.

Value replacement is by *content match*, not run index, because Word splits
"label: value" paragraphs into unpredictable run boundaries.
"""
import re, zipfile, os, html

SRC     = '/home/rizkydhani/www/projects/hris/DRAFT_PKWT__Fuad_Fahmi_Firdaus.docx'
DST     = '/home/rizkydhani/www/projects/hris/resources/pkwt/pkwt-template.docx'
doc     = None

PARA_RE = re.compile(r'<w:p[ >].*?</w:p>', re.S)
RUN_RE  = re.compile(r'<w:r(?: [^>]*)?>.*?</w:r>', re.S)

def spans(rx, s):
    return [(m.start(), m.end(), m.group(0)) for m in rx.finditer(s)]

def run_text(r):
    return ''.join(html.unescape(m) for m in
                   re.findall(r'<w:t(?:\s[^>]*)?>(.*?)</w:t>', r, re.S))

def para_text(p):
    return re.sub(r'\s+', ' ', ''.join(
        html.unescape(m) for m in
        re.findall(r'<w:t(?:\s[^>]*)?>(.*?)</w:t>', p, re.S))).strip()

def rpr_of(run):
    m = re.search(r'<w:rPr>.*?</w:rPr>', run, re.S)
    return m.group(0) if m else ''

def make_run(template_run, text):
    return f'<w:r>{rpr_of(template_run)}<w:t xml:space="preserve">{text}</w:t></w:r>'

def collapse(p, lo, hi, text):
    rs = spans(RUN_RE, p)
    return p[:rs[lo][0]] + make_run(rs[lo][2], text) + p[rs[hi][1]:]

def find_value_span(p, target):
    """Smallest contiguous run range whose concatenated text contains target."""
    rs = spans(RUN_RE, p)
    texts = [run_text(r[2]) for r in rs]
    best = None
    for i in range(len(texts)):
        acc = ''
        for j in range(i, len(texts)):
            acc += texts[j]
            if target in acc:
                if best is None or (j - i) < (best[1] - best[0]):
                    best = (i, j)
                break
    return best

def replace_value(p, target, token):
    sp = find_value_span(p, target)
    if not sp:
        raise SystemExit(
            f'Value not found: {target!r} in paragraph {para_text(p)[:70]!r}'
        )

    return collapse(p, sp[0], sp[1], token)

def marker(template_p, text):
    p = re.sub(r'<w:numPr>.*?</w:numPr>', '', template_p, flags=re.S)
    m = re.search(r'<w:pPr>.*?</w:pPr>', p, re.S)
    ppr = m.group(0) if m else ''
    return f'<w:p>{ppr}{make_run(spans(RUN_RE, template_p)[0][2], text)}</w:p>'

def variant(src_para, text):
    rs = spans(RUN_RE, src_para)
    texts = [run_text(t[2]).strip() for t in rs]
    first = next(i for i, t in enumerate(texts) if t)
    return collapse(src_para, first, len(rs) - 1, text)

def variant_keep_tail(src_para, head_text, tail_start='Selanjutnya'):
    """Rebuild a paragraph with new head text but keep the trailing runs.

    The weekly-rest sentence ends mid-run ("Jumat). Selanjutnya disebut
    dengan "), so the boundary run is split: its head is dropped (the new
    head text already ends the sentence), its tail keeps the original rPr,
    and every later run — notably the bold defined term "Istirahat
    Kerja" — is preserved byte-for-byte. Plain variant() would collapse
    those runs into the first run's non-bold rPr and silently drop the bold.
    """
    rs = spans(RUN_RE, src_para)
    texts = [run_text(t[2]) for t in rs]
    first = next(i for i, t in enumerate(texts) if t.strip())
    boundary = next(i for i in range(first, len(rs)) if tail_start in texts[i])
    tail_text = texts[boundary][texts[boundary].index(tail_start):]
    tail_run = (
        f'<w:r>{rpr_of(rs[boundary][2])}'
        f'<w:t xml:space="preserve">'
        f'{html.escape(tail_text, quote=False)}</w:t></w:r>'
    )
    return (
        src_para[:rs[first][0]]
        + make_run(rs[first][2], head_text + ' ')
        + tail_run
        + src_para[rs[boundary][1]:]
    )

def read_source_document(path):
    """Return word/document.xml from the source .docx as text."""
    if not os.path.isfile(path):
        raise SystemExit(f'Source draft not found: {path}')

    try:
        with zipfile.ZipFile(path) as archive:
            return archive.read('word/document.xml').decode('utf-8')
    except (zipfile.BadZipFile, KeyError) as exc:
        raise SystemExit(f'Cannot read {path}: {exc}') from exc


doc = read_source_document(SRC)

paras = [s[2] for s in spans(PARA_RE, doc)]
print(f'paragraphs: {len(paras)}')

edits = []
def edit(idx, new_para):
    s, e, _ = spans(PARA_RE, doc)[idx]
    edits.append((s, e, new_para))

# 1. Nomor
edit(2, replace_value(paras[2], '020/PKWT/MJG/IX/2026', '{{NOMOR}}'))

# 2. opening date sentence (collapse the variable run span Senin..2026)
rt = [run_text(t[2]).strip() for t in spans(RUN_RE, paras[4])]
lo, hi = rt.index('S'), rt.index('2026')
edit(4, collapse(paras[4], lo, hi,
    '{{HARI}}, tanggal {{TANGGAL_TERBILANG}} bulan {{BULAN}} tahun '
    '{{TAHUN_TERBILANG}} ({{TANGGAL_ISO}}'))  # next run supplies ')'

# 3. company signatory
edit(6, replace_value(paras[6], 'Rachel Luwih Budi', '{{NAMA_PERWAKILAN}}'))
edit(7, replace_value(paras[7], 'Head of Human Capital and General Affairs',
                          '{{JABATAN_PERWAKILAN}}'))

# 4. employee party block
edit(11, replace_value(paras[11], 'Fuad Fahmi Firdaus, S.T.', '{{NAMA_KARYAWAN}}'))
edit(12, replace_value(paras[12], 'Karanganyar', '{{TEMPAT_LAHIR}}'))
edit(13, replace_value(paras[13], '11 Agustus 1998', '{{TANGGAL_LAHIR}}'))
edit(14, replace_value(paras[14], 'Laki-laki', '{{JENIS_KELAMIN}}'))
edit(15, replace_value(paras[15], 'Perum Grand Baituna A.9', '{{ALAMAT}}'))
edit(16, '')                                  # continuation folded into {{ALAMAT}}
edit(17, replace_value(paras[17], '3313121108980002', '{{NIK}}'))

# 5. Jabatan / Departemen
edit(36, replace_value(paras[36], 'Facilities Maintenance Staff', '{{JABATAN}}'))
edit(37, replace_value(paras[37], 'Human Capital & General Affairs', '{{DEPARTEMEN}}'))

# 6. Pasal 6 dates (before the splice so indices stay valid)
edit(125, replace_value(paras[125], '6 Bulan', '{{DURASI}}'))
edit(126, replace_value(paras[126], '14 September 2026', '{{TANGGAL_MULAI}}'))
edit(127, replace_value(paras[127], '13 Maret 2027', '{{TANGGAL_BERAKHIR}}'))

# 7. Pasal 4 work-pattern variants
five = [
 'Jumlah hari kerja adalah sebanyak 5 (lima) hari, yaitu hari Senin, Selasa, Rabu, Kamis, dan Jumat.',
 'Waktu Kerja dalam 1 (satu) hari adalah sebanyak 8 (delapan) jam, dengan ketentuan sebagai berikut:',
 'Hari Senin sampai dengan hari Jumat berlangsung mulai pukul 08.00 (delapan nol nol) sampai dengan pukul 17.00 (tujuh belas nol nol).',
]
OPEN       = '{{#WORK_PATTERN_5_DAY}}'
CLOSE_FIVE = '{{/WORK_PATTERN_5_DAY}}'
OPEN_SIX   = '{{#WORK_PATTERN_6_DAY}}'
CLOSE      = '{{/WORK_PATTERN_6_DAY}}'
s89, e89, _ = spans(PARA_RE, doc)[89]
s91, e91, _ = spans(PARA_RE, doc)[91]
edits.append((s89, e91,
    marker(paras[89], OPEN)
    + ''.join(variant(paras[89 + i], five[i]) for i in range(3))
    + marker(paras[89], CLOSE_FIVE)
    + marker(paras[89], OPEN_SIX)
    + paras[89] + paras[90] + paras[91]
    + marker(paras[89], CLOSE)))

# 8. weekly rest: 2 days (5-day) vs 1 day (6-day)
REST6 = ('Karyawan berhak untuk memperoleh istirahat mingguan sebanyak 1 (satu) '
         'hari dalam 1 (satu) minggu (hari kerja Senin - Jumat).')
REST5 = REST6.replace('sebanyak 1 (satu) hari', 'sebanyak 2 (dua) hari')
rp = next((s for s in spans(PARA_RE, doc) if REST6 in para_text(s[2])), None)
if not rp:
    raise SystemExit('Weekly-rest anchor paragraph not found in source draft.')
edits.append((rp[0], rp[1],
    marker(rp[2], OPEN)
    + variant_keep_tail(rp[2], REST5)
    + marker(rp[2], CLOSE_FIVE)
    + marker(rp[2], OPEN_SIX)
    + variant_keep_tail(rp[2], REST6)
    + marker(rp[2], CLOSE)))

# 9. signature table employee name
ts = doc.index('<w:tbl>'); te = doc.index('</w:tbl>') + len('</w:tbl>')
tbl = doc[ts:te]
cell = spans(re.compile(r'<w:tc>.*?</w:tc>', re.S), tbl)[-1][2]
# The cell holds nothing but the employee name (Word splits it across runs),
# so collapse every run in it rather than only the matching one.
new_cell = collapse(cell, 0, len(spans(RUN_RE, cell)) - 1, '{{NAMA_KARYAWAN}}')
edits.append((ts, te, tbl.replace(cell, new_cell, 1)))

# apply in reverse
for s, e, rep in sorted(edits, key=lambda t: t[0], reverse=True):
    doc = doc[:s] + rep + doc[e:]

try:
    os.makedirs(os.path.dirname(DST), exist_ok=True)
    if os.path.exists(DST):
        os.remove(DST)

    with zipfile.ZipFile(SRC) as zin, zipfile.ZipFile(DST, 'w', zipfile.ZIP_DEFLATED) as zout:
        for item in zin.infolist():
            data = zin.read(item.filename)
            if item.filename == 'word/document.xml':
                data = doc.encode('utf-8')
            zout.writestr(item, data)
except OSError as exc:
    raise SystemExit(f'Cannot write {DST}: {exc}') from exc

print('written:', DST)
print('tokens :', sorted(set(re.findall(r'\{\{[#/]?([A-Z_]+)\}\}', doc))))
print('tables :', len(re.findall(r'<w:tbl', doc)))
