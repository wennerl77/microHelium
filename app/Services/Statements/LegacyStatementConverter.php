<?php

namespace App\Services\Statements;

class LegacyStatementConverter
{
    public function __construct(
        private readonly StatementSanitizer $sanitizer,
    ) {}

    /**
     * Converte seções legadas (com Markdown leve) em HTML semântico sanitizado.
     *
     * @param  array<int, array{key: string, title: ?string, text: ?string, pre: bool}>  $sections
     */
    public function buildStructuredHtml(array $sections): string
    {
        $parts = [];

        foreach ($sections as $section) {
            $raw = trim((string) ($section['text'] ?? ''));
            if ($raw === '') {
                continue;
            }

            $heading = $section['title'] !== null
                ? '<h2>'.$this->escape($section['title']).'</h2>'
                : '';

            $body = $section['pre']
                ? '<pre><code>'.$this->escape($raw).'</code></pre>'
                : $this->convertBlocks($raw);

            $parts[] = sprintf(
                '<section data-section="%s">%s%s</section>',
                $this->escape($section['key']),
                $heading,
                $body
            );
        }

        if ($parts === []) {
            return '';
        }

        return $this->sanitizer->sanitizeHtml(implode("\n", $parts));
    }

    private function convertBlocks(string $text): string
    {
        $blocks = preg_split('/\R{2,}/u', $text) ?: [$text];
        $html = [];

        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }

            $lines = preg_split('/\R/u', $block) ?: [$block];
            $paragraphBuffer = [];
            $listBuffer = [];

            $flushParagraph = function () use (&$paragraphBuffer, &$html): void {
                if ($paragraphBuffer === []) {
                    return;
                }
                $formatted = array_map(fn (string $line): string => $this->formatInline($line), $paragraphBuffer);
                $html[] = '<p>'.implode('<br>', $formatted).'</p>';
                $paragraphBuffer = [];
            };

            $flushList = function () use (&$listBuffer, &$html): void {
                if ($listBuffer === []) {
                    return;
                }
                $items = array_map(fn (string $item): string => '<li>'.$this->formatInline($item).'</li>', $listBuffer);
                $html[] = '<ul>'.implode('', $items).'</ul>';
                $listBuffer = [];
            };

            foreach ($lines as $line) {
                if (preg_match('/^\s*-\s+(.+)$/u', $line, $matches) === 1) {
                    $flushParagraph();
                    $listBuffer[] = trim($matches[1]);
                } else {
                    $flushList();
                    $paragraphBuffer[] = trim($line);
                }
            }

            $flushParagraph();
            $flushList();
        }

        return implode('', $html);
    }

    private function formatInline(string $text): string
    {
        $escaped = $this->escape($text);

        return preg_replace_callback(
            '/`([^`\n]+)`|\*\*([^*\n]+)\*\*|\*([^*\n]+)\*/u',
            static function (array $matches): string {
                if ($matches[1] !== '') {
                    return '<code>'.$matches[1].'</code>';
                }
                if (($matches[2] ?? '') !== '') {
                    return '<strong>'.$matches[2].'</strong>';
                }

                return '<em>'.($matches[3] ?? '').'</em>';
            },
            $escaped
        ) ?? $escaped;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
