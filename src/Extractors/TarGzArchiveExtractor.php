<?php

namespace Brstoker\PeVersionReader\Extractors;

use ArchiveExtractorInterface;
use Brstoker\PeVersionReader\Extractors\Concerns\CleansUpTempDirectory;
use PharData;
use RuntimeException;
use Brstoker\PeVersionReader\Exceptions\FileNotFoundException;
use Brstoker\PeVersionReader\PeParser;
use Brstoker\PeVersionReader\VersionInfo;

class TarGzArchiveExtractor implements ArchiveExtractorInterface
{
    use CleansUpTempDirectory;

    public function __construct(private readonly PeParser $parser) {}

    /**
     * @inheritDoc
     */
    public function extract(string $archivePath): ?VersionInfo
    {
        if (!file_exists($archivePath)) {
            throw new FileNotFoundException("File not found: {$archivePath}");
        }

        $filename = pathinfo($archivePath, PATHINFO_FILENAME);
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'tar') {
            $filename = pathinfo($filename, PATHINFO_FILENAME);
        }
        $baseName = strtolower($filename);

        $tmpDir = sys_get_temp_dir() . '/pe_extract_' . uniqid();
        mkdir($tmpDir, 0755, true);

        try {
            try {
                $phar = new PharData($archivePath);
            } catch (\Exception $e) {
                throw new RuntimeException("Cannot open tar.gz: {$archivePath}", 0, $e);
            }

            $extractedPath = null;

            foreach ($phar as $entry) {
                $entryName = $entry->getFilename();
                $entryExt  = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                $entryBase = strtolower(pathinfo($entryName, PATHINFO_FILENAME));

                if ($entryBase === $baseName && PeParser::supportsExtension($entryExt)) {
                    $phar->extractTo($tmpDir, $entryName, true);
                    $extractedPath = $tmpDir . '/' . $entryName;
                    break;
                }
            }

            if ($extractedPath === null) {
                return null;
            }

            return $this->parser->parse($extractedPath);
        } finally {
            $this->removeDirectory($tmpDir);
        }
    }
}