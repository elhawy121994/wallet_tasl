<?php

namespace App\Application\UseCases;

use App\Application\DTOs\TransferDTO;
use App\Application\DTOs\TransactionDTO;
use App\Application\Services\ClockInterface;
use App\Application\Services\DatabaseTransactionManager;
use App\Application\Services\MoneyFormatter;
use App\Domain\Entities\Transaction;
use App\Domain\Exceptions\CurrencyMismatchException;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Domain\Exceptions\SelfTransferException;
use App\Domain\Repositories\IdempotencyKeyRepositoryInterface;
use App\Domain\Repositories\TransactionRepositoryInterface;
use App\Domain\Repositories\WalletRepositoryInterface;
use App\Domain\ValueObjects\IdempotencyKey;
use App\Domain\ValueObjects\Money;

final class TransferUseCase
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private IdempotencyKeyRepositoryInterface $idempotencyKeyRepository,
        private DatabaseTransactionManager $transactionManager,
        private MoneyFormatter $moneyFormatter,
        private ClockInterface $clock
    ) {
    }

    public function execute(
        int $fromWalletId,
        int $toWalletId,
        int $amount,
        IdempotencyKey $idempotencyKey
    ): TransferDTO {
        return $this->transactionManager->transaction(function () use (
            $fromWalletId,
            $toWalletId,
            $amount,
            $idempotencyKey
        ) {
            // Check idempotency
            $existingKey = $this->idempotencyKeyRepository->findByKey($idempotencyKey);
            if ($existingKey && $existingKey['processed_at'] !== null) {
                $existingTransaction = $this->transactionRepository->findByIdempotencyKey($existingKey['id']);
                if ($existingTransaction) {
                    // Find the related transaction (credit) for the transfer
                    $creditTransaction = $this->transactionRepository->findByWallet(
                        $existingTransaction->relatedWalletId ?? $toWalletId,
                        ['type' => 'transfer']
                    );
                    $creditTransaction = array_filter(
                        $creditTransaction,
                        fn($t) => $t->idempotencyKeyId === $existingTransaction->idempotencyKeyId
                    );
                    $creditTransaction = reset($creditTransaction);

                    if ($creditTransaction) {
                        return new TransferDTO(
                            debitTransaction: $this->toDTO($existingTransaction),
                            creditTransaction: $this->toDTO($creditTransaction)
                        );
                    }
                }
            }

            // Validate wallets
            $fromWallet = $this->walletRepository->find($fromWalletId);
            $toWallet = $this->walletRepository->find($toWalletId);

            if (!$fromWallet || !$toWallet) {
                throw new \InvalidArgumentException('Wallet not found');
            }

            // Reject self-transfer
            if ($fromWalletId === $toWalletId) {
                throw new SelfTransferException();
            }

            // Validate same currency
            if (!$fromWallet->currency->equals($toWallet->currency)) {
                throw new CurrencyMismatchException();
            }

            // Validate amount is positive (transactions must be > 0)
            if ($amount <= 0) {
                throw new \App\Domain\Exceptions\InvalidAmountException('Amount must be a positive integer');
            }

            $money = new Money($amount);

            // Check sufficient balance
            if (!$fromWallet->hasSufficientBalance($money)) {
                throw new InsufficientFundsException();
            }

            $now = $this->clock->now();

            // Save idempotency key
            $idempotencyKeyId = $this->idempotencyKeyRepository->save([
                'key' => $idempotencyKey->value,
                'wallet_id' => $fromWalletId,
                'amount' => $amount,
                'type' => 'transfer',
                'created_at' => $now->format('Y-m-d H:i:s'),
            ]);

            // Debit from source wallet
            $fromWallet->withdraw($money);
            $this->walletRepository->save($fromWallet);

            $debitTransaction = $this->createTransaction(
                type: 'transfer',
                walletId: $fromWalletId,
                relatedWalletId: $toWalletId,
                amount: $money,
                debitCredit: 'debit',
                idempotencyKeyId: $idempotencyKeyId,
                createdAt: $now
            );

            $savedDebitTransaction = $this->transactionRepository->save($debitTransaction);

            // Credit to destination wallet
            $toWallet->deposit($money);
            $this->walletRepository->save($toWallet);

            $creditTransaction = $this->createTransaction(
                type: 'transfer',
                walletId: $toWalletId,
                relatedWalletId: $fromWalletId,
                amount: $money,
                debitCredit: 'credit',
                idempotencyKeyId: $idempotencyKeyId,
                createdAt: $now
            );

            $savedCreditTransaction = $this->transactionRepository->save($creditTransaction);

            // Mark idempotency key as processed
            $this->idempotencyKeyRepository->save([
                'key' => $idempotencyKey->value,
                'wallet_id' => $fromWalletId,
                'amount' => $amount,
                'type' => 'transfer',
                'processed_at' => $now->format('Y-m-d H:i:s'),
                'created_at' => $now->format('Y-m-d H:i:s'),
            ]);

            return new TransferDTO(
                debitTransaction: $this->toDTO($savedDebitTransaction),
                creditTransaction: $this->toDTO($savedCreditTransaction)
            );
        });
    }

    private function createTransaction(
        string $type,
        int $walletId,
        ?int $relatedWalletId,
        Money $amount,
        string $debitCredit,
        int $idempotencyKeyId,
        \DateTimeImmutable $createdAt
    ): Transaction {
        return new Transaction(
            id: null,
            type: $type,
            walletId: $walletId,
            relatedWalletId: $relatedWalletId,
            amount: $amount,
            debitCredit: $debitCredit,
            idempotencyKeyId: $idempotencyKeyId,
            createdAt: $createdAt
        );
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



