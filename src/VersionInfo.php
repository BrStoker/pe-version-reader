<?php

namespace Brstoker\PeVersionReader;

class VersionInfo
{

    public function __construct(
        public readonly ?string $fileVersion,
        public readonly ?string $productVersion,
        public readonly ?int    $fileMajor,
        public readonly ?int    $fileMinor,
        public readonly ?int    $fileBuild,
        public readonly ?int    $filePatch,
        public readonly ?int    $productMajor,
        public readonly ?int    $productMinor,
        public readonly ?int    $productBuild,
        public readonly ?int    $productPatch,
        public readonly ?string $companyName,
        public readonly ?string $productName,
        public readonly ?string $fileDescription,
        public readonly ?string $originalFilename,
        public readonly ?string $internalName,
        public readonly ?string $legalCopyright,
        public readonly ?string $comments,
    ) {}

    public function toArray(): array
    {
        return [
            'file_version'    => $this->fileVersion,
            'product_version' => $this->productVersion,

            'file_version_parts' => [
                'major' => $this->fileMajor,
                'minor' => $this->fileMinor,
                'build' => $this->fileBuild,
                'patch' => $this->filePatch,
            ],

            'product_version_parts' => [
                'major' => $this->productMajor,
                'minor' => $this->productMinor,
                'build' => $this->productBuild,
                'patch' => $this->productPatch,
            ],

            'company_name'      => $this->companyName,
            'product_name'      => $this->productName,
            'file_description'  => $this->fileDescription,
            'original_filename' => $this->originalFilename,
            'internal_name'     => $this->internalName,
            'legal_copyright'   => $this->legalCopyright,
            'comments'          => $this->comments,
        ];
    }

}