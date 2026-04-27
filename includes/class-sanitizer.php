<?php
/**
 * SVG Sanitizer — strips dangerous elements and attributes.
 *
 * @package AodnSvg
 */

namespace AodnSvg;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Sanitizes SVG content by removing dangerous elements and attributes
 * that could enable XSS, XML entity attacks, or code injection.
 */
class Sanitizer {

    /**
     * Allowed SVG elements (whitelist approach).
     *
     * @var string[]
     */
    private const ALLOWED_ELEMENTS = [
        'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline',
        'polygon', 'text', 'tspan', 'textpath', 'defs', 'use', 'symbol',
        'clippath', 'mask', 'pattern', 'image', 'switch',
        'lineargradient', 'radialgradient', 'stop', 'filter',
        'fegaussianblur', 'feoffset', 'feblend', 'fecolormatrix',
        'fecomponenttransfer', 'fecomposite', 'feconvolvematrix',
        'fediffuselighting', 'fedisplacementmap', 'feflood', 'feimage',
        'femerge', 'femergenode', 'femorphology', 'fepointlight',
        'fespecularlighting', 'fespotlight', 'fetile', 'feturbulence',
        'title', 'desc', 'metadata',
        'a', 'marker', 'animate', 'animatetransform', 'animatemotion', 'set',
    ];

    /**
     * Allowed SVG attributes (whitelist approach).
     *
     * @var string[]
     */
    private const ALLOWED_ATTRIBUTES = [
        // Core
        'id', 'class', 'style', 'lang', 'tabindex',
        // SVG-specific
        'xmlns', 'xmlns:xlink', 'xmlns:svg', 'version', 'baseprofile',
        'viewbox', 'preserveaspectratio', 'width', 'height',
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry',
        'd', 'points', 'pathlength',
        'transform', 'clip-path', 'clip-rule', 'mask',
        // Presentation
        'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'stroke-dasharray',
        'stroke-dashoffset', 'stroke-miterlimit', 'stroke-opacity',
        'opacity', 'color', 'display', 'visibility', 'overflow',
        'font-family', 'font-size', 'font-style', 'font-variant',
        'font-weight', 'text-anchor', 'text-decoration', 'dominant-baseline',
        'alignment-baseline', 'baseline-shift', 'letter-spacing',
        'word-spacing', 'direction', 'writing-mode',
        'stop-color', 'stop-opacity', 'flood-color', 'flood-opacity',
        'lighting-color', 'color-interpolation', 'color-interpolation-filters',
        // Gradient / Pattern
        'gradientunits', 'gradienttransform', 'spreadmethod',
        'patternunits', 'patterntransform', 'patterncontentunits',
        'offset', 'fx', 'fy', 'fr',
        // Filter
        'filterunits', 'primitiveunits', 'in', 'in2', 'result',
        'stddeviation', 'dx', 'dy', 'values', 'type', 'mode',
        'operator', 'k1', 'k2', 'k3', 'k4',
        'surfacescale', 'specularconstant', 'specularexponent',
        // Reference
        'href', 'xlink:href',
        // Marker
        'markerwidth', 'markerheight', 'orient', 'refx', 'refy',
        'markerunits', 'marker-start', 'marker-mid', 'marker-end',
        // Animation
        'attributename', 'begin', 'dur', 'end', 'repeatcount',
        'repeatdur', 'from', 'to', 'by', 'keypoints', 'keytimes',
        'keysplines', 'calcmode', 'additive', 'accumulate',
        // Clip / use
        'clippathunits', 'maskunits', 'maskcontentunits',
        // Data attributes
        'data-name', 'data-id',
        // Aria
        'role', 'aria-label', 'aria-labelledby', 'aria-describedby',
        'aria-hidden', 'focusable',
    ];

    /**
     * Dangerous elements that must be stripped (blacklist for extra safety).
     *
     * @var string[]
     */
    private const DANGEROUS_ELEMENTS = [
        'script', 'object', 'embed', 'iframe', 'applet', 'form', 'input',
        'textarea', 'select', 'button', 'link', 'base', 'meta',
    ];

    /**
     * Dangerous attributes that must be stripped.
     *
     * @var string[]
     */
    private const DANGEROUS_ATTRIBUTES = [
        'onload', 'onclick', 'onerror', 'onmouseover', 'onmouseout',
        'onmouseenter', 'onmouseleave', 'onfocus', 'onblur', 'onchange',
        'onsubmit', 'onreset', 'onselect', 'onabort', 'ondblclick',
        'onkeydown', 'onkeypress', 'onkeyup', 'onmousedown', 'onmouseup',
        'onmousemove', 'oncontextmenu', 'ondrag', 'ondragend', 'ondragenter',
        'ondragleave', 'ondragover', 'ondragstart', 'ondrop', 'onscroll',
        'ontouchstart', 'ontouchend', 'ontouchmove', 'ontouchcancel',
        'onwheel', 'onanimationstart', 'onanimationend', 'onanimationiteration',
        'ontransitionend', 'onresize', 'formaction',
    ];

    /**
     * Sanitize SVG content.
     *
     * @param string $content Raw SVG content.
     * @return string|false Sanitized SVG content, or false if invalid/dangerous.
     */
    public function sanitize( string $content ) {
        // Basic validation
        $content = trim($content);
        if (empty($content)) {
            return false;
        }

        // Remove XML processing instructions that could be dangerous
        $content = preg_replace('/<\?xml.*?\?>/si', '', $content);

        // Remove DOCTYPE declarations (prevent XXE attacks)
        $content = preg_replace('/<!DOCTYPE[^>]*>/si', '', $content);

        // Remove ENTITY declarations (prevent XXE attacks)
        $content = preg_replace('/<!ENTITY[^>]*>/si', '', $content);

        // Remove CDATA sections that might contain scripts
        $content = preg_replace('/<!\[CDATA\[.*?\]\]>/s', '', $content);

        // Must contain an <svg element
        if (stripos($content, '<svg') === false) {
            return false;
        }

        // Load as DOM
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        $dom->formatOutput = false;
        $dom->preserveWhiteSpace = true;
        $dom->strictErrorChecking = false;

        // Wrap in XML declaration for proper parsing
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . $content;
        $loaded = $dom->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();

        if (! $loaded) {
            return false;
        }

        // Walk the DOM and sanitize
        $this->sanitize_node($dom->documentElement);

        // Remove dangerous elements
        $this->remove_dangerous_elements($dom);

        // Output
        $output = $dom->saveXML($dom->documentElement);
        if ($output === false) {
            return false;
        }

        // Final check: no script tags or event handlers should remain
        if (preg_match('/<script[\s>]/i', $output)) {
            return false;
        }
        if (preg_match('/\bon\w+\s*=/i', $output)) {
            return false;
        }

        return $output;
    }

    /**
     * Recursively sanitize a DOM node.
     *
     * @param \DOMNode $node The node to sanitize.
     */
    private function sanitize_node(\DOMNode $node): void {
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }

        $tag_name = strtolower($node->nodeName);

        // Remove unknown/dangerous elements
        if (! in_array($tag_name, self::ALLOWED_ELEMENTS, true)) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
            return;
        }

        // Remove dangerous attributes
        $attrs_to_remove = [];
        if ($node->hasAttributes()) {
            foreach ($node->attributes as $attr) {
                $attr_name = strtolower($attr->nodeName);
                $attr_value = strtolower($attr->nodeValue);

                // Check against dangerous attributes
                if (in_array($attr_name, self::DANGEROUS_ATTRIBUTES, true)) {
                    $attrs_to_remove[] = $attr->nodeName;
                    continue;
                }

                // Check for event handler pattern (on*)
                if (strpos($attr_name, 'on') === 0) {
                    $attrs_to_remove[] = $attr->nodeName;
                    continue;
                }

                // Check for javascript: or data: URIs in href/xlink:href
                if (in_array($attr_name, ['href', 'xlink:href'], true)) {
                    if (preg_match('/^\s*(javascript|data|vbscript|blob|file):/i', $attr_value)) {
                        $attrs_to_remove[] = $attr->nodeName;
                        continue;
                    }
                }

                // Check style attribute for javascript
                if ($attr_name === 'style') {
                    if (preg_match('/(javascript|expression)/i', $attr_value)) {
                        $attrs_to_remove[] = $attr->nodeName;
                        continue;
                    }
                    if (preg_match('/url\s*\(\s*["\']?\s*(javascript|data|vbscript|blob|file):/i', $attr_value)) {
                        $attrs_to_remove[] = $attr->nodeName;
                        continue;
                    }
                }

                // Check against allowed attributes (only if not a data-* or aria-* attr)
                if (strpos($attr_name, 'data-') !== 0 && strpos($attr_name, 'aria-') !== 0) {
                    if (! in_array($attr_name, self::ALLOWED_ATTRIBUTES, true)) {
                        $attrs_to_remove[] = $attr->nodeName;
                    }
                }
            }
        }

        foreach ($attrs_to_remove as $attr_name) {
            $node->removeAttribute($attr_name);
        }

        // Recurse into children (collect first to avoid mutation during iteration)
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            $this->sanitize_node($child);
        }
    }

    /**
     * Remove explicitly dangerous elements from the DOM.
     *
     * @param \DOMDocument $dom The document to clean.
     */
    private function remove_dangerous_elements(\DOMDocument $dom): void {
        foreach (self::DANGEROUS_ELEMENTS as $tag) {
            $elements = $dom->getElementsByTagName($tag);
            // Collect first, then remove (can't modify during iteration)
            $to_remove = [];
            foreach ($elements as $el) {
                $to_remove[] = $el;
            }
            foreach ($to_remove as $el) {
                if ($el->parentNode) {
                    $el->parentNode->removeChild($el);
                }
            }
        }
    }
}
