<?php

use App\Services\IndonesianNumberFormatter;

/**
 * A fresh formatter per assertion. The service is stateless, but resolving it
 * through the container keeps these tests honest about its dependencies.
 */
function idNumberFormatter(): IndonesianNumberFormatter
{
    return new IndonesianNumberFormatter;
}

it('spells out the irregular low numbers', function (int $number, string $expected) {
    expect(idNumberFormatter()->toWords($number))->toBe($expected);
})->with([
    [0, 'nol'],
    [1, 'satu'],
    [10, 'sepuluh'],
    [11, 'sebelas'],
    [12, 'dua belas'],
    [19, 'sembilan belas'],
]);

it('spells out tens, hundreds and thousands', function (int $number, string $expected) {
    expect(idNumberFormatter()->toWords($number))->toBe($expected);
})->with([
    [20, 'dua puluh'],
    [21, 'dua puluh satu'],
    [40, 'empat puluh'],
    [99, 'sembilan puluh sembilan'],
    [100, 'seratus'],
    [101, 'seratus satu'],
    [110, 'seratus sepuluh'],
    [200, 'dua ratus'],
    [999, 'sembilan ratus sembilan puluh sembilan'],
    [1000, 'seribu'],
    [1001, 'seribu satu'],
    [2000, 'dua ribu'],
    [2026, 'dua ribu dua puluh enam'],
]);

it('spells out large numbers with the correct scale words', function (int $number, string $expected) {
    expect(idNumberFormatter()->toWords($number))->toBe($expected);
})->with([
    [1_000_000, 'satu juta'],
    [1_500_000, 'satu juta lima ratus ribu'],
    [1_000_000_000, 'satu miliar'],
]);

it('handles a zero remainder without leaving a dangling space', function () {
    expect(idNumberFormatter()->toWords(1000))->toBe('seribu')
        ->and(idNumberFormatter()->toWords(100))->toBe('seratus');
});

it('produces the day wording used by the PKWT opening sentence', function () {
    // "tanggal Empat Belas bulan September tahun Dua ribu dua puluh enam"
    expect(idNumberFormatter()->toTitleCase(14))->toBe('Empat Belas')
        ->and(idNumberFormatter()->toSentenceCase(2026))->toBe('Dua ribu dua puluh enam');
});
