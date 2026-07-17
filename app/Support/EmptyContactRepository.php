<?php
declare(strict_types=1);

namespace App\Support;

final class EmptyContactRepository
{
    public function todos(): array
    {
        return [];
    }
}
