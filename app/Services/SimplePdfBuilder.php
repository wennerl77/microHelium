<?php

namespace App\Services;

/**
 * Motor vetorial mínimo para geração de arquivos PDF 1.4 (A4) sem dependências externas.
 */
abstract class SimplePdfBuilder
{
    protected const PAGE_WIDTH = 595.28;

    protected const PAGE_HEIGHT = 841.89;

    protected const MARGIN = 28.0;

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    protected function drawText(float $x, float $y, string $text, string $font, float $size, array $rgb): string
    {
        $encoded = $this->pdfLiteral($text);

        return sprintf(
            'BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET',
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $encoded
        );
    }

    protected function pdfLiteral(string $utf8): string
    {
        $win1252 = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $utf8);
        if ($win1252 === false) {
            $win1252 = preg_replace('/[^\x20-\x7E]/', '?', $utf8) ?? '';
        }

        return strtr($win1252, [
            '\\' => '\\\\',
            '(' => '\\(',
            ')' => '\\)',
            "\r" => ' ',
            "\n" => ' ',
        ]);
    }

    protected function estimateWidth(string $text, float $fontSize, bool $bold): float
    {
        $factor = $bold ? 0.57 : 0.52;

        return mb_strlen($text) * $fontSize * $factor;
    }

    protected function truncateToWidth(string $text, float $maxWidth, float $fontSize, bool $bold): string
    {
        if ($this->estimateWidth($text, $fontSize, $bold) <= $maxWidth) {
            return $text;
        }

        $trimmed = $text;
        while (mb_strlen($trimmed) > 3 && $this->estimateWidth($trimmed.'...', $fontSize, $bold) > $maxWidth) {
            $trimmed = mb_substr($trimmed, 0, -1);
        }

        return rtrim($trimmed).'...';
    }

    /**
     * @return list<string>
     */
    protected function wrapText(string $text, float $maxWidth, float $fontSize, bool $bold, int $maxLines): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        if ($words === [] || ($words === [''])) {
            return [];
        }

        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->estimateWidth($candidate, $fontSize, $bold) <= $maxWidth) {
                $current = $candidate;

                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
                if (count($lines) >= $maxLines) {
                    $lines[$maxLines - 1] = $this->truncateToWidth($lines[$maxLines - 1].' '.$word, $maxWidth, $fontSize, $bold);

                    return $lines;
                }
            }

            $current = $this->truncateToWidth($word, $maxWidth, $fontSize, $bold);
        }

        if ($current !== '' && count($lines) < $maxLines) {
            $lines[] = $current;
        }

        return $lines;
    }

    /**
     * @param  list<string>  $pageStreams
     */
    protected function compilePdf(array $pageStreams): string
    {
        $objects = [];

        // 1: Catalog, 2: Pages, 3..5: Fonts
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>';

        $pageObjectIds = [];
        $nextId = 6;

        foreach ($pageStreams as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;

            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentId
            );
            $pageObjectIds[] = $pageId;
        }

        $kids = implode(' ', array_map(fn (int $id) => "{$id} 0 R", $pageObjectIds));
        $objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count ".count($pageObjectIds).' >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjects = count($objects) + 1;

        $pdf .= "xref\n0 {$totalObjects}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id < $totalObjects; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjects} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
