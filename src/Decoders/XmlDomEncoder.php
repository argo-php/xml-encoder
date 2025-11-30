<?php

/** @noinspection PhpComposerExtensionStubsInspection */

declare(strict_types=1);

namespace Argo\Serializer\XmlEncoder\Decoders;

use Argo\Serializer\Exception\EncodeException;
use Argo\Serializer\XmlEncoder\Context\XmlEncoderContext;

final readonly class XmlDomEncoder
{
    /**
     * Parse the data and convert it to DOMElements.
     *
     * @throws EncodeException
     */
    public function buildXml(
        \DOMElement $parentNode,
        mixed $data,
        string $format,
        XmlEncoderContext $context,
    ): bool {
        $append = true;

        if (is_object($data)) {
            $data = (array) $data;
        }

        if (!is_array($data)) {
            $type = !is_resource($data)
                ? var_export($data, true)
                : sprintf('%s resource', get_resource_type($data));

            throw new EncodeException('An unexpected value could not be encoded: ' . $type);
        }

        foreach ($data as $key => $value) {
            // This is the magic @ attribute types.
            if (str_starts_with((string) $key, '@') && $this->isElementNameValid($attributeName = substr($key, 1))) {
                if ($value === null) {
                    continue;
                }
                if (!is_scalar($value)) {
                    $type = !is_resource($value)
                        ? var_export($value, true)
                        : sprintf('%s resource', get_resource_type($value));
                    throw new EncodeException('An unexpected value could not be encoded: ' . $type);
                }
                if (is_bool($value)) {
                    $value = (int) $value;
                }
                $parentNode->setAttribute($attributeName, (string) $value);
            } elseif ('#' === $key) {
                $append = $this->selectNodeType($parentNode, $value, $format, $context);
            } elseif ('#comment' === $key) {
                if (!in_array(\XML_COMMENT_NODE, $context->encoderIgnoredNodeTypes, true)) {
                    $append = $this->appendComment($parentNode, $value);
                }
            } elseif (is_array($value) && is_numeric($key) === false) {
                // Is this array fully numeric keys?
                if (ctype_digit(implode('', array_keys($value)))) {
                    /*
                     * Create nodes to append to $parentNode based on the $key of this array
                     * Produces <xml><item>0</item><item>1</item></xml>
                     * From ["item" => [0,1]];.
                     */
                    foreach ($value as $subData) {
                        $append = $this->appendNode($parentNode, $subData, $format, $context, $key);
                    }
                } else {
                    $append = $this->appendNode($parentNode, $value, $format, $context, $key);
                }
            } elseif (is_numeric($key) || !$this->isElementNameValid($key)) {
                $append = $this->appendNode($parentNode, $value, $format, $context, 'item', (string) $key);
            } elseif ($value !== null || !$context->removeEmptyTags) {
                $append = $this->appendNode($parentNode, $value, $format, $context, $key);
            }
        }

        return $append;
    }

    /**
     * Selects the type of node to create and appends it to the parent.
     * @throws EncodeException
     */
    public function appendNode(
        \DOMNode $parentNode,
        mixed $data,
        string $format,
        XmlEncoderContext $context,
        string $nodeName,
        ?string $key = null,
    ): bool {
        try {
            $dom = $parentNode instanceof \DOMDocument ? $parentNode : $parentNode->ownerDocument;
            $node = $dom->createElement($nodeName);
            if ($key !== null) {
                $node->setAttribute('key', $key);
            }
            $appendNode = $this->selectNodeType($node, $data, $format, $context);
            // we may have decided not to append this node, either in error or if its $nodeName is not valid
            if ($appendNode) {
                $parentNode->appendChild($node);
            }
        } catch (\Throwable $e) {
            throw new EncodeException($e->getMessage(), $e);
        }

        return $appendNode;
    }

    protected function appendText(\DOMElement $node, string $value): bool
    {
        $nodeText = $node->ownerDocument->createTextNode($value);
        $node->appendChild($nodeText);

        return true;
    }

    protected function appendCData(\DOMElement $node, string $value): bool
    {
        $nodeText = $node->ownerDocument->createCDATASection($value);
        $node->appendChild($nodeText);

        return true;
    }

    protected function appendComment(\DOMElement $node, string $data): bool
    {
        $node->appendChild($node->ownerDocument->createComment($data));

        return true;
    }

    /**
     * Checks the name is a valid xml element name.
     */
    protected function isElementNameValid(string $name): bool
    {
        return $name
            && !str_contains($name, ' ')
            && preg_match('#^[\pL_][\pL0-9._:-]*$#ui', $name);
    }

    /**
     * Checks if a value contains any characters which would require CDATA wrapping.
     */
    private function needsCdataWrapping(string $value, XmlEncoderContext $context): bool
    {
        return $context->CDataWrapping && preg_match('/[<>&]/', $value);
    }

    /**
     * Tests the value being passed and decide what sort of element to create.
     */
    private function selectNodeType(\DOMElement $node, mixed $value, string $format, XmlEncoderContext $context): bool
    {
        if (is_array($value) || is_object($value)) {
            return $this->buildXml($node, $value, $format, $context);
        }
        if (is_numeric($value)) {
            return $this->appendText($node, (string) $value);
        }
        if (\is_string($value) && $this->needsCdataWrapping($value, $context)) {
            return $this->appendCData($node, $value);
        }
        if (\is_string($value)) {
            return $this->appendText($node, $value);
        }
        if (\is_bool($value)) {
            return $this->appendText($node, (string) (int) $value);
        }

        return true;
    }
}
