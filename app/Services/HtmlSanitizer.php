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
                    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
                    $isRelative = ! preg_match('/^[a-z][a-z0-9+.-]*:/i', $value);
                    if (! $isRelative && ! in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
                        $remove[] = $attr->name;
                    }
                    if ($tag === 'img' && $name === 'src' && str_contains($value, 'data:')) {
                        $remove[] = $attr->name;
                    }
                }
                if ($name === 'target' && $value === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            }
            foreach ($remove as $attrName) {
                $child->removeAttribute($attrName);
            }

            $this->sanitizeChildren($child);
        }
    }
}
