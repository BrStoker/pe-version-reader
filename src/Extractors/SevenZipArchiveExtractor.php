<?php

namespace Brstoker\PeVersionReader\Extractors;

use ArchiveExtractorInterface;
use Brstoker\PeVersionReader\Exceptions\UnsupportedFormatException;
use Brstoker\PeVersionReader\Extractors\Concerns\CleansUpTempDirectory;
use Brstoker\PeVersionReader\Exceptions\FileNotFoundException;
use Brstoker\PeVersionReader\PeParser;
use Brstoker\PeVersionReader\Support\Shell;
use Brstoker\PeVersionReader\VersionInfo;
use RuntimeException;

class SevenZipArchiveExtractor implements ArchiveExtractorInterface
{
    use CleansUpTempDirectory;

    public function __construct(private readonly PeParser $parser) {}

    public function extract(string $archivePath): ?VersionInfo
    {
        if (!file_exists($archivePath)) {
            throw new FileNotFoundException("File not found: {$archivePath}");
        }

        $binary   = $this->resolveBinary();
        $baseName = strtolower(pathinfo($archivePath, PATHINFO_FILENAME));
        $tmpDir   = sys_get_temp_dir() . '/pe_extract_' . uniqid();
        mkdir($tmpDir, 0755, true);

        try {
            $listOutput = Shell::run(
                escapeshellarg($binary) . ' l -ba ' . escapeshellarg($archivePath)
            );

            if ($listOutput === null) {
                throw new RuntimeException("Failed to list 7z archive: {$archivePath}");
            }

            $targetEntry = null;

            foreach (explode("\n", trim($listOutput)) as $line) {
                $parts = preg_split('/\s+/', trim($line), 6);
                $entry = isset($parts[5]) ? trim($parts[5]) : null;

                if ($entry === null) {
                    continue;
                }

                $entryExt  = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                $entryBase = strtolower(pathinfo($entry, PATHINFO_FILENAME));

                if (Shell::isNested($entry)) {
                    continue;
                }

                if ($entryBase === $baseName && PeParser::supportsExtension($entryExt)) {
                    $targetEntry = $entry;
                    break;
                }
            }

            if ($targetEntry === null) {
                return null;
            }

            Shell::run(sprintf(
                '%s e -y %s %s -o%s',
                escapeshellarg($binary),
                escapeshellarg($archivePath),
                escapeshellarg($targetEntry),
                escapeshellarg($tmpDir)
            ));

            $extractedPath = $tmpDir . DIRECTORY_SEPARATOR . $targetEntry;

            if (!file_exists($extractedPath)) {
                throw new RuntimeException("Extraction failed for: {$targetEntry}");
            }

            return $this->parser->parse($extractedPath);
        } finally {
            $this->removeDirectory($tmpDir);
        }
    }

    private function resolveBinary(): string
    {
        $candidates = Shell::isWindows()
            ? [
                '"C:\\Program Files\\7-Zip\\7z.exe"',
                '"C:\\Program Files (x86)\\7-Zip\\7z.exe"',
                '7z', '7za',
            ]
            : ['7z', '7za', '7zz'];

        foreach ($candidates as $bin) {
            if (Shell::commandExists(trim($bin, '"'))) {
                return $bin;
            }
        }

        throw new UnsupportedFormatException(
            Shell::isWindows()
                ? '7z.exe not found. Install 7-Zip or add it to PATH.'
                : '7z not found. Install it: apt install p7zip-full / brew install p7zip'
        );
    }
}