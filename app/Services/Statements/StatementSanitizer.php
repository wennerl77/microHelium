<?php

namespace App\Services\Statements;

use DOMDocument;
use DOMElement;
use DOMNode;

class StatementSanitizer
{
    public const SCOPE_CLASS = '.problem-statement-html';

    /**
     * Tags cujo conteúdo inteiro deve ser descartado por segurança.
     *
     * @var array<int, string>
     */
    private const DROP_SUBTREE_TAGS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'applet',
        'frame',
        'frameset',
        'form',
        'input',
        'button',
        'select',
        'textarea',
        'meta',
        'link',
        'base',
        'svg',
        'noscript',
        'template',
    ];

    /**
     * Allowlist estrita de tags HTML permitidas em enunciados.
     *
     * @var array<int, string>
     */
    private const ALLOWED_TAGS = [
        'section',
        'article',
        'header',
        'footer',
        'aside',
        'main',
        'nav',
        'div',
        'span',
        'p',
        'br',
        'hr',
        'blockquote',
        'pre',
        'code',
        'kbd',
        'samp',
        'var',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'strong',
        'b',
        'em',
        'i',
        'u',
        's',
        'del',
        'ins',
        'mark',
        'small',
        'sub',
        'sup',
        'abbr',
        'cite',
        'dfn',
        'q',
        'time',
        'wbr',
        'ruby',
        'rt',
        'rp',
        'details',
        'summary',
        'ul',
        'ol',
        'li',
        'dl',
        'dt',
        'dd',
        'table',
        'thead',
        'tbody',
        'tfoot',
        'tr',
        'th',
        'td',
        'caption',
        'colgroup',
        'col',
        'img',
        'figure',
        'figcaption',
        'a',
    ];

    /**
     * Atributos globais seguros permitidos em qualquer tag da allowlist.
     *
     * @var array<int, string>
     */
    private const GLOBAL_ALLOWED_ATTRIBUTES = [
        'class',
        'id',
        'title',
        'lang',
        'dir',
        'role',
        'aria-label',
        'aria-hidden',
    ];

    /**
     * Atributos específicos permitidos por tag.
     *
     * @var array<string, array<int, string>>
     */
    private const TAG_ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'th' => ['colspan', 'rowspan', 'scope', 'headers', 'align'],
        'td' => ['colspan', 'rowspan', 'scope', 'headers', 'align'],
        'col' => ['span'],
        'colgroup' => ['span'],
        'ol' => ['start', 'type', 'reversed'],
        'time' => ['datetime'],
    ];

    /**
     * @return array{html: string, css: string}
     */
    public function sanitize(?string $html, ?string $css = null): array
    {
        return [
            'html' => $this->sanitizeHtml($html),
            'css' => $this->sanitizeCss($css),
        ];
    }

    public function sanitizeHtml(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="__sanitizer_root__">'
            .$html
            .'</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $root = $dom->getElementById('__sanitizer_root__');
        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child) ?: '';
        }

        return trim($output);
    }

    public function sanitizeCss(?string $css): string
    {
        if ($css === null || trim($css) === '') {
            return '';
        }

        // Remove comentários antes de qualquer análise para evitar ofuscação (ex.: @im/* */port).
        $clean = preg_replace('/\/\*.*?\*\//s', '', $css) ?? '';

        // Remove diretivas @import, @charset e @namespace.
        $clean = preg_replace('/@(?:import|charset|namespace)\b[^;]*;?/i', '', $clean) ?? '';

        return trim($this->scopeCssBlock($clean));
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_SUBTREE_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            // Sanitiza filhos antes de decidir unwrap para preservar descendentes válidos.
            $this->sanitizeChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                $this->unwrapElement($child);

                continue;
            }

            $this->sanitizeAttributes($child, $tag);

            // Remove <img> sem src válido para evitar elementos quebrados ou inseguros.
            if ($tag === 'img' && ! $child->hasAttribute('src')) {
                $parent->removeChild($child);
            }
        }
    }

    private function unwrapElement(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowedForTag = self::TAG_ALLOWED_ATTRIBUTES[$tag] ?? [];
        $allowed = array_merge(self::GLOBAL_ALLOWED_ATTRIBUTES, $allowedForTag);

        $attributesToRemove = [];
        foreach ($element->attributes as $attribute) {
            $name = strtolower($attribute->name);

            if (str_starts_with($name, 'on') || $name === 'style') {
                $attributesToRemove[] = $attribute->name;

                continue;
            }

            $isDataAttr = preg_match('/^data-[a-z0-9-]+$/i', $name) === 1;
            if (! $isDataAttr && ! in_array($name, $allowed, true)) {
                $attributesToRemove[] = $attribute->name;

                continue;
            }

            if ($name === 'href' && ! $this->isSafeUrl($attribute->value, allowMailto: true)) {
                $attributesToRemove[] = $attribute->name;

                continue;
            }

            if ($name === 'src' && ! $this->isSafeUrl($attribute->value, allowMailto: false)) {
                $attributesToRemove[] = $attribute->name;
            }
        }

        foreach ($attributesToRemove as $attrName) {
            $element->removeAttribute($attrName);
        }

        if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function isSafeUrl(string $url, bool $allowMailto): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return false;
        }

        // Remove caracteres de controle e espaços que navegadores ignoram em esquemas (ex.: java\tscript:).
        $normalized = preg_replace('/[\x00-\x20]+/', '', $trimmed) ?? $trimmed;
        $lower = strtolower($normalized);

        if (str_starts_with($lower, '#') || (str_starts_with($lower, '/') && ! str_starts_with($lower, '//'))) {
            return true;
        }

        if (str_starts_with($lower, 'http://') || str_starts_with($lower, 'https://')) {
            return true;
        }

        if ($allowMailto && str_starts_with($lower, 'mailto:')) {
            return true;
        }

        return false;
    }

    private function scopeCssBlock(string $css): string
    {
        $result = '';
        $length = strlen($css);
        $index = 0;

        while ($index < $length) {
            $openBrace = strpos($css, '{', $index);
            if ($openBrace === false) {
                break;
            }

            $prelude = trim(substr($css, $index, $openBrace - $index));
            $closeBrace = $this->findMatchingBrace($css, $openBrace);
            if ($closeBrace === false) {
                break;
            }

            $body = substr($css, $openBrace + 1, $closeBrace - $openBrace - 1);
            $index = $closeBrace + 1;

            if ($prelude === '') {
                continue;
            }

            if (str_starts_with($prelude, '@')) {
                $lowerPrelude = strtolower($prelude);

                if (str_starts_with($lowerPrelude, '@keyframes') || str_starts_with($lowerPrelude, '@-webkit-keyframes')) {
                    $cleanKeyframes = $this->sanitizeKeyframesBody($body);
                    if ($cleanKeyframes !== '') {
                        $result .= $prelude.' { '.$cleanKeyframes.' } ';
                    }

                    continue;
                }

                if (str_starts_with($lowerPrelude, '@media') || str_starts_with($lowerPrelude, '@supports')) {
                    $scopedInner = $this->scopeCssBlock($body);
                    if ($scopedInner !== '') {
                        $result .= $prelude.' { '.$scopedInner.' } ';
                    }

                    continue;
                }

                // Descarta outras at-rules desconhecidas ou potencialmente inseguras (@font-face, @page, etc.).
                continue;
            }

            $cleanDeclarations = $this->sanitizeDeclarations($body);
            if ($cleanDeclarations === '') {
                continue;
            }

            $scopedSelector = $this->scopeSelectors($prelude);
            if ($scopedSelector === '') {
                continue;
            }

            $result .= $scopedSelector.' { '.$cleanDeclarations.' } ';
        }

        return trim($result);
    }

    private function findMatchingBrace(string $css, int $openBracePos): int|false
    {
        $depth = 0;
        $length = strlen($css);
        $inQuote = null;

        for ($i = $openBracePos; $i < $length; $i++) {
            $char = $css[$i];

            if ($inQuote !== null) {
                if ($char === $inQuote && ($i === 0 || $css[$i - 1] !== '\\')) {
                    $inQuote = null;
                }

                continue;
            }

            if ($char === '"' || $char === "'") {
                $inQuote = $char;

                continue;
            }

            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return false;
    }

    private function sanitizeKeyframesBody(string $body): string
    {
        $result = '';
        $length = strlen($body);
        $index = 0;

        while ($index < $length) {
            $openBrace = strpos($body, '{', $index);
            if ($openBrace === false) {
                break;
            }

            $stop = trim(substr($body, $index, $openBrace - $index));
            $closeBrace = $this->findMatchingBrace($body, $openBrace);
            if ($closeBrace === false) {
                break;
            }

            $declarations = $this->sanitizeDeclarations(substr($body, $openBrace + 1, $closeBrace - $openBrace - 1));
            $index = $closeBrace + 1;

            if ($stop !== '' && $declarations !== '') {
                $result .= $stop.' { '.$declarations.' } ';
            }
        }

        return trim($result);
    }

    private function sanitizeDeclarations(string $declarations): string
    {
        $parts = explode(';', $declarations);
        $safe = [];

        foreach ($parts as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '' || ! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $value] = explode(':', $declaration, 2);
            $property = strtolower(trim($property));
            $value = trim($value);

            if ($property === '' || $value === '') {
                continue;
            }

            if (in_array($property, ['behavior', '-moz-binding'], true)) {
                continue;
            }

            if ($this->hasUnsafeCssValue($value)) {
                continue;
            }

            $safe[] = $property.': '.$value;
        }

        return $safe === [] ? '' : implode('; ', $safe).';';
    }

    private function hasUnsafeCssValue(string $value): bool
    {
        // Normaliza escapes hexadecimais simples e espaços antes de verificar funções perigosas.
        $normalized = preg_replace('/\s+/', '', strtolower($value)) ?? strtolower($value);

        if (
            str_contains($normalized, 'expression(')
            || str_contains($normalized, 'javascript:')
            || str_contains($normalized, 'vbscript:')
            || str_contains($normalized, '@import')
        ) {
            return true;
        }

        if (preg_match_all('/url\s*\(([^)]*)\)/i', $value, $matches)) {
            foreach ($matches[1] as $rawTarget) {
                $target = trim($rawTarget, " \t\n\r\0\x0B\"'");
                $targetLower = strtolower(preg_replace('/[\x00-\x20]+/', '', $target) ?? $target);

                // Permite apenas caminhos locais relativos (ex.: /problem-assets/...). Bloqueia externos e data:.
                if (! str_starts_with($targetLower, '/') || str_starts_with($targetLower, '//')) {
                    return true;
                }
            }
        }

        return false;
    }

    private function scopeSelectors(string $selectorList): string
    {
        $selectors = $this->splitSelectors($selectorList);
        $scoped = [];

        foreach ($selectors as $selector) {
            $selector = trim($selector);
            if ($selector === '') {
                continue;
            }

            if (preg_match('/^'.preg_quote(self::SCOPE_CLASS, '/').'(?:$|[\s.:#\[>+~])/', $selector) === 1) {
                $scoped[] = $selector;

                continue;
            }

            if (preg_match('/^(?:html|body|:root)(.*)$/i', $selector, $matches) === 1) {
                $rest = trim($matches[1]);
                $scoped[] = $rest === '' ? self::SCOPE_CLASS : self::SCOPE_CLASS.' '.$rest;

                continue;
            }

            $scoped[] = self::SCOPE_CLASS.' '.$selector;
        }

        return implode(', ', $scoped);
    }

    /**
     * Divide uma lista de seletores por vírgula ignorando vírgulas dentro de () ou [].
     *
     * @return array<int, string>
     */
    private function splitSelectors(string $selectorList): array
    {
        $selectors = [];
        $current = '';
        $parenDepth = 0;
        $bracketDepth = 0;
        $length = strlen($selectorList);

        for ($i = 0; $i < $length; $i++) {
            $char = $selectorList[$i];

            if ($char === '(') {
                $parenDepth++;
            } elseif ($char === ')' && $parenDepth > 0) {
                $parenDepth--;
            } elseif ($char === '[') {
                $bracketDepth++;
            } elseif ($char === ']' && $bracketDepth > 0) {
                $bracketDepth--;
            } elseif ($char === ',' && $parenDepth === 0 && $bracketDepth === 0) {
                $selectors[] = $current;
                $current = '';

                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $selectors[] = $current;
        }

        return $selectors;
    }
}
