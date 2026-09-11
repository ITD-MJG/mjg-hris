<?php

use App\Models\ContractDraft;
use App\Services\PkwtTemplateRenderer;
use Tests\Support\DocxText;

/**
 * Render a draft to text, as HR would see it in Word.
 */
function renderDraft(ContractDraft $draft): string
{
    return DocxText::fromBinary(app(PkwtTemplateRenderer::class)->render($draft));
}

/**
 * The Fuad reference contract: 6-day week, 14 Sep 2026 - 13 Mar 2027.
 */
function fuadDraft(): ContractDraft
{
    return ContractDraft::factory()->sixDayWeek()->make([
        'nomor' => '020/PKWT/MJG/IX/2026',
        'full_name' => 'Fuad Fahmi Firdaus, S.T.',
        'birth_place' => 'Karanganyar',
        'birth_date' => '1998-08-11',
        'gender' => 'Laki-laki',
        'address' => "Perum Grand Baituna A.9 Rt. 002, Rw. 016 , Kel. Malangjiwan,\nKec. Colomadu, Kab.Karanganyar, Prov. Jawa Tengah.",
        'ktp_number' => '3313121108980002',
        'position_name' => 'Facilities Maintenance Staff',
        'department_name' => 'Human Capital & General Affairs',
        'duration_months' => 6,
        'start_date' => '2026-09-14',
        'end_date' => '2027-03-13',
    ]);
}

/**
 * The Rizza reference contract: 5-day week, same term.
 */
function rizzaDraft(): ContractDraft
{
    return ContractDraft::factory()->fiveDayWeek()->make([
        'nomor' => '017/PKWT/MJG/IX/2026',
        'full_name' => 'Rizza Arya Rahman',
        'birth_place' => 'Jakarta',
        'birth_date' => '2003-06-11',
        'gender' => 'Laki-laki',
        'address' => 'Cilebut Bumi Pertiwi Blok I.07 Rt. 003,Rw. 012, Kel. Cilebut Timur,Kec. Sukaraja, Prov. Jawa Barat, Kabupaten Bogor.',
        'ktp_number' => '3201041104030001',
        'position_name' => 'Product Executive',
        'department_name' => 'Marketing Public Health',
        'duration_months' => 6,
        'start_date' => '2026-09-14',
        'end_date' => '2027-03-13',
    ]);
}

it('substitutes every placeholder so no token survives', function () {
    $text = renderDraft(fuadDraft());

    expect($text)->not->toContain('{{')
        ->and($text)->not->toContain('}}');
});

it('fills the candidate party details', function () {
    $text = renderDraft(fuadDraft());

    expect($text)->toContain('Nama: Fuad Fahmi Firdaus, S.T.')
        ->and($text)->toContain('Tempat Lahir: Karanganyar')
        ->and($text)->toContain('Tanggal Lahir: 11 Agustus 1998')
        ->and($text)->toContain('Jenis Kelamin: Laki-laki')
        ->and($text)->toContain('NIK: 3313121108980002');
});

it('collapses a multi-line address onto one line', function () {
    $text = renderDraft(fuadDraft());

    $line = DocxText::lineContaining($text, 'Alamat:');

    expect($line)->toContain('Malangjiwan')
        ->and($line)->toContain('Colomadu')
        ->and($line)->toContain('Jawa Tengah');
});

it('fills the contract number, position and department', function () {
    $text = renderDraft(fuadDraft());

    expect($text)->toContain('Nomor: 020/PKWT/MJG/IX/2026')
        ->and($text)->toContain('Jabatan: Facilities Maintenance Staff')
        ->and($text)->toContain('Departemen: Human Capital & General Affairs');
});

it('spells out the opening date sentence', function () {
    $text = renderDraft(fuadDraft());

    expect($text)->toContain('pada hari ini Senin')
        ->and($text)->toContain('tanggal Empat Belas')
        ->and($text)->toContain('bulan September')
        ->and($text)->toContain('tahun Dua ribu dua puluh enam')
        ->and($text)->toContain('(14-09-2026)');
});

it('fills the term dates', function () {
    $text = renderDraft(fuadDraft());

    expect($text)->toContain('Jangka Waktu : 6 Bulan')
        ->and($text)->toContain('Mulai Tanggal : 14 September 2026')
        ->and($text)->toContain('Berakhir: 13 Maret 2027');
});

/*
|--------------------------------------------------------------------------
| Work pattern isolation — the core risk of this feature
|--------------------------------------------------------------------------
*/

it('omits every trace of Saturday from a 5-day contract', function () {
    $text = renderDraft(rizzaDraft());

    expect($text)->not->toContain('Sabtu')
        ->and($text)->toContain('Jumlah hari kerja adalah sebanyak 5 (lima) hari, yaitu hari Senin, Selasa, Rabu, Kamis, dan Jumat.');
});

it('renders 8-hour days and a 2-day weekly rest for a 5-day contract', function () {
    $text = renderDraft(rizzaDraft());

    expect($text)->toContain('Waktu Kerja dalam 1 (satu) hari adalah sebanyak 8 (delapan) jam')
        ->and($text)->toContain('pukul 08.00 (delapan nol nol) sampai dengan pukul 17.00 (tujuh belas nol nol)')
        ->and($text)->toContain('istirahat mingguan sebanyak 2 (dua) hari');
});

it('renders 6-day hours and a 1-day weekly rest for a 6-day contract', function () {
    $text = renderDraft(fuadDraft());

    expect($text)->toContain('Jumlah hari kerja adalah sebanyak 6 (enam) hari, yaitu hari Senin, Selasa, Rabu, Kamis, Jumat, dan Sabtu.')
        ->and($text)->toContain('hari Sabtu sebanyak 5 (lima) jam')
        ->and($text)->toContain('pukul 16.00 (enam belas nol nol)')
        ->and($text)->toContain('pukul 13.00 (tiga belas nol nol)')
        ->and($text)->toContain('istirahat mingguan sebanyak 1 (satu) hari');
});

it('never renders both work patterns at once', function () {
    $five = renderDraft(rizzaDraft());
    $six = renderDraft(fuadDraft());

    expect($five)->not->toContain('sebanyak 6 (enam) hari')
        ->and($six)->not->toContain('sebanyak 5 (lima) hari')
        ->and($five)->not->toContain('istirahat mingguan sebanyak 1 (satu) hari')
        ->and($six)->not->toContain('istirahat mingguan sebanyak 2 (dua) hari');
});

it('keeps the clauses that surround the conditional blocks', function () {
    $text = renderDraft(fuadDraft());

    // Paragraphs immediately before and after Pasal 4's conditional content.
    expect($text)->toContain('Waktu kerja dalam 1 (satu) minggu ditentukan sebagai berikut:')
        ->and($text)->toContain('Jumlah jam kerja adalah sebanyak 40 (empat puluh) jam.')
        ->and($text)->toContain('Karyawan berhak untuk memperoleh waktu istirahat antar jam kerja')
        ->and($text)->toContain('Setelah melakukan Pekerjaan selama 12 (dua belas) bulan');
});

it('produces a readable docx that still contains its styling and table', function () {
    $binary = app(PkwtTemplateRenderer::class)->render(fuadDraft());

    $temporary = tempnam(sys_get_temp_dir(), 'pkwt-test');
    file_put_contents($temporary, $binary);

    try {
        $archive = new ZipArchive;
        expect($archive->open($temporary))->toBeTrue();

        expect($archive->getFromName('word/styles.xml'))->not->toBeFalse()
            ->and($archive->getFromName('word/document.xml'))->toContain('<w:tbl>');

        $archive->close();
    } finally {
        @unlink($temporary);
    }
});

it('escapes XML special characters in HR-entered values', function () {
    $draft = fuadDraft();
    $draft->department_name = 'R&D <Divisi>';

    $text = renderDraft($draft);

    expect($text)->toContain('Departemen: R&D <Divisi>');
});

it('renders the company signatory from configuration', function () {
    config()->set('pkwt.signatory_name', 'Test Signatory');
    config()->set('pkwt.signatory_position', 'Test Position');

    $text = renderDraft(fuadDraft());

    expect($text)->toContain('Nama: Test Signatory')
        ->and($text)->toContain('Jabatan: Test Position');
});

it('puts the candidate name in the signature block', function () {
    $text = renderDraft(fuadDraft());

    // The name appears in the party block and again in the signature table.
    expect(substr_count($text, 'Fuad Fahmi Firdaus, S.T.'))->toBeGreaterThanOrEqual(2);
});

/**
 * Extract the run properties of every non-empty run in paragraphs whose
 * visible text exactly matches $heading, straight from the generated zip.
 *
 * @return array<int, array{0: string, 1: string}> pairs of [text, run-properties]
 */
function boldRunsIn(string $binary, string $heading): array
{
    $temporary = tempnam(sys_get_temp_dir(), 'pkwt-bold');
    file_put_contents($temporary, $binary);

    try {
        $archive = new ZipArchive;
        $archive->open($temporary);
        $xml = $archive->getFromName('word/document.xml');
        $archive->close();
    } finally {
        @unlink($temporary);
    }

    $found = [];

    preg_match_all('/<w:p[ >].*?<\/w:p>/s', $xml, $paragraphs);

    foreach ($paragraphs[0] as $paragraph) {
        preg_match_all('/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $paragraph, $texts);
        $visible = trim(preg_replace('/\s+/u', ' ', html_entity_decode(implode('', $texts[1]), ENT_QUOTES | ENT_XML1, 'UTF-8')) ?? '');

        if ($visible !== $heading) {
            continue;
        }

        preg_match_all('/<w:r(?: [^>]*)?>.*?<\/w:r>/s', $paragraph, $runs);

        foreach ($runs[0] as $run) {
            preg_match('/<w:rPr>(.*?)<\/w:rPr>/s', $run, $properties);
            preg_match_all('/<w:t(?:\s[^>]*)?>(.*?)<\/w:t>/s', $run, $runTexts);
            $runText = trim(implode('', $runTexts[1]));

            if ($runText !== '') {
                $found[] = [$runText, $properties[1] ?? ''];
            }
        }
    }

    return $found;
}

it('keeps the Pasal headings bold like the reference drafts', function () {
    foreach (['PASAL 1', 'Pasal 2', 'Pasal 8', 'Pasal 10'] as $heading) {
        $runs = boldRunsIn(app(PkwtTemplateRenderer::class)->render(fuadDraft()), $heading);

        expect($runs)->not->toBeEmpty();

        foreach ($runs as [$text, $properties]) {
            expect($properties)->toContain('<w:b');
        }
    }
});

it('keeps the Istirahat Kerja defined term bold in both work patterns', function () {
    $sixDay = renderDraft(fuadDraft());
    $fiveDay = renderDraft(rizzaDraft());

    expect(DocxText::lineContaining($sixDay, 'istirahat mingguan'))->toContain('Istirahat Kerja')
        ->and(DocxText::lineContaining($fiveDay, 'istirahat mingguan'))->toContain('Istirahat Kerja');

    foreach (['sixDay' => fuadDraft(), 'fiveDay' => rizzaDraft()] as $pattern => $draft) {
        $line = DocxText::lineContaining(renderDraft($draft), 'istirahat mingguan');
        $runs = boldRunsIn(app(PkwtTemplateRenderer::class)->render($draft), $line);
        $bolded = array_column(array_filter($runs, fn ($run) => str_contains($run[1], '<w:b')), 0);

        expect($bolded)->toContain('Istirahat')
            ->and($bolded)->toContain('Kerja');
    }
});
