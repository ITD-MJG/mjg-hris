<?php

namespace Tests\Support;

use ZipArchive;

/**
 * Reads the text out of a generated .docx for assertions.
 *
 * Tests must prove what the contract actually says, so this extracts the
 * visible text of word/document.xml rather than trusting the renderer's
 * intermediate state.
 */
class DocxText
{
    public static function fromBinary(string $contents): string
    {
        $temporary = tempnam(sys_get_temp_dir(), 'docx');

        file_put_contents($temporary, $contents);

        try {
            return self::fromFile($temporary);
        } finally {
            @unlink($temporary);
        }
    }

    public static function fromFile(string $path): string
    {
        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            throw new \RuntimeException("Unable to open {$path}");
        }

        try {
            $xml = $archive->getFromName('word/document.xml');
        } finally {
            $archive->close();
        }

        if ($xml === false) {
            throw new \RuntimeException('No word/document.xml in the archive.');
        }

        // Paragraph boundaries become newlines so tests can assert per-line.
        $xml = str_replace('</w:p>', "\n", $xml);

        $text = html_entity_decode(
            strip_tags($xml),
            ENT_QUOTES | ENT_XML1,
            'UTF-8',
        );

        // Collapse the runs Word splits a sentence across.
        $lines = array_map(
            fn (string $line) => trim(preg_replace('/\s+/u', ' ', $line) ?? ''),
            explode("\n", $text),
        );

        return implode("\n", array_filter($lines, fn (string $line) => $line !== ''));
    }

    /**
     * Assert that a line of the document contains the given fragment.
     */
    public static function lineContaining(string $text, string $needle): ?string
    {
        foreach (explode("\n", $text) as $line) {
            if (str_contains($line, $needle)) {
                return $line;
            }
        }

        return null;
    }
}
