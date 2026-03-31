<?php

namespace Brstoker\PeVersionReader\Extractors;

use ArchiveExtractorInterface;
use Brstoker\PeVersionReader\Extractors\Concerns\CleansUpTempDirectory;
use RuntimeException;
use Brstoker\PeVersionReader\Exceptions\FileNotFoundException;
use Brstoker\PeVersionReader\PeParser;
use Brstoker\PeVersionReader\VersionInfo;
use ZipArchive;

class ZipArchiveExtractor implements ArchiveExtractorInterface
{
    use CleansUpTempDirectory;

    public function __construct(private readonly PeParser $parser) {}
    public function extract(string $archivePath): ?VersionInfo
    {
        if (!file_exists($archivePath)) {
            throw new FileNotFoundException("File not found: {$archivePath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException("Cannot open zip: {$archivePath}");
        }

        $baseName = strtolower(pathinfo($archivePath, PATHINFO_FILENAME));
        $tmpDir   = sys_get_temp_dir() . '/pe_extract_' . uniqid();
        mkdir($tmpDir, 0755, true);

        try {
            $extractedPath = $this->findAndExtract($zip, $baseName, $tmpDir);
            $zip->close();

            if ($extractedPath === null) {
                return null;
            }

            return $this->parser->parse($extractedPath);
        } finally {
            $this->removeDirectory($tmpDir);
        }
    }

    private function findAndExtract(ZipArchive $zip, string $baseName, string $tmpDir): ?string
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry    = $zip->getNameIndex($i);
            $entryExt = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            $entryBase = strtolower(pathinfo($entry, PATHINFO_FILENAME));

            // только корень архива
            if (str_contains($entry, '/')) {
                continue;
            }

            // имя совпадает + расширение PE
            if ($entryBase === $baseName && PeParser::supportsExtension($entryExt)) {
                $zip->extractTo($tmpDir, $entry);
                return $tmpDir . '/' . $entry;
            }
        }

        return null;
    }
}