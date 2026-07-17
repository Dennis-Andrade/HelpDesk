<?php
declare(strict_types=1);

namespace App\Support\Db;

interface DbAdapterInterface
{
    public function begin(): void;

    public function commit(): void;

    public function rollBack(): void;

    public function execute(string $sql, array $params = []);

    public function fetchAll(string $sql, array $params = []): array;

    public function fetch(string $sql, array $params = []);
}
