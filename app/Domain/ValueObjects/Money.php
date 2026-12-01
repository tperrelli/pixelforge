<?php

namespace App\Domain\ValueObjects;

use InvalidArgumentException;

final class Money
{
    private const NANO_MULTIPLIER = 1_000_000_000;

    private function __construct(
        private readonly int $nanoDollars
    ) {}

    public static function fromNano(int $nanoDollars): self
    {
        return new self($nanoDollars);
    }

    public static function fromUsd(string|float $usd): self
    {
        if (is_string($usd)) {
            $usd = (float) $usd;
        }
        
        // Use round to prevent float precision issues before converting to int
        return new self((int) round($usd * self::NANO_MULTIPLIER));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function getNano(): int
    {
        return $this->nanoDollars;
    }

    public function getUsd(): float
    {
        return $this->nanoDollars / self::NANO_MULTIPLIER;
    }

    public function getUsdFormatted(): string
    {
        return '$' . number_format($this->getUsd(), 2);
    }

    public function add(Money $other): self
    {
        return new self($this->nanoDollars + $other->getNano());
    }

    public function subtract(Money $other): self
    {
        return new self($this->nanoDollars - $other->getNano());
    }

    public function multiply(float|int $multiplier): self
    {
        return new self((int) round($this->nanoDollars * $multiplier));
    }

    public function applyMarkup(float $percentage): self
    {
        $multiplier = 1 + ($percentage / 100);
        return $this->multiply($multiplier);
    }

    public function isGreaterThan(Money $other): bool
    {
        return $this->nanoDollars > $other->getNano();
    }

    public function isLessThan(Money $other): bool
    {
        return $this->nanoDollars < $other->getNano();
    }
}
