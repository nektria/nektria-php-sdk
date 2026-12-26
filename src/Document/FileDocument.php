<?php

declare(strict_types=1);

namespace Nektria\Document;

use Nektria\Service\ContextService;

use function count;

use const DIRECTORY_SEPARATOR;

readonly class FileDocument extends Document
{
    /** @var non-empty-string */
    public string $filename;

    /** @var non-empty-string */
    public string $mime;

    /** @var non-negative-int */
    public int $size;

    /**
     * @param non-empty-string $file
     * @param non-empty-string|null $filename
     * @param non-empty-string|null $mime
     */
    public function __construct(
        public string $file,
        public ?int $maxAge = null,
        ?string $filename = null,
        ?string $mime = null,
    ) {

        $size = filesize($file);
        if ($size === false) {
            $size = 0;
        }

        $this->size = $size;
        $parts = explode(DIRECTORY_SEPARATOR, $file);
        /** @var non-empty-string $f */
        $f = $filename ?? $parts[count($parts) - 1];
        $this->filename = $f;
        if ($mime === null) {
            /** @var non-empty-string|false $autoMime */
            $autoMime = mime_content_type($file);

            if ($autoMime === false) {
                $autoMime = 'application/octet-stream';
            }

            $mime = $autoMime;
        }
        $this->mime = $mime;
    }

    public function data(?ContextService $context): array
    {
        return [
            'path' => $this->file,
            'name' => $this->filename,
            'size' => $this->size,
            'mime' => $this->mime,
        ];
    }
}
