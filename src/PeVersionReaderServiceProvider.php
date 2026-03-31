<?php

namespace Brstoker\PeVersionReader;

use Illuminate\Support\ServiceProvider;
use Brstoker\PeVersionReader\Extractors\PeFileExtractor;
use Brstoker\PeVersionReader\Extractors\RarArchiveExtractor;
use Brstoker\PeVersionReader\Extractors\SevenZipArchiveExtractor;
use Brstoker\PeVersionReader\Extractors\TarGzArchiveExtractor;
use Brstoker\PeVersionReader\Extractors\ZipArchiveExtractor;

class PeVersionReaderServiceProvider extends ServiceProvider
{

    public function register(): void
    {
        $this->app->singleton(PeParser::class);

        $this->app->singleton(PeFileExtractor::class, fn($app) =>
        new PeFileExtractor($app->make(PeParser::class))
        );

        $this->app->singleton(ZipArchiveExtractor::class, fn($app) =>
        new ZipArchiveExtractor($app->make(PeParser::class))
        );

        $this->app->singleton(TarGzArchiveExtractor::class, fn($app) =>
        new TarGzArchiveExtractor($app->make(PeParser::class))
        );

        $this->app->singleton(RarArchiveExtractor::class, fn($app) =>
        new RarArchiveExtractor($app->make(PeParser::class))
        );

        $this->app->singleton(SevenZipArchiveExtractor::class, fn($app) =>
        new SevenZipArchiveExtractor($app->make(PeParser::class))
        );

        $this->app->singleton(RarArchiveExtractor::class);
        $this->app->singleton(SevenZipArchiveExtractor::class);

        $this->app->singleton(PeVersionReader::class, fn($app) =>
        new PeVersionReader(
            $app->make(PeFileExtractor::class),
            $app->make(ZipArchiveExtractor::class),
            $app->make(TarGzArchiveExtractor::class),
            $app->make(RarArchiveExtractor::class),
            $app->make(SevenZipArchiveExtractor::class),
        )
        );
    }

}