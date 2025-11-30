<?php

declare(strict_types=1);

namespace Argo\Serializer\XmlEncoder;

use Argo\Serializer\Context\ContextBag;
use Argo\Serializer\Contract\DecoderInterface;
use Argo\Serializer\Contract\EncoderInterface;
use Argo\Serializer\Exception\DecodeException;
use Argo\Serializer\Exception\EncodeException;
use Argo\Serializer\XmlEncoder\Context\XmlEncoderContext;
use Argo\Serializer\XmlEncoder\Decoders\XmlDomDecoder;
use Argo\Serializer\XmlEncoder\Decoders\XmlDomEncoder;

/**
 * @api
 */
readonly class XmlEncoder implements EncoderInterface, DecoderInterface
{
    public const string FORMAT = 'xml';

    public function __construct(
        private XmlDomDecoder $xmlDomDecoder = new XmlDomDecoder(),
        private XmlDomEncoder $xmlDomEncoder = new XmlDomEncoder(),
    ) {}

    public function supportsDecoding(string $format, ContextBag $contextBag = new ContextBag()): bool
    {
        return self::FORMAT === $format;
    }

    public function supportsEncoding(string $format, ContextBag $contextBag = new ContextBag()): bool
    {
        return self::FORMAT === $format;
    }

    public function decode(string $data, string $format, ContextBag $contextBag = new ContextBag()): mixed
    {
        if (trim($data) === '') {
            throw new DecodeException('Invalid XML data, it cannot be empty.');
        }
        /** @var non-empty-string $data */
        $encoderContext = $contextBag->get(XmlEncoderContext::class);

        $internalErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $document = new \DOMDocument();
        $document->loadXML($data, $encoderContext->loadOptions);

        libxml_use_internal_errors($internalErrors);

        if ($error = libxml_get_last_error()) {
            libxml_clear_errors();

            throw new DecodeException($error->message);
        }

        $rootNode = $this->findRootNode($document, $encoderContext);

        if (!$rootNode) {
            throw new DecodeException('Not found root node.');
        }

        return $this->xmlDomDecoder->decode($rootNode, $encoderContext);
    }

    private function findRootNode(\DOMDocument $document, XmlEncoderContext $context): ?\DOMNode
    {
        $rootNode = null;

        foreach ($document->childNodes as $child) {
            if (in_array($child->nodeType, $context->decoderIgnoredNodeTypes, true)) {
                continue;
            }

            if ($child->nodeType === \XML_DOCUMENT_TYPE_NODE) {
                throw new DecodeException('Document types are not allowed.');
            }

            if (!$rootNode) {
                $rootNode = $child;
            }
        }

        return $rootNode;
    }

    public function encode(mixed $data, string $format, ContextBag $contextBag = new ContextBag()): string
    {
        $encoderContext = $contextBag->get(XmlEncoderContext::class);

        $ignorePiNode = in_array(\XML_PI_NODE, $encoderContext->encoderIgnoredNodeTypes, true);

        $document = $this->createDomDocument($encoderContext);

        try {
            if ($data !== null && !is_scalar($data)) {
                $root = $document->createElement($encoderContext->rootNodeName);
                $document->appendChild($root);
                $this->xmlDomEncoder->buildXml($root, $data, $format, $encoderContext);
            } else {
                $this->xmlDomEncoder->appendNode(
                    $document,
                    $data,
                    $format,
                    $encoderContext,
                    $encoderContext->rootNodeName,
                );
            }
        } catch (EncodeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new EncodeException('Error while encode', $e);
        }

        return $document->saveXML($ignorePiNode ? $document->documentElement : null, $encoderContext->saveOptions);
    }

    private function createDomDocument(XmlEncoderContext $context): \DOMDocument
    {
        $document = new \DOMDocument();
        if ($context->version !== null) {
            $document->xmlVersion = $context->version;
        }
        if ($context->encoding !== null) {
            $document->encoding = $context->encoding;
        }
        if ($context->formatOutput !== null) {
            $document->formatOutput = $context->formatOutput;
        }
        if ($context->standalone !== null) {
            $document->xmlStandalone = $context->standalone;
        }

        return $document;
    }
}
