<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\LedgerEntry;

interface LedgerRepositoryInterface
{
    public function save(LedgerEntry $entry): void;
}
