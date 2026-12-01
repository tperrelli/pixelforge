<?php

namespace App\Domain\Entities;

use App\Domain\ValueObjects\Money;

class User
{
    public function __construct(
        private int $id,
        private Money $balance
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function getBalance(): Money
    {
        return $this->balance;
    }

    public function deductBalance(Money $amount): void
    {
        $this->balance = $this->balance->subtract($amount);
    }

    public function addBalance(Money $amount): void
    {
        $this->balance = $this->balance->add($amount);
    }
}
