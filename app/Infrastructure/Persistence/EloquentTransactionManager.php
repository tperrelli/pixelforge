<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\TransactionManagerInterface;
use Closure;
use Illuminate\Support\Facades\DB;

class EloquentTransactionManager implements TransactionManagerInterface
{
    public function execute(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }
}
