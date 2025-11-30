<?php

/** @noinspection PhpComposerExtensionStubsInspection */

declare(strict_types=1);

namespace Argo\Serializer\XmlEncoder\Decoders;

use Argo\Serializer\XmlEncoder\Context\XmlEncoderContext;

final readonly class XmlDomDecoder
{
    public function decode(
        \DOMNode $node,
        XmlEncoderContext $context,
    ): object|string|array|null {
        $attributes = $this->parseXmlAttributes($node, $context);
        $value = $this->parseXmlValue($node, $context);

        if (count($attributes) !== 0) {
            $result = array_merge($attributes, ['#' => $value]);
            if (!$context->decodeAsAssociativeArray) {
                $result = (object) $result;
            }

            return $result;
        }

        return $value;
    }

    /**
     * Parse the input DOMNode attributes into an array.
     */
    private function parseXmlAttributes(\DOMNode $node, XmlEncoderContext $context): array
    {
        if (!$node->hasAttributes() || $node->attributes === null) {
            return [];
        }

        $attributes = [];

        foreach ($node->attributes as $attribute) {
            if (
                !is_numeric($attribute->nodeValue)
                || !$context->typeCastsAttributes
                || (
                    isset($attribute->nodeValue[1])
                    && $attribute->nodeValue[0] === '0'
                    && $attribute->nodeValue[1] !== '.'
                )
            ) {
                $attributes['@' . $attribute->nodeName] = $attribute->nodeValue;

                continue;
            }

            if (($value = filter_var($attribute->nodeValue, \FILTER_VALIDATE_INT)) !== false) {
                $attributes['@' . $attribute->nodeName] = $value;

                continue;
            }

            $attributes['@' . $attribute->nodeName] = (float) $attribute->nodeValue;
        }

        return $attributes;
    }

    /**
     * Parse the input DOMNode value (content and children) into an array or a string.
     */
    private function parseXmlValue(\DOMNode $node, XmlEncoderContext $context): object|array|string|null
    {
        if (!$node->hasChildNodes()) {
            return $node->nodeValue;
        }

        if (
            $node->childNodes->length === 1
            && in_array($node->firstChild?->nodeType, [\XML_TEXT_NODE, \XML_CDATA_SECTION_NODE])
        ) {
            return $node->firstChild?->nodeValue;
        }

        $values = [];
        foreach ($node->childNodes as $subNode) {
            if (in_array($subNode->nodeType, $context->decoderIgnoredNodeTypes, true)) {
                continue;
            }

            if ($subNode->nodeName === '#comment') {
                $values[$subNode->nodeName][] = $subNode->nodeValue;
            } else {
                $values[$subNode->nodeName][] = $this->decode($subNode, $context);
            }
        }

        foreach ($values as $key => $value) {
            if (
                !in_array($node->getNodePath(), $context->asCollectionPaths)
                && count($value) === 1
            ) {
                $values[$key] = current($value);
            }
        }

        if ($context->decodeAsAssociativeArray) {
            return $values;
        }

        return (object) $values;
    }
}
