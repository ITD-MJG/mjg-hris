# PKWT document template

`pkwt-template.docx` is the canonical Word template for the PKWT (Perjanjian
Kerja Waktu Tertentu) contract. It is generated, not hand-edited.

## Regenerating

The template is derived from the signed source draft at the repo root:

```bash
python3 resources/pkwt/build-template.py
```

`build-template.py` rewrites `word/document.xml` inside the source `.docx`,
replacing the per-employee values with `{{TOKEN}}` placeholders and injecting
the work-pattern conditionals. Everything else — styles, headers, footers,
numbering, and the signature table — is copied through byte-for-byte.

Editing the template by hand is discouraged: re-running the script will
overwrite it. To change wording, edit the source draft or the script.

## Placeholders

| Token | Source |
| --- | --- |
| `{{NOMOR}}` | contract number, e.g. `017/PKWT/MJG/IX/2026` |
| `{{NAMA_PERWAKILAN}}`, `{{JABATAN_PERWAKILAN}}` | company signatory |
| `{{NAMA_KARYAWAN}}` | candidate full name |
| `{{TEMPAT_LAHIR}}`, `{{TANGGAL_LAHIR}}` | birth place / date |
| `{{JENIS_KELAMIN}}` | gender |
| `{{ALAMAT}}` | full address (single paragraph) |
| `{{NIK}}` | 16-digit KTP number |
| `{{JABATAN}}`, `{{DEPARTEMEN}}` | position / department names |
| `{{DURASI}}`, `{{TANGGAL_MULAI}}`, `{{TANGGAL_BERAKHIR}}` | Pasal 6 terms |
| `{{HARI}}`, `{{TANGGAL_TERBILANG}}`, `{{BULAN}}`, `{{TAHUN_TERBILANG}}`, `{{TANGGAL_ISO}}` | opening date sentence |

## Conditional blocks

Pasal 4 differs by work pattern. Both variants live in the template, wrapped in
markers; the renderer keeps one and deletes the other.

```
{{#WORK_PATTERN_5_DAY}} … 5-day hours, 2-day weekly rest … {{/WORK_PATTERN_5_DAY}}
{{#WORK_PATTERN_6_DAY}} … 6-day hours, 1-day weekly rest … {{/WORK_PATTERN_6_DAY}}
```

The legal wording therefore stays in the template where HR can edit it — the
application only selects which block survives. Add a new work pattern by
extending the template and the renderer's pattern list together.

## Not yet included

**Lampiran 1** (rincian upah / salary annex) is referenced by Pasal 5 but is
absent from the source drafts. It is deliberately out of scope for now.
