<?php
declare(strict_types=1);

namespace App\Support\Storage;

use RuntimeException;

final class StorageFactory
{
    public static function make(?string $driver = null): StorageInterface
    {
        $driver = $driver ?? self::getDefaultDriver();

        switch ($driver) {
            case 'local':
                return self::makeLocalStorage();
            case 'local_compressed':
                return self::makeLocalCompressedStorage();
            case 's3':
                return self::makeS3Storage();
            default:
                throw new RuntimeException('Driver de almacenamiento no soportado: ' . $driver);
        }
    }

    private static function getDefaultDriver(): string
    {
        return getenv('STORAGE_DRIVER') ?: 'local_compressed';
    }

    private static function makeLocalStorage(): StorageInterface
    {
        $basePath = getenv('STORAGE_PATH') ?: realpath(__DIR__ . '/../../../storage');
        if ($basePath === false) {
            throw new RuntimeException('No se pudo determinar la ruta de almacenamiento');
        }
        return new LocalStorage($basePath);
    }

    private static function makeLocalCompressedStorage(): StorageInterface
    {
        $basePath = getenv('STORAGE_PATH') ?: realpath(__DIR__ . '/../../../storage');
        if ($basePath === false) {
            throw new RuntimeException('No se pudo determinar la ruta de almacenamiento');
        }

        $compressionLevel = (int)(getenv('STORAGE_COMPRESSION_LEVEL') ?: 6);

        return new LocalCompressedStorage($basePath, $compressionLevel);
    }

    private static function makeS3Storage(): StorageInterface
    {
        $bucket = getenv('S3_BUCKET');
        $endpoint = getenv('S3_ENDPOINT');
        $accessKey = getenv('S3_ACCESS_KEY');
        $secretKey = getenv('S3_SECRET_KEY');
        $region = getenv('S3_REGION') ?: 'us-east-1';
        $usePathStyle = (getenv('S3_USE_PATH_STYLE') ?: 'true') === 'true';

        if (!$bucket || !$endpoint || !$accessKey || !$secretKey) {
            throw new RuntimeException('Configuración S3 incompleta');
        }

        return new S3Storage($bucket, $endpoint, $accessKey, $secretKey, $region, $usePathStyle);
    }
}
