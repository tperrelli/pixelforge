<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Entities\User as DomainUser;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Models\User as EloquentUser;
use App\Domain\ValueObjects\Money;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?DomainUser
    {
        // Using lockForUpdate to ensure concurrency safety when deducting balances
        $model = EloquentUser::where('id', $id)->lockForUpdate()->first();
        if (!$model) {
            return null;
        }

        return new DomainUser(
            id: $model->id,
            balance: Money::fromNano($model->balance_nano ?? 0)
        );
    }

    public function save(DomainUser $domainEntity): void
    {
        $model = EloquentUser::find($domainEntity->getId());
        if ($model) {
            $model->balance_nano = $domainEntity->getBalance()->getNano();
            $model->save();
        }
    }
}
