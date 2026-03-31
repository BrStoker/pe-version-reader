<?php

namespace Brstoker\PeVersionReader;

use RuntimeException;

class PeParser
{
    private const PE_EXTENSIONS = ['exe', 'dll', 'sys'];

    private const VS_VERSION_INFO = "V\x00S\x00_\x00V\x00E\x00R\x00S\x00I\x00O\x00N\x00_\x00I\x00N\x00F\x00O\x00";
    private const VS_FIXED_SIGNATURE = "\xBD\x04\xEF\xFE";

    private const STRING_FIELDS = [
        'CompanyName', 'FileDescription', 'FileVersion',
        'InternalName', 'LegalCopyright', 'OriginalFilename',
        'ProductName', 'ProductVersion', 'Comments',
    ];

    public static function supportsExtension(string $ext): bool
    {
        return in_array(strtolower($ext), self::PE_EXTENSIONS, true);
    }

    public function parse(string $path): VersionInfo
    {
        $data = file_get_contents($path);

        if ($data === false) {
            throw new RuntimeException("Cannot read file: {$path}");
        }

        $pos = strpos($data, self::VS_VERSION_INFO);

        if ($pos === false) {
            return $this->empty();
        }

        $fixedOffset = $this->findFixedFileInfo($data, $pos);

        if ($fixedOffset === null) {
            return $this->empty();
        }

        [$fileVersion, $productVersion, $fileParts, $productParts] = $this->parseFixedFileInfo($data, $fixedOffset);
        $strings = $this->parseStringFields($data, $pos);

        return new VersionInfo(
            fileVersion:      $fileVersion,
            productVersion:   $productVersion,
            fileMajor:        $fileParts[0],
            fileMinor:        $fileParts[1],
            fileBuild:        $fileParts[2],
            filePatch:        $fileParts[3],
            productMajor:     $productParts[0],
            productMinor:     $productParts[1],
            productBuild:     $productParts[2],
            productPatch:     $productParts[3],
            companyName:      $strings['CompanyName'] ?? null,
            productName:      $strings['ProductName'] ?? null,
            fileDescription:  $strings['FileDescription'] ?? null,
            originalFilename: $strings['OriginalFilename'] ?? null,
            internalName:     $strings['InternalName'] ?? null,
            legalCopyright:   $strings['LegalCopyright'] ?? null,
            comments:         $strings['Comments'] ?? null,
        );
    }

    private function findFixedFileInfo(string $data, int $pos): ?int
    {
        $offset = $pos + strlen(self::VS_VERSION_INFO) + 2;
        $offset = (int) (ceil($offset / 4) * 4);

        if (substr($data, $offset, 4) === self::VS_FIXED_SIGNATURE) {
            return $offset;
        }

        $sigPos = strpos($data, self::VS_FIXED_SIGNATURE, $pos);

        return $sigPos !== false ? $sigPos : null;
    }

    private function parseFixedFileInfo(string $data, int $offset): array
    {
        $o = $offset + 8;

        $fileVersionMS    = unpack('V', substr($data, $o, 4))[1]; $o += 4;
        $fileVersionLS    = unpack('V', substr($data, $o, 4))[1]; $o += 4;
        $productVersionMS = unpack('V', substr($data, $o, 4))[1]; $o += 4;
        $productVersionLS = unpack('V', substr($data, $o, 4))[1];

        $fMaj = ($fileVersionMS >> 16) & 0xFFFF;
        $fMin = $fileVersionMS & 0xFFFF;
        $fBld = ($fileVersionLS >> 16) & 0xFFFF;
        $fPat = $fileVersionLS & 0xFFFF;

        $pMaj = ($productVersionMS >> 16) & 0xFFFF;
        $pMin = $productVersionMS & 0xFFFF;
        $pBld = ($productVersionLS >> 16) & 0xFFFF;
        $pPat = $productVersionLS & 0xFFFF;

        return [
            "{$fMaj}.{$fMin}.{$fBld}.{$fPat}",
            "{$pMaj}.{$pMin}.{$pBld}.{$pPat}",
            [$fMaj, $fMin, $fBld, $fPat],
            [$pMaj, $pMin, $pBld, $pPat],
        ];
    }

    private function parseStringFields(string $data, int $searchFrom): array
    {
        $result = [];

        foreach (self::STRING_FIELDS as $field) {
            $needle = mb_convert_encoding($field, 'UTF-16LE', 'UTF-8');
            $pos    = strpos($data, $needle, $searchFrom);

            if ($pos === false) {
                continue;
            }

            $offset = (int) (ceil(($pos + strlen($needle) + 2) / 4) * 4);

            if ($offset + 6 > strlen($data)) {
                continue;
            }

            $valueLength = unpack('v', substr($data, $offset + 2, 2))[1];

            if ($valueLength === 0) {
                continue;
            }

            $valueOffset = $offset + 6;
            $byteLength  = $valueLength * 2;

            if ($valueOffset + $byteLength > strlen($data)) {
                continue;
            }

            $result[$field] = rtrim(
                mb_convert_encoding(substr($data, $valueOffset, $byteLength), 'UTF-8', 'UTF-16LE'),
                "\x00"
            );
        }

        return $result;
    }

    private function empty(): VersionInfo
    {
        return new VersionInfo(...array_fill(0, 17, null));
    }

}