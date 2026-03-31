<?php

use Brstoker\PeVersionReader\VersionInfo;
interface ArchiveExtractorInterface
{

    /**
     * Ищет PE-файл с именем архива в корне архива и возвращает его версию.
     * Возвращает null если файл не найден.
     */
    public function extract(string $archivePath): ?VersionInfo;

}