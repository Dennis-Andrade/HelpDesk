<?php
declare(strict_types=1);

namespace App\Support\Storage;

interface StorageInterface
{
    public function store(string $sourcePath, string $directory, string $filename): string;

    public function retrieve(string $path): ?string;

    public function delete(string $path): bool;

    public function exists(string $path): bool;

    public function url(string $path): string;

    public function size(string $path): int;
}
