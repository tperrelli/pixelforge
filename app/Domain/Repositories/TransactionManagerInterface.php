<?php

namespace App\Domain\Repositories;

use Closure;

interface TransactionManagerInterface
{
    public function execute(Closure $callback): mixed;
}
