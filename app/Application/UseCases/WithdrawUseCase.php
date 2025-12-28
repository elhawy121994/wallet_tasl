<?php

namespace App\Application\UseCases;

use App\Application\DTOs\TransactionDTO;
use App\Application\Services\ClockInterface;
use App\Application\Services\MoneyFormatter;
use App\Domain\Entities\Transaction;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Domain\Repositories\IdempotencyKeyRepositoryInterface;
use App\Domain\Repositories\TransactionRepositoryInterface;
use App\Domain\Repositories\WalletRepositoryInterface;
use App\Domain\ValueObjects\IdempotencyKey;
use App\Domain\ValueObjects\Money;

final class WithdrawUseCase
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private IdempotencyKeyRepositoryInterface $idempotencyKeyRepository,
        private MoneyFormatter $moneyFormatter,
        private ClockInterface $clock
    ) {
    }

    public function execute(int $walletId, int $amount, IdempotencyKey $idempotencyKey): TransactionDTO
    {
        // Check idempotency
        $existingKey = $this->idempotencyKeyRepository->findByKey($idempotencyKey);
        if ($existingKey && $existingKey['processed_at'] !== null) {
            $existingTransaction = $this->transactionRepository->findByIdempotencyKey($existingKey['id']);
            if ($existingTransaction) {
                return $this->toDTO($existingTransaction);
            }
        }

        $wallet = $this->walletRepository->find($walletId);
        if (!$wallet) {
            throw new \InvalidArgumentException('Wallet not found');
        }

        // Validate amount is positive (transactions must be > 0)
        if ($amount <= 0) {
            throw new \App\Domain\Exceptions\InvalidAmountException('Amount must be a positive integer');
        }

        $money = new Money($amount);
        $now = $this->clock->now();

        // Check sufficient balance
        if (!$wallet->hasSufficientBalance($money)) {
            throw new InsufficientFundsException();
        }

        // Save idempotency key
        $idempotencyKeyId = $this->idempotencyKeyRepository->save([
            'key' => $idempotencyKey->value,
            'wallet_id' => $walletId,
            'amount' => $amount,
            'type' => 'withdraw',
            'created_at' => $now->format('Y-m-d H:i:s'),
        ]);

        // Withdraw (subtracts from balance - credit transaction)
        $wallet->withdraw($money);
        $this->walletRepository->save($wallet);

        // Create transaction
        $transaction = new Transaction(
            id: null,
            type: 'withdraw',
            walletId: $walletId,
            relatedWalletId: null,
            amount: $money,
            debitCredit: 'credit',
            idempotencyKeyId: $idempotencyKeyId,
            createdAt: $now
        );

        $savedTransaction = $this->transactionRepository->save($transaction);

        // Mark idempotency key as processed
        $this->idempotencyKeyRepository->save([
            'key' => $idempotencyKey->value,
            'wallet_id' => $walletId,
            'amount' => $amount,
            'type' => 'withdraw',
            'processed_at' => $now->format('Y-m-d H:i:s'),
            'created_at' => $now->format('Y-m-d H:i:s'),
        ]);

        return $this->toDTO($savedTransaction);
    }

    private function toDTO(Transaction $transaction): TransactionDTO
    {
        return new TransactionDTO(
            id: $transaction->id,
            type: $transaction->type,
            amount: $transaction->amount->amount,
            amountFormatted: $this->moneyFormatter->format($transaction->amount->amount),
            walletId: $transaction->walletId,
            relatedWalletId: $transaction->relatedWalletId,
            createdAt: $transaction->createdAt->format('Y-m-d H:i:s')
        );
    }
}



