<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Entities\LedgerEntry as DomainLedgerEntry;
use App\Domain\Repositories\LedgerRepositoryInterface;
use App\Models\LedgerEntry as EloquentLedgerEntry;

class EloquentLedgerRepository implements LedgerRepositoryInterface
{
    public function save(DomainLedgerEntry $domainEntity): void
    {
        $model = new EloquentLedgerEntry();
        $model->user_id = $domainEntity->getUserId();
        $model->generation_id = $domainEntity->getGenerationId();
        $model->type = $domainEntity->getType();
        $model->description = $domainEntity->getDescription();
        $model->amount_nano = $domainEntity->getAmount()->getNano();
        
        $model->save();
    }
}
