<?php

namespace App\Services;

/**
 * Spell out integers in Indonesian, as used by the PKWT opening sentence:
 * "tanggal Empat Belas bulan September tahun Dua ribu dua puluh enam".
 */
class IndonesianNumberFormatter
{
    /**
     * Words for 0-11. Indonesian uses a single word up to eleven, and
     * "sebelas" (not "satu belas") for 11.
     *
     * @var list<string>
     */
    private const UNITS = [
        'nol', 'satu', 'dua', 'tiga', 'empat', 'lima',
        'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
    ];

    /**
     * Spell out a whole number.
     *
     * Note the irregular forms Indonesian requires: "sebelas" (11),
     * "seratus" (100), "seribu" (1000) — not "satu belas"/"satu ratus"/
     * "satu ribu".
     */
    public function toWords(int $number): string
    {
        if ($number < 0) {
            return 'minus '.$this->toWords(-$number);
        }

        if ($number < 12) {
            return self::UNITS[$number];
        }

        if ($number < 20) {
            return $this->toWords($number - 10).' belas';
        }

        if ($number < 100) {
            return $this->chunk($number, 10, 'puluh');
        }

        if ($number < 200) {
            return 'seratus'.$this->tail($number % 100);
        }

        if ($number < 1000) {
            return $this->chunk($number, 100, 'ratus');
        }

        if ($number < 2000) {
            return 'seribu'.$this->tail($number % 1000);
        }

        if ($number < 1_000_000) {
            return $this->chunk($number, 1000, 'ribu');
        }

        if ($number < 1_000_000_000) {
            return $this->chunk($number, 1_000_000, 'juta');
        }

        if ($number < 1_000_000_000_000) {
            return $this->chunk($number, 1_000_000_000, 'miliar');
        }

        return $this->chunk($number, 1_000_000_000_000, 'triliun');
    }

    /**
     * Spell out a number and capitalise the first letter only, matching the
     * year convention in the source drafts: "Dua ribu dua puluh enam".
     */
    public function toSentenceCase(int $number): string
    {
        return ucfirst($this->toWords($number));
    }

    /**
     * Spell out a number with every word capitalised, matching the day
     * convention in the source drafts: "Empat Belas".
     */
    public function toTitleCase(int $number): string
    {
        return mb_convert_case($this->toWords($number), MB_CASE_TITLE, 'UTF-8');
    }

    /**
     * "<multiplier> <scale word>" plus any remainder.
     */
    private function chunk(int $number, int $divisor, string $scale): string
    {
        return $this->toWords(intdiv($number, $divisor)).' '.$scale.$this->tail($number % $divisor);
    }

    /**
     * The trailing words for the remainder, or nothing when it is zero.
     */
    private function tail(int $remainder): string
    {
        return $remainder === 0 ? '' : ' '.$this->toWords($remainder);
    }
}
