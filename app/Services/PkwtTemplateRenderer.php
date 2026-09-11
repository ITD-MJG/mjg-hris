<?php

namespace App\Services;

use App\Models\ContractDraft;
use Carbon\CarbonInterface;
use RuntimeException;
use ZipArchive;

/**
 * Fills the canonical PKWT .docx template with a draft's data.
 *
 * A .docx is a zip whose word/document.xml holds the body text. This renderer
 * rewrites that one part and copies every other part through untouched, so the
 * document keeps its exact styling, headers, footers and numbering.
 *
 * It deliberately does not depend on a templating library: the placeholder and
 * conditional syntax is small, and hand-rolling it preserves formatting
 * byte-for-byte where a generic engine would reflow it.
 */
class PkwtTemplateRenderer
{
    private const DOCUMENT_PART = 'word/document.xml';

    /**
     * Conditional markers are `{{#NAME}}` / `{{/NAME}}` and each occupies its
     * own paragraph, so a block is always a whole-paragraph range.
     */
    private const BLOCK_OPEN = '{{#%s}}';

    private const BLOCK_CLOSE = '{{/%s}}';

    public function __construct(private IndonesianNumberFormatter $numbers) {}

    /**
     * Render a draft into a .docx and return the file's binary contents.
     */
    public function render(ContractDraft $draft, ?string $templatePath = null): string
    {
        $templatePath ??= $this->defaultTemplatePath();

        $xml = $this->readDocumentPart($templatePath);
        $xml = $this->resolveConditionalBlocks($xml, $draft->work_pattern);
        $xml = $this->substitute($xml, $this->values($draft));

        return $this->rewriteArchive($templatePath, $xml);
    }

    /**
     * Absolute path to the bundled template.
     */
    public function defaultTemplatePath(): string
    {
        return resource_path('pkwt/pkwt-template.docx');
    }

    /**
     * Every placeholder value for a draft.
     *
     * @return array<string, string>
     */
    public function values(ContractDraft $draft): array
    {
        $start = $draft->start_date;

        return [
            'NOMOR' => (string) $draft->nomor,
            'NAMA_PERWAKILAN' => (string) config('pkwt.signatory_name'),
            'JABATAN_PERWAKILAN' => (string) config('pkwt.signatory_position'),
            'NAMA_KARYAWAN' => (string) $draft->full_name,
            'TEMPAT_LAHIR' => (string) $draft->birth_place,
            'TANGGAL_LAHIR' => $this->formatDate($draft->birth_date),
            'JENIS_KELAMIN' => (string) $draft->gender,
            'ALAMAT' => $this->flatten($draft->address),
            'NIK' => (string) $draft->ktp_number,
            'JABATAN' => (string) $draft->position_name,
            'DEPARTEMEN' => (string) $draft->department_name,
            'DURASI' => $draft->duration_months.' Bulan',
            'TANGGAL_MULAI' => $this->formatDate($start),
            'TANGGAL_BERAKHIR' => $this->formatDate($draft->end_date),
            'HARI' => $this->dayName($start),
            'TANGGAL_TERBILANG' => $this->numbers->toTitleCase($start->day),
            'BULAN' => $this->monthName($start),
            'TAHUN_TERBILANG' => $this->numbers->toSentenceCase($start->year),
            'TANGGAL_ISO' => $start->format('d-m-Y'),
        ];
    }

    /**
     * Replace `{{TOKEN}}` placeholders. Unknown tokens are left intact so a
     * missing value shows up in the output instead of silently vanishing.
     *
     * @param  array<string, string>  $values
     */
    private function substitute(string $xml, array $values): string
    {
        foreach ($values as $token => $value) {
            $xml = str_replace(
                '{{'.$token.'}}',
                $this->escape($value),
                $xml,
            );
        }

        return $xml;
    }

    /**
     * Keep the block for the chosen work pattern and drop the others.
     */
    private function resolveConditionalBlocks(string $xml, ?string $pattern): string
    {
        foreach (array_keys(ContractDraft::WORK_PATTERNS) as $candidate) {
            $name = 'WORK_PATTERN_'.strtoupper($candidate);
            $keep = $candidate === $pattern;
            $xml = $this->stripBlock($xml, $name, $keep);
        }

        return $xml;
    }

    /**
     * Remove (or unwrap) every `{{#NAME}} … {{/NAME}}` block for this name.
     *
     * A template may repeat the same conditional (the work pattern appears in
     * both the hours and the weekly-rest clauses), so this loops until no
     * markers remain. Markers and content are whole paragraphs, so matching is
     * done on paragraph spans rather than raw substrings.
     */
    private function stripBlock(string $xml, string $name, bool $keep): string
    {
        $open = sprintf(self::BLOCK_OPEN, $name);
        $close = sprintf(self::BLOCK_CLOSE, $name);

        while (($openAt = strpos($xml, $open)) !== false) {
            $closeAt = strpos($xml, $close, $openAt);

            if ($closeAt === false) {
                throw new RuntimeException("Unclosed conditional block [{$name}] in PKWT template.");
            }

            $openStart = $this->paragraphStart($xml, $openAt);
            $closeEnd = $this->paragraphEnd($xml, $closeAt);

            $innerStart = $this->paragraphEnd($xml, $openAt);
            $innerEnd = $this->paragraphStart($xml, $closeAt);

            $inner = substr($xml, $innerStart, $innerEnd - $innerStart);

            $xml = substr($xml, 0, $openStart)
                .($keep ? $inner : '')
                .substr($xml, $closeEnd);
        }

        return $xml;
    }

    /**
     * Offset of the `<w:p>` / `<w:p …>` that opens the paragraph containing
     * $offset.
     *
     * Matches `<w:p` only when followed by whitespace or `>`, so `<w:pPr>` and
     * friends are never mistaken for a paragraph open. Both forms must be
     * matched in one pass: paragraph wrappers in this document are bare
     * `<w:p>`, so searching for the attribute form first would skip past the
     * marker and consume a neighbouring paragraph.
     */
    private function paragraphStart(string $xml, int $offset): int
    {
        $before = substr($xml, 0, $offset);

        if (preg_match_all('/<w:p(?=[\s>])/', $before, $matches, PREG_OFFSET_CAPTURE) === 0) {
            throw new RuntimeException('Conditional marker is not inside a paragraph.');
        }

        return end($matches[0])[1];
    }

    /**
     * Offset just past the `</w:p>` that closes the paragraph containing $offset.
     */
    private function paragraphEnd(string $xml, int $offset): int
    {
        $at = strpos($xml, '</w:p>', $offset);

        if ($at === false) {
            throw new RuntimeException('Unterminated paragraph around conditional marker.');
        }

        return $at + strlen('</w:p>');
    }

    /**
     * Collapse an address onto one line: the source drafts split it across two
     * paragraphs, which the template renders as a single field.
     */
    private function flatten(?string $address): string
    {
        return trim(preg_replace('/\s*\R\s*/', ' ', (string) $address) ?? '');
    }

    private function formatDate(?CarbonInterface $date): string
    {
        return $date?->locale('id')->translatedFormat('j F Y') ?? '';
    }

    private function dayName(?CarbonInterface $date): string
    {
        return $date?->locale('id')->translatedFormat('l') ?? '';
    }

    private function monthName(?CarbonInterface $date): string
    {
        return $date?->locale('id')->translatedFormat('F') ?? '';
    }

    /**
     * Escape for XML text content. Values come from HR input, so an `&` in a
     * department name would otherwise produce an unreadable document.
     */
    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function readDocumentPart(string $path): string
    {
        $archive = $this->open($path);

        try {
            $xml = $archive->getFromName(self::DOCUMENT_PART);
        } finally {
            $archive->close();
        }

        if ($xml === false) {
            throw new RuntimeException('Template is missing '.self::DOCUMENT_PART.": {$path}");
        }

        return $xml;
    }

    /**
     * Copy the template archive, swapping in the rendered document part.
     */
    private function rewriteArchive(string $path, string $documentXml): string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'pkwt');

        if ($temporary === false) {
            throw new RuntimeException('Unable to allocate a temporary file for the PKWT.');
        }

        $source = $this->open($path);
        $target = $this->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        try {
            for ($i = 0; $i < $source->numFiles; $i++) {
                $name = $source->getNameIndex($i);

                if ($name === false) {
                    continue;
                }

                $contents = $source->getFromIndex($i);

                if ($contents === false) {
                    throw new RuntimeException("Unable to read {$name} from the PKWT template.");
                }

                $target->addFromString(
                    $name,
                    $name === self::DOCUMENT_PART ? $documentXml : $contents,
                );
            }
        } finally {
            $source->close();
            $target->close();
        }

        $rendered = file_get_contents($temporary);
        @unlink($temporary);

        if ($rendered === false) {
            throw new RuntimeException('Unable to read the rendered PKWT.');
        }

        return $rendered;
    }

    private function open(string $path, int $flags = 0): ZipArchive
    {
        if (! is_file($path)) {
            throw new RuntimeException("PKWT template not found: {$path}");
        }

        $archive = new ZipArchive;

        if ($archive->open($path, $flags) !== true) {
            throw new RuntimeException("Unable to open PKWT template: {$path}");
        }

        return $archive;
    }
}
