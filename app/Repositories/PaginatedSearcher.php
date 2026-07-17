<?php
namespace App\Repositories;

interface PaginatedSearcher {
    public function search(string $q, int $offset, int $limit): array;
}
