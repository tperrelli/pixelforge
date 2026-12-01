<?php

namespace App\Application\UseCases;

use App\Domain\Entities\LedgerEntry;
use App\Domain\Repositories\LedgerRepositoryInterface;
use App\Domain\Repositories\TransactionManagerInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Domain\ValueObjects\Money;
use Exception;

class BuyCredits
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly LedgerRepositoryInterface $ledgerRepository,
        private readonly TransactionManagerInterface $transactionManager
    ) {}

    public function execute(int $userId, float $amountUsd): void
    {
        if ($amountUsd <= 0) {
            throw new Exception("Amount must be greater than zero.");
        }

        $this->transactionManager->execute(function () use ($userId, $amountUsd) {
            $user = $this->userRepository->findById($userId);
            if (!$user) {
                throw new Exception("User not found.");
            }

            $amount = Money::fromUsd($amountUsd);
            $user->addBalance($amount);
            
            $this->userRepository->save($user);

            $ledgerEntry = new LedgerEntry(
                userId: $user->getId(),
                type: 'credit',
                amount: $amount,
                description: 'Purchased Credits',
            );

            $this->ledgerRepository->save($ledgerEntry);
        });
    }
}
