<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Generation;

interface GenerationRepositoryInterface
{
    public function findById(string $id): ?Generation;
    public function findByExternalId(string $externalId): ?Generation;
    public function save(Generation $generation): void;
    public function nextIdentity(): string;
}
