<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small allow-list HTML cleaner for the admin-edited intro blocks.
 * Keeps simple formatting and links; drops scripts, styles, event
 * handlers, iframes, forms and any other tag or attribute.
 */
class Html
{
    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'a', 'ul', 'ol', 'li',
        'h2', 'h3', 'h4', 'blockquote', 'span', 'small', 'hr'];
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'form',
        'textarea', 'select', 'button', 'template', 'svg', 'math', 'noscript', 'head', 'title', 'meta', 'link'];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root');
        if (!$root) {
            return e(strip_tags($html));
        }
        self::walk($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        return $out;
    }

    private static function walk(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $node->removeChild($child);
                    continue;
                }
                self::walk($child);
                if (!in_array($tag, self::TAGS, true)) {
                    // Unwrap: keep the text, drop the tag.
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                $href = $tag === 'a' ? trim($child->getAttribute('href')) : '';
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $child->removeAttribute($attr->nodeName);
                }
                if ($tag === 'a') {
                    if (self::safeHref($href)) {
                        $child->setAttribute('href', $href);
                        if (preg_match('#^https?://#i', $href)) {
                            $child->setAttribute('target', '_blank');
                            $child->setAttribute('rel', 'noopener nofollow');
                        }
                    }
                }
            } elseif ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
            }
        }
    }

    private static function safeHref(string $href): bool
    {
        if ($href === '') return false;
        // Remove control characters and whitespace that browsers ignore in schemes.
        $plain = preg_replace('/[\x00-\x20]+/', '', $href) ?? '';
        if (preg_match('#^(https?:|mailto:|tel:)#i', $plain)) return true;
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $plain)) return false; // javascript:, data:, etc.
        return str_starts_with($plain, '/') && !str_starts_with($plain, '//') || str_starts_with($plain, '#');
    }
}
