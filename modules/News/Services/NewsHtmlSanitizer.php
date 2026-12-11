<?php

namespace Modules\News\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Allow-list HTML sanitizer for news post bodies.
 *
 * Built on ext-dom so the app needs no new dependency. Allowed elements keep
 * only their listed attributes; unknown wrappers (div, span, ...) are
 * unwrapped so their text survives; dangerous elements are dropped with
 * their content; comments (including Gutenberg block markers) are removed.
 * iframes survive only with an https src on a host in config('news.embed_hosts').
 *
 * NewsPost runs this on every save, so callers do not need to.
 */
class NewsHtmlSanitizer
{
    /**
     * Allowed element => allowed attributes.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'p' => ['style'],
        'h2' => ['style'],
        'h3' => ['style'],
        'h4' => ['style'],
        'strong' => [],
        'em' => [],
        'u' => [],
        's' => [],
        'a' => ['href'],
        'ul' => [],
        'ol' => [],
        'li' => [],
        'blockquote' => [],
        'figure' => [],
        'figcaption' => [],
        'img' => ['src', 'alt'],
        'br' => [],
        'hr' => [],
        'audio' => ['src', 'controls'],
        'source' => ['src', 'type'],
        'iframe' => ['src', 'width', 'height', 'title', 'allow', 'allowfullscreen'],
    ];

    /**
     * Elements mapped onto an allowed equivalent (pasted Word/Docs markup).
     *
     * @var array<string, string>
     */
    private const RENAMED = [
        'b' => 'strong',
        'i' => 'em',
        'del' => 's',
        'strike' => 's',
        'h1' => 'h2',
        'h5' => 'h4',
        'h6' => 'h4',
    ];

    /**
     * Elements removed together with everything inside them.
     *
     * @var list<string>
     */
    private const DROPPED = [
        'script', 'style', 'noscript', 'template', 'object', 'embed', 'applet',
        'form', 'input', 'button', 'select', 'option', 'textarea', 'svg', 'math',
        'head', 'title', 'meta', 'link', 'base', 'frame', 'frameset', 'canvas', 'video',
    ];

    private const ROOT_ID = 'news-sanitizer-root';

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>'
            .'<body><div id="'.self::ROOT_ID.'">'.$html.'</div></body></html>',
            LIBXML_NONET,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById(self::ROOT_ID);

        if (! $root) {
            return '';
        }

        $this->cleanChildren($root, false);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        // libxml's HTML4 serializer does not know <source> is a void element.
        return trim(str_replace('</source>', '', $output));
    }

    private function cleanChildren(DOMNode $parent, bool $insideAudio): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            $this->cleanNode($child, $insideAudio);
        }
    }

    private function cleanNode(DOMNode $node, bool $insideAudio): void
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return;
        }

        if (! $node instanceof DOMElement) {
            $node->parentNode?->removeChild($node);

            return;
        }

        $tag = strtolower($node->nodeName);

        if (in_array($tag, self::DROPPED, true)) {
            $node->parentNode?->removeChild($node);

            return;
        }

        if (isset(self::RENAMED[$tag])) {
            $node = $this->rename($node, self::RENAMED[$tag]);
            $tag = self::RENAMED[$tag];
        }

        if (! isset(self::ALLOWED[$tag])) {
            $this->cleanChildren($node, $insideAudio);
            $this->unwrap($node);

            return;
        }

        $this->filterAttributes($node, self::ALLOWED[$tag]);

        match ($tag) {
            'a' => $this->finishLink($node, $insideAudio),
            'img' => $this->requireAttribute($node, 'src'),
            'source' => $this->finishSource($node, $insideAudio),
            'iframe' => $this->finishIframe($node),
            'audio' => $this->finishAudio($node),
            default => $this->cleanChildren($node, $insideAudio),
        };
    }

    /**
     * @param  list<string>  $allowed
     */
    private function filterAttributes(DOMElement $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);
            $value = trim($attribute->nodeValue ?? '');
            $element->removeAttribute($attribute->nodeName);

            if (! in_array($name, $allowed, true)) {
                continue;
            }

            $clean = match ($name) {
                'href' => $this->safeUrl($value, ['http', 'https', 'mailto', 'tel']),
                'src' => $this->safeUrl($value, ['http', 'https']),
                'width', 'height' => preg_match('/^\d{1,4}%?$/', $value) ? $value : null,
                'allow' => preg_replace('/[^a-z0-9\-; ]/i', '', $value),
                'controls', 'allowfullscreen' => '',
                'type' => preg_match('#^[a-z]+/[a-z0-9.+\-]+$#i', $value) ? $value : null,
                'style' => $this->textAlignStyle($value),
                default => $value,
            };

            if ($clean !== null) {
                $element->setAttribute($name, $clean);
            }
        }
    }

    /**
     * Keep only the editor's paragraph alignment (center/right/justify) from
     * an inline style; every other declaration (fonts, colors from pasted
     * Word/Docs text) is dropped.
     */
    private function textAlignStyle(string $style): ?string
    {
        if (preg_match('/(?:^|;)\s*text-align\s*:\s*(center|right|justify)\s*(?:;|$)/i', $style, $matches) !== 1) {
            return null;
        }

        return 'text-align: '.strtolower($matches[1]);
    }

    /**
     * @param  list<string>  $schemes
     */
    private function safeUrl(string $url, array $schemes): ?string
    {
        if ($url === '') {
            return null;
        }

        $normalized = (string) preg_replace('/[\x00-\x20]+/', '', $url);

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $normalized, $matches)) {
            return in_array(strtolower($matches[1]), $schemes, true) ? $url : null;
        }

        // Relative and protocol-relative URLs have no scheme of their own.
        return $url;
    }

    private function finishLink(DOMElement $link, bool $insideAudio): void
    {
        $this->cleanChildren($link, $insideAudio);

        if (! $link->hasAttribute('href')) {
            $this->unwrap($link);
        }
    }

    private function finishIframe(DOMElement $iframe): void
    {
        $src = $iframe->getAttribute('src');
        $scheme = strtolower((string) parse_url($src, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($src, PHP_URL_HOST));
        $allowedHosts = array_map('strtolower', (array) config('news.embed_hosts', []));

        if ($scheme !== 'https' || ! in_array($host, $allowedHosts, true)) {
            $iframe->parentNode?->removeChild($iframe);

            return;
        }

        while ($iframe->firstChild) {
            $iframe->removeChild($iframe->firstChild);
        }
    }

    /**
     * <source> is kept only inside <audio>, as an empty element with a src.
     */
    private function finishSource(DOMElement $source, bool $insideAudio): void
    {
        if (! $insideAudio) {
            $source->parentNode?->removeChild($source);

            return;
        }

        while ($source->firstChild) {
            $source->removeChild($source->firstChild);
        }

        $this->requireAttribute($source, 'src');
    }

    private function finishAudio(DOMElement $audio): void
    {
        $this->cleanChildren($audio, true);

        $hasSource = false;

        foreach ($audio->childNodes as $child) {
            if ($child instanceof DOMElement && $child->nodeName === 'source') {
                $hasSource = true;
            }
        }

        if (! $audio->hasAttribute('src') && ! $hasSource) {
            $audio->parentNode?->removeChild($audio);
        }
    }

    private function requireAttribute(DOMElement $element, string $attribute): void
    {
        if (! $element->hasAttribute($attribute)) {
            $element->parentNode?->removeChild($element);
        }
    }

    private function rename(DOMElement $element, string $tag): DOMElement
    {
        $document = $element->ownerDocument;

        if (! $document) {
            return $element;
        }

        $replacement = $document->createElement($tag);

        while ($element->firstChild) {
            $replacement->appendChild($element->firstChild);
        }

        $element->parentNode?->replaceChild($replacement, $element);

        return $replacement;
    }

    private function unwrap(DOMNode $node): void
    {
        $parent = $node->parentNode;

        if (! $parent) {
            return;
        }

        while ($node->firstChild) {
            $parent->insertBefore($node->firstChild, $node);
        }

        $parent->removeChild($node);
    }
}
