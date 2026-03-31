<?php

namespace Brstoker\PeVersionReader\Extractors;

use Brstoker\PeVersionReader\Exceptions\FileNotFoundException;
use Brstoker\PeVersionReader\PeParser;
use Brstoker\PeVersionReader\VersionInfo;

class PeFileExtractor
{

    public function __construct(private readonly PeParser $parser) {}

    public function extract(string $path): VersionInfo
    {
        if (!file_exists($path)) {
            throw new FileNotFoundException("File not found: {$path}");
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!PeParser::supportsExtension($ext)) {
            throw new \InvalidArgumentException("Unsupported PE extension: .{$ext}");
        }

        return $this->parser->parse($path);
    }

}