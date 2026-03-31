<?php

namespace Brstoker\PeVersionReader\Extractors;


use ArchiveExtractorInterface;
use Brstoker\PeVersionReader\Exceptions\FileNotFoundException;
use Brstoker\PeVersionReader\Exceptions\UnsupportedFormatException;
use Brstoker\PeVersionReader\Extractors\Concerns\CleansUpTempDirectory;
use Brstoker\PeVersionReader\PeParser;
use Brstoker\PeVersionReader\Support\Shell;
use Brstoker\PeVersionReader\VersionInfo;
use RuntimeException;

class RarArchiveExtractor implements ArchiveExtractorInterface
{
    use CleansUpTempDirectory;

    public function __construct(private readonly PeParser $parser) {}

    public function extract(string $archivePath): ?VersionInfo
    {
        if (!file_exists($archivePath)) {
            throw new FileNotFoundException("File not found: {$archivePath}");
        }

        $binary = $this->resolveBinary();

        $baseName = strtolower(pathinfo($archivePath, PATHINFO_FILENAME));
        $tmpDir   = sys_get_temp_dir() . '/pe_extract_' . uniqid();
        mkdir($tmpDir, 0755, true);

        try {
            $listOutput = Shell::run($binary . ' lb ' . escapeshellarg($archivePath));

            if ($listOutput === null) {
                throw new RuntimeException("Failed to list rar archive: {$archivePath}");
            }

            $targetEntry = null;

            foreach (array_filter(explode("\n", trim($listOutput))) as $entry) {
                $entry     = trim($entry);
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
                '%s e -y %s %s %s',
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
            ? ['"C:\\Program Files\\WinRAR\\UnRAR.exe"', '"C:\\Program Files (x86)\\WinRAR\\UnRAR.exe"', 'unrar']
            : ['unrar'];

        foreach ($candidates as $bin) {
            if (Shell::commandExists(trim($bin, '"'))) {
                return $bin;
            }
        }

        throw new UnsupportedFormatException(
            Shell::isWindows()
                ? 'UnRAR.exe not found. Install WinRAR or add unrar to PATH.'
                : 'unrar not found. Install it: apt install unrar / brew install rar'
        );
    }
}