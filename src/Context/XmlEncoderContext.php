<?php

declare(strict_types=1);

namespace Argo\Serializer\XmlEncoder\Context;

use Argo\Serializer\Contract\ContextInterface;

/**
 * @api
 */
readonly class XmlEncoderContext implements ContextInterface
{
    public function __construct(
        public array $asCollectionPaths = [],
        public array $decoderIgnoredNodeTypes = [\XML_PI_NODE, \XML_COMMENT_NODE],
        public array $encoderIgnoredNodeTypes = [],
        public int $loadOptions = \LIBXML_NONET | \LIBXML_NOBLANKS,
        public int $saveOptions = 0,
        public bool $removeEmptyTags = false,
        public string $rootNodeName = 'response',
        public bool $typeCastsAttributes = true,
        public bool $CDataWrapping = true,
        public ?string $encoding = null,
        public ?bool $formatOutput = null,
        public ?bool $standalone = null,
        public ?string $version = null,
        public bool $decodeAsAssociativeArray = false,
    ) {}

    public function setAsCollectionPaths(array $paths): self
    {
        return new self(
            $paths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setDecoderIgnoredNodeTypes(array $nodeTypes): self
    {
        return new self(
            $this->asCollectionPaths,
            $nodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setEncoderIgnoredNodeTypes(array $nodeTypes): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $nodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setLoadOptions(int $loadOptions): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setSaveOptions(int $saveOptions): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setRemoveEmptyTags(bool $removeEmptyTags): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setRootNodeName(string $rootNodeName): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setTypeCastsAttributes(bool $typeCastsAttributes): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setCDataWrapping(bool $cDataWrapping): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $cDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setEncoding(string $encoding): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setFormatOutput(bool $formatOutput): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $formatOutput,
            $this->standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setStandalone(bool $standalone): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $standalone,
            $this->version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setVersion(string $version): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $version,
            $this->decodeAsAssociativeArray,
        );
    }

    public function setDecodeAsAssociativeArray(bool $decodeAsAssociativeArray): self
    {
        return new self(
            $this->asCollectionPaths,
            $this->decoderIgnoredNodeTypes,
            $this->encoderIgnoredNodeTypes,
            $this->loadOptions,
            $this->saveOptions,
            $this->removeEmptyTags,
            $this->rootNodeName,
            $this->typeCastsAttributes,
            $this->CDataWrapping,
            $this->encoding,
            $this->formatOutput,
            $this->standalone,
            $this->version,
            $decodeAsAssociativeArray,
        );
    }
}
