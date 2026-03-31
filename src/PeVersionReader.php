<?php

namespace Brstoker\PeVersionReader;

use InvalidArgumentException;
use Brstoker\PeVersionReader\Extractors\PeFileExtractor;
use Brstoker\PeVersionReader\Extractors\RarArchiveExtractor;
use Brstoker\PeVersionReader\Extractors\SevenZipArchiveExtractor;
use Brstoker\PeVersionReader\Extractors\TarGzArchiveExtractor;
use Brstoker\PeVersionReader\Extractors\ZipArchiveExtractor;

class PeVersionReader
{
    public function __construct(
        private readonly PeFileExtractor       $peExtractor,
        private readonly ZipArchiveExtractor   $zipExtractor,
        private readonly TarGzArchiveExtractor $tarGzExtractor,
        private readonly RarArchiveExtractor   $rarExtractor,
        private readonly SevenZipArchiveExtractor $sevenZipExtractor,
    ) {}

    /**
     * Автоматически определяет тип файла и извлекает версию.
     */
    public function read(string $path): ?VersionInfo
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // .tar.gz — двойное расширение
        if ($ext === 'gz' && str_ends_with(strtolower($path), '.tar.gz')) {
            return $this->tarGzExtractor->extract($path);
        }

        return match ($ext) {
            'exe', 'dll', 'sys' => $this->peExtractor->extract($path),
            'zip'               => $this->zipExtractor->extract($path),
            'rar'               => $this->rarExtractor->extract($path),
            '7z'                => $this->sevenZipExtractor->extract($path),
            default             => throw new InvalidArgumentException("Unsupported file type: .{$ext}"),
        };
    }
}