<?php
namespace App\Repositories;

interface UserReaderInterface {
    public function findByIdentity(string $identity): ?array; // usuario o email
}
