<?php
/**
 * Copyright (c) 2024
 * MIT License
 * Module AnassTouatiCoder_Base
 * Author Anass TOUATI anass1touati@gmail.com
 */
declare(strict_types=1);

namespace AnassTouatiCoder\Base\Model\Config\Backend;

use DOMDocument;
use DOMElement;
use Magento\Config\Model\Config\Backend\File;
use Magento\Framework\Exception\LocalizedException;

class SVGImage extends File
{
    private const MAX_BYTES = 131072;
    private const SVG_NS = 'http://www.w3.org/2000/svg';
    private const ELEMENTS = [
        'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polygon', 'polyline', 'title', 'desc'
    ];
    private const ATTRIBUTES = [
        'viewBox', 'width', 'height', 'preserveAspectRatio', 'version', 'x', 'y', 'x1', 'y1', 'x2', 'y2',
        'cx', 'cy', 'r', 'rx', 'ry', 'd', 'points', 'transform', 'fill', 'fill-rule', 'fill-opacity',
        'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-opacity',
        'stroke-dasharray', 'stroke-dashoffset', 'opacity', 'color', 'role', 'aria-hidden', 'aria-label', 'focusable'
    ];

    protected function _getAllowedExtensions()
    {
        return ['svg'];
    }

    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value) && !empty($value['delete'])) {
            $this->setValue('');
            return $this;
        }

        $file = $this->getFileData();
        if (empty($file['tmp_name'])) {
            $this->unsValue();
            return $this;
        }

        $this->validateSvgFile($file);
        $contents = file_get_contents($file['tmp_name'], false, null, 0, self::MAX_BYTES + 1);
        if ($contents === false || strlen($contents) > self::MAX_BYTES) {
            throw new LocalizedException(__('Upload a readable SVG icon of at most 128 KiB.'));
        }
        $this->setValue($this->sanitizeSvg($contents));
        return $this;
    }

    protected function validateSvgFile(array $fileData)
    {
        $path = $fileData['tmp_name'];
        $extension = strtolower(pathinfo($fileData['name'] ?? '', PATHINFO_EXTENSION));
        if (!is_string($path) || !is_uploaded_file($path)
            || !in_array($extension, $this->_getAllowedExtensions(), true)
        ) {
            throw new LocalizedException(__('Please upload an SVG file.'));
        }
        if (filesize($path) > self::MAX_BYTES) {
            throw new LocalizedException(__('SVG icons must be at most 128 KiB.'));
        }
        if ((new \finfo(FILEINFO_MIME_TYPE))->file($path) !== 'image/svg+xml') {
            throw new LocalizedException(__('The uploaded file is not an SVG image.'));
        }
    }

    private function sanitizeSvg(string $contents): string
    {
        if (trim($contents) === '' || strpos($contents, "\0") !== false || stripos($contents, '<!DOCTYPE') !== false) {
            throw new LocalizedException(__('Upload a non-empty SVG without a document type declaration.'));
        }

        $source = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $loaded = $source->loadXML($contents, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $root = $source->documentElement;
        if (!$loaded || $source->doctype || !$root || $root->localName !== 'svg' || $root->namespaceURI !== self::SVG_NS) {
            throw new LocalizedException(__('Upload valid SVG XML with the SVG namespace.'));
        }

        // Rebuild the icon so no source namespace declarations or processing instructions survive.
        $clean = new DOMDocument('1.0', 'UTF-8');
        $icon = $clean->createElementNS(self::SVG_NS, 'svg');
        $clean->appendChild($icon);
        $this->copyIcon($root, $icon, $this->extractClassFills($root));
        return $clean->saveXML($icon);
    }

    /**
     * Convert simple icon editor fill rules to attributes. Never copy CSS into storefront markup.
     */
    private function extractClassFills(DOMElement $root): array
    {
        $fills = [];
        $pattern = '/^\.([a-zA-Z_][\w-]*)\s*\{\s*fill\s*:\s*(none|#[a-fA-F0-9]{3}(?:[a-fA-F0-9]{3})?)\s*;?\s*\}$/D';
        foreach ($root->getElementsByTagNameNS(self::SVG_NS, 'style') as $style) {
            if ($style->parentNode !== $root || $style->getElementsByTagName('*')->length
                || $style->hasAttribute('media') || !preg_match($pattern, trim($style->textContent), $match)
            ) {
                throw new LocalizedException(__('Use SVG fill attributes instead of complex stylesheets.'));
            }
            $fills[$match[1]] = $match[2];
        }
        return $fills;
    }

    private function copyIcon(DOMElement $source, DOMElement $target, array $fills): void
    {
        foreach ($source->attributes as $attribute) {
            $name = $attribute->nodeName;
            $value = trim($attribute->value);
            if (in_array($name, ['id', 'xml:space'], true) || ($name === 'class' && isset($fills[$value]))) {
                continue;
            }
            if (!in_array($name, self::ATTRIBUTES, true)
                || !preg_match('/^[a-zA-Z0-9.,%#() +\s-]*$/D', $value)
                || preg_match('/url\s*\(/i', $value)
            ) {
                throw new LocalizedException(__('Use a static SVG without custom attributes, styles or links.'));
            }
            $target->setAttribute($name, $value);
        }

        $class = trim($source->getAttribute('class'));
        if (isset($fills[$class])) {
            $target->setAttribute('fill', $fills[$class]);
        }

        foreach ($source->childNodes as $child) {
            if ($child->namespaceURI === self::SVG_NS && $child->localName === 'style') {
                continue;
            }
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                continue;
            }
            if ($child->nodeType === XML_TEXT_NODE) {
                if (in_array($source->localName, ['title', 'desc'], true)) {
                    $target->appendChild($target->ownerDocument->createTextNode($child->nodeValue));
                    continue;
                }
                if (trim($child->nodeValue) === '') {
                    continue;
                }
            }
            if (!$child instanceof DOMElement || $child->namespaceURI !== self::SVG_NS
                || !in_array($child->localName, self::ELEMENTS, true)
            ) {
                throw new LocalizedException(__('Use a static SVG containing only groups, shapes, titles and descriptions.'));
            }
            $element = $target->ownerDocument->createElementNS(self::SVG_NS, $child->localName);
            $target->appendChild($element);
            $this->copyIcon($child, $element, $fills);
        }
    }
}
