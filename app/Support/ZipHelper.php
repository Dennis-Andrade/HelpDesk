<?php
declare(strict_types=1);

namespace App\Support;

final class ZipHelper
{
    public static function uniqueName(string $name, array &$used): string
    {
        $base = $name;
        $ext = '';
        $pos = strrpos($name, '.');
        if ($pos !== false) {
            $base = substr($name, 0, $pos);
            $ext = substr($name, $pos);
        }
        $candidate = $base . $ext;
        $i = 2;
        while (in_array($candidate, $used, true)) {
            $candidate = $base . '_' . $i . $ext;
            $i++;
        }
        $used[] = $candidate;
        return $candidate;
    }

    public static function buildZipContent(array $files, array &$usedNames): ?string
    {
        if (!function_exists('gzdeflate')) {
            return null;
        }

        $data = '';
        $central = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $file) {
            $path = $file['path'] ?? '';
            if (!is_string($path) || $path === '' || !is_file($path)) {
                continue;
            }
            $name = $file['name'] ?? '';
            if (!is_string($name) || $name === '') {
                $name = basename($path);
            }
            $name = self::uniqueName($name, $usedNames);
            $content = file_get_contents($path);
            if ($content === false) {
                continue;
            }
            $crc = crc32($content);
            $compressed = gzdeflate($content);
            if ($compressed === false) {
                continue;
            }
            $compressedSize = strlen($compressed);
            $uncompressedSize = strlen($content);

            $mtime = filemtime($path);
            if ($mtime === false) {
                $mtime = time();
            }
            $dt = getdate($mtime);
            $dosTime = (($dt['hours'] ?? 0) << 11) | (($dt['minutes'] ?? 0) << 5) | ((int)(($dt['seconds'] ?? 0) / 2));
            $dosDate = (((($dt['year'] ?? 1980) - 1980) << 9) | ((($dt['mon'] ?? 1)) << 5) | (($dt['mday'] ?? 1)));

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0,
                8,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                strlen($name),
                0
            );

            $data .= $localHeader . $name . $compressed;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                8,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                strlen($name),
                0,
                0,
                0,
                0,
                0,
                $offset
            );

            $central .= $centralHeader . $name;
            $offset += strlen($localHeader) + strlen($name) + $compressedSize;
            $count++;
        }

        if ($count < 1) {
            return null;
        }

        $end = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $count,
            $count,
            strlen($central),
            $offset,
            0
        );

        return $data . $central . $end;
    }
}
