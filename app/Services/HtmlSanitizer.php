<?php

namespace App\Services;

class HtmlSanitizer
{
    /** Allowed tags and their allowed attributes. */
    private const ALLOWED = [
        'p' => [], 'br' => [], 'hr' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'ul' => [], 'ol' => [], 'li' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'blockquote' => [], 'code' => [], 'pre' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        'a' => ['href', 'title', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'span' => ['class'], 'div' => ['class'], 'figure' => [], 'figcaption' => [],
    ];

    public function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|textarea|button|link|meta|svg|math)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|textarea|button|link|meta)[^>]*/?>#is', '', $html);

        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="nexora-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $root = $dom->getElementById('nexora-root');
        if (! $root) {
            return e(strip_tags($html));
        }

        $this->sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeChildren(\DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMComment) {
                $node->removeChild($child);

                continue;
            }
            if (! $child instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (! array_key_exists($tag, self::ALLOWED)) {
                // Unwrap unknown tags, keeping their text content (sanitized recursively).
                $this->sanitizeChildren($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);

                continue;
            }

            $allowedAttrs = self::ALLOWED[$tag];
            $remove = [];
            foreach ($child->attributes as $attr) {
                $name = strtolower($attr->name);
                $value = trim($attr->value);
                if (! in_array($name, $allowedAttrs, true) || str_starts_with($name, 'on')) {
                    $remove[] = $attr->name;

                    continue;
                }
                if (in_array($name, ['href', 'src'], true)) {
                    if (! $this->isSafeUrl($value, $tag)) {
                        $remove[] = $attr->name;
                    }
                }
                if ($name === 'target') {
                    if ($value !== '_blank') {
                        $remove[] = $attr->name;
                    } else {
                        $child->setAttribute('rel', 'noopener noreferrer');
                    }
                }
                if ($name === 'rel' && $tag === 'a' && $child->getAttribute('target') === '_blank') {
                    // Force a safe rel regardless of author-provided value.
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }
            foreach ($remove as $attrName) {
                $child->removeAttribute($attrName);
            }

            $this->sanitizeChildren($child);
        }
    }

    /**
     * Validate URL attributes as a security boundary.
     * Control characters and whitespace are removed and HTML entities decoded before the
     * scheme check, so obfuscated schemes such as "java\tscript:" or entities are rejected.
     */
    private function isSafeUrl(string $value, string $tag): bool
    {
        $normalized = $this->normalizeUrl($value);
        if ($normalized === '') {
            return false;
        }

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $normalized, $match)) {
            $scheme = strtolower($match[1]);
            if ($tag === 'img') {
                return in_array($scheme, ['http', 'https'], true);
            }

            return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
        }

        // No scheme: relative URL or protocol-relative URL. Reject a colon in the first path
        // segment when it could be interpreted as a scheme by a browser.
        if (preg_match('/^[^\/?#]*:/', $normalized)) {
            return false;
        }

        return true;
    }

    private function normalizeUrl(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Remove ASCII control characters, whitespace and zero-width characters that browsers
        // ignore inside URL schemes.
        $value = preg_replace('/[\x00-\x20\x7f\x{200B}-\x{200D}\x{FEFF}]+/u', '', $value);

        return (string) $value;
    }
}
