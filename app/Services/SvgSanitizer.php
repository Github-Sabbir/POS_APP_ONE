<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Whitelist-style SVG cleaner for uploaded logos and favicons.
 * Parses the SVG as XML and removes active content (scripts, event handlers, external references)
 * instead of relying on regular expressions, which are easy to bypass.
 */
class SvgSanitizer
{
    private const BLOCKED_ELEMENTS = [
        'script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video', 'canvas',
        'animate', 'animatetransform', 'animatemotion', 'set', 'handler', 'listener', 'image', 'a',
    ];

    /** Returns clean SVG markup, or null when the file is not a usable SVG. */
    public static function clean(string $svg): ?string
    {
        if ($svg === '' || strlen($svg) > 2_000_000) return null;
        // Entities and DOCTYPE are only needed for XXE / billion-laughs style attacks.
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $svg)) return null;

        $previous = libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        $loaded = $doc->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded || !$doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') return null;

        self::scrub($doc->documentElement);

        $out = $doc->saveXML($doc->documentElement);
        return $out === false ? null : $out;
    }

    private static function scrub(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (!$child instanceof DOMElement) {
                if ($child->nodeType === XML_PI_NODE) $node->removeChild($child);
                continue;
            }
            $tag = strtolower($child->localName);
            // <style> is kept (many exported logos need it) unless it pulls in external or script content.
            $unsafeStyle = $tag === 'style'
                && preg_match('/url\(|@import|expression|javascript:|behavior|-moz-binding/', strtolower(preg_replace('/\s+/', '', $child->textContent)));
            if (in_array($tag, self::BLOCKED_ELEMENTS, true) || $unsafeStyle) {
                $node->removeChild($child);
                continue;
            }
            self::scrubAttributes($child);
            self::scrub($child);
        }
        if ($node instanceof DOMElement) self::scrubAttributes($node);
    }

    private static function scrubAttributes(DOMElement $el): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $local = strtolower($attr->localName ?: $name);
            $value = trim(html_entity_decode((string) $attr->value, ENT_QUOTES | ENT_HTML5));
            $compact = preg_replace('/[\s\x00-\x1f]+/', '', strtolower($value));

            $remove = str_starts_with($local, 'on')
                || $local === 'href' && !str_starts_with($value, '#')
                || $name === 'xlink:href' && !str_starts_with($value, '#')
                || ($local === 'style' && preg_match('/url\(|expression|javascript:|@import|behavior|-moz-binding/', $compact))
                || preg_match('/^(javascript|vbscript|data):/', $compact);

            if ($remove) $el->removeAttributeNode($attr);
        }
    }
}
